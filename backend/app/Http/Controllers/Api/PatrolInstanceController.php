<?php

namespace App\Http\Controllers\Api;

use App\Enums\PointStatus;
use App\Enums\RouteStatus;
use App\Http\Controllers\Controller;
use App\Models\NfcTag;
use App\Models\PatrolCheckpoint;
use App\Models\PatrolInstance;
use App\Models\PatrolRoute;
use App\Models\PatrolRoutePoint;
use App\Models\QrToken;
use App\Services\RouteRuleEngine;
use App\Services\RouteStatusCalculator;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PatrolInstanceController extends Controller
{
    public function __construct(
        private RouteRuleEngine $ruleEngine,
        private RouteStatusCalculator $statusCalculator
    ) {}

    public function index(Request $request): JsonResponse
    {
        $instances = PatrolInstance::whereHas('route', function ($q) use ($request) {
            $q->where('tenant_id', $request->user()->tenant_id);
        })
        ->with(['route', 'user', 'checkpoints'])
        ->orderByDesc('created_at')
        ->get();

        return response()->json($instances);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'route_id' => 'required|exists:patrol_routes,id',
        ]);

        $route = PatrolRoute::where('tenant_id', $request->user()->tenant_id)
            ->findOrFail($validated['route_id']);

        // Check for existing in-progress patrol
        $existing = PatrolInstance::where('route_id', $route->id)
            ->where('user_id', $request->user()->id)
            ->whereIn('status', [RouteStatus::NOT_STARTED, RouteStatus::IN_PROGRESS])
            ->first();

        if ($existing) {
            return response()->json([
                'message' => 'You already have an active patrol for this route',
                'patrol_instance' => $existing,
            ], 409);
        }

        $instance = PatrolInstance::create([
            'route_id' => $route->id,
            'user_id' => $request->user()->id,
            'status' => RouteStatus::IN_PROGRESS,
            'started_at' => Carbon::now(),
        ]);

        // Create pending checkpoints for all route points
        $routePoints = PatrolRoutePoint::where('route_id', $route->id)
            ->orderBy('sequence')
            ->get();

        foreach ($routePoints as $rp) {
            PatrolCheckpoint::create([
                'patrol_instance_id' => $instance->id,
                'patrol_point_id' => $rp->patrol_point_id,
                'status' => PointStatus::INVALID, // Will be updated when checked in
            ]);
        }

        return response()->json($instance->load('checkpoints.patrolPoint'), 201);
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $instance = PatrolInstance::whereHas('route', function ($q) use ($request) {
            $q->where('tenant_id', $request->user()->tenant_id);
        })
        ->with(['route.patrolPoints', 'user', 'checkpoints.patrolPoint'])
        ->findOrFail($id);

        return response()->json($instance);
    }

    public function verify(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'patrol_instance_id' => 'required|exists:patrol_instances,id',
            'patrol_point_id' => 'required|exists:patrol_points,id',
            'nfc_uid' => 'nullable|string',
            'qr_token' => 'nullable|string',
        ]);

        $instance = PatrolInstance::with('route')
            ->findOrFail($validated['patrol_instance_id']);

        // Verify NFC or QR token
        $pointId = (int) $validated['patrol_point_id'];
        $now = Carbon::now();

        if (!empty($validated['nfc_uid'])) {
            $uidHash = hash('sha256', $validated['nfc_uid']);
            $nfcTag = NfcTag::where('patrol_point_id', $pointId)
                ->where('uid_hash', $uidHash)
                ->first();

            if (!$nfcTag) {
                return response()->json(['message' => 'NFC tag not bound to this point'], 403);
            }
        }

        if (!empty($validated['qr_token'])) {
            $tokenHash = hash('sha256', $validated['qr_token']);
            $qrToken = QrToken::where('patrol_point_id', $pointId)
                ->where('token_hash', $tokenHash)
                ->first();

            if (!$qrToken) {
                return response()->json(['message' => 'Invalid QR token'], 403);
            }

            if ($qrToken->isExpired()) {
                return response()->json(['message' => 'QR token expired'], 403);
            }
        }

        // Find checkpoint
        $checkpoint = PatrolCheckpoint::where('patrol_instance_id', $instance->id)
            ->where('patrol_point_id', $pointId)
            ->first();

        if (!$checkpoint) {
            return response()->json(['message' => 'Checkpoint not found in this patrol'], 404);
        }

        if ($checkpoint->status !== PointStatus::INVALID && $checkpoint->status !== PointStatus::MISSED) {
            return response()->json(['message' => 'Point already checked in', 'checkpoint' => $checkpoint], 409);
        }

        // Calculate status using rule engine
        $status = $this->ruleEngine->calculatePointStatus($instance, $pointId, $now);

        $checkpoint->update([
            'status' => $status,
            'checkin_time' => $now,
        ]);

        // Recalculate route status
        $newRouteStatus = $this->statusCalculator->calculate($instance);
        $instance->update(['status' => $newRouteStatus]);

        // Check if all mandatory points are done
        $this->checkCompletion($instance);

        return response()->json([
            'checkpoint' => $checkpoint->fresh()->load('patrolPoint'),
            'route_status' => $instance->fresh()->status,
        ]);
    }

    public function skip(Request $request, int $pointId): JsonResponse
    {
        $validated = $request->validate([
            'patrol_instance_id' => 'required|exists:patrol_instances,id',
            'skip_reason_code' => 'required|string',
            'skip_reason_text' => 'nullable|string',
        ]);

        $instance = PatrolInstance::whereHas('route', function ($q) use ($request) {
            $q->where('tenant_id', $request->user()->tenant_id);
        })->findOrFail($validated['patrol_instance_id']);

        $checkpoint = PatrolCheckpoint::where('patrol_instance_id', $instance->id)
            ->where('patrol_point_id', $pointId)
            ->first();

        if (!$checkpoint) {
            return response()->json(['message' => 'Checkpoint not found'], 404);
        }

        $checkpoint->update([
            'status' => PointStatus::SKIPPED_WITH_REASON,
            'checkin_time' => Carbon::now(),
            'skip_reason_code' => $validated['skip_reason_code'],
            'skip_reason_text' => $validated['skip_reason_text'] ?? null,
        ]);

        // Recalculate route status
        $newRouteStatus = $this->statusCalculator->calculate($instance);
        $instance->update(['status' => $newRouteStatus]);

        $this->checkCompletion($instance);

        return response()->json([
            'checkpoint' => $checkpoint->fresh()->load('patrolPoint'),
            'route_status' => $instance->fresh()->status,
        ]);
    }

    private function checkCompletion(PatrolInstance $instance): void
    {
        $totalPoints = $instance->route->patrolPoints->count();
        $checkedIn = $instance->checkpoints()
            ->whereNotIn('status', [PointStatus::INVALID, PointStatus::MISSED])
            ->count();

        if ($checkedIn === $totalPoints) {
            $instance->update([
                'completed_at' => Carbon::now(),
            ]);
            $this->statusCalculator->markMissedCheckpoints($instance);
        }
    }
}