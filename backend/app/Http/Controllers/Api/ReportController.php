<?php

namespace App\Http\Controllers\Api;

use App\Enums\PointStatus;
use App\Enums\RouteStatus;
use App\Http\Controllers\Controller;
use App\Models\PatrolCheckpoint;
use App\Models\PatrolInstance;
use App\Models\PatrolRoute;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReportController extends Controller
{
    public function routeSummary(Request $request): JsonResponse
    {
        $tenantId = $request->user()->tenant_id;

        $routes = PatrolRoute::where('tenant_id', $tenantId)
            ->withCount([
                'instances as total_patrols',
                'instances as completed_ok_count' => function ($q) {
                    $q->where('status', RouteStatus::COMPLETED_OK);
                },
                'instances as completed_late_count' => function ($q) {
                    $q->where('status', RouteStatus::COMPLETED_LATE);
                },
                'instances as failed_sequence_count' => function ($q) {
                    $q->where('status', RouteStatus::FAILED_SEQUENCE);
                },
                'instances as failed_missed_count' => function ($q) {
                    $q->where('status', RouteStatus::FAILED_MISSED_POINT);
                },
            ])
            ->get();

        return response()->json($routes);
    }

    public function routeDetail(Request $request, int $id): JsonResponse
    {
        $tenantId = $request->user()->tenant_id;

        $route = PatrolRoute::where('tenant_id', $tenantId)
            ->with([
                'patrolPoints',
                'instances' => function ($q) {
                    $q->with(['user', 'checkpoints.patrolPoint'])
                        ->orderByDesc('created_at');
                },
            ])
            ->findOrFail($id);

        // Calculate checkpoint stats
        $checkpointStats = [];
        foreach ($route->patrolPoints as $point) {
            $stats = PatrolCheckpoint::whereIn('patrol_instance_id', $route->instances->pluck('id'))
                ->where('patrol_point_id', $point->id)
                ->select('status', DB::raw('count(*) as count'))
                ->groupBy('status')
                ->pluck('count', 'status');

            $checkpointStats[$point->id] = [
                'on_time' => $stats[PointStatus::ON_TIME->value] ?? 0,
                'late' => $stats[PointStatus::LATE->value] ?? 0,
                'skipped' => $stats[PointStatus::SKIPPED_WITH_REASON->value] ?? 0,
                'missed' => $stats[PointStatus::MISSED->value] ?? 0,
            ];
        }

        return response()->json([
            'route' => $route,
            'checkpoint_stats' => $checkpointStats,
        ]);
    }

    public function analytics(Request $request): JsonResponse
    {
        $tenantId = $request->user()->tenant_id;

        $instances = PatrolInstance::whereHas('route', function ($q) use ($tenantId) {
            $q->where('tenant_id', $tenantId);
        })
        ->whereNotIn('status', [RouteStatus::NOT_STARTED])
        ->get();

        $totalPatrols = $instances->count();
        $completedOk = $instances->where('status', RouteStatus::COMPLETED_OK)->count();
        $completedLate = $instances->where('status', RouteStatus::COMPLETED_LATE)->count();
        $failedSequence = $instances->where('status', RouteStatus::FAILED_SEQUENCE)->count();
        $failedMissed = $instances->where('status', RouteStatus::FAILED_MISSED_POINT)->count();

        // Late rate by route
        $lateRateByRoute = [];
        $routes = PatrolRoute::where('tenant_id', $tenantId)->with('instances')->get();
        foreach ($routes as $route) {
            $total = $route->instances->whereNotIn('status', [RouteStatus::NOT_STARTED])->count();
            $late = $route->instances->where('status', RouteStatus::COMPLETED_LATE)->count();
            $lateRateByRoute[$route->id] = [
                'route_name' => $route->name,
                'total' => $total,
                'late_count' => $late,
                'late_rate' => $total > 0 ? round($late / $total * 100, 1) : 0,
            ];
        }

        // Skip reasons breakdown
        $skipReasons = PatrolCheckpoint::whereIn('patrol_instance_id', $instances->pluck('id'))
            ->where('status', PointStatus::SKIPPED_WITH_REASON)
            ->select('skip_reason_code', DB::raw('count(*) as count'))
            ->groupBy('skip_reason_code')
            ->orderByDesc('count')
            ->get();

        return response()->json([
            'summary' => [
                'total_patrols' => $totalPatrols,
                'completed_ok' => $completedOk,
                'completed_late' => $completedLate,
                'failed_sequence' => $failedSequence,
                'failed_missed_point' => $failedMissed,
                'on_time_rate' => $totalPatrols > 0 ? round($completedOk / $totalPatrols * 100, 1) : 0,
                'late_rate' => $totalPatrols > 0 ? round($completedLate / $totalPatrols * 100, 1) : 0,
                'failure_rate' => $totalPatrols > 0 ? round(($failedSequence + $failedMissed) / $totalPatrols * 100, 1) : 0,
            ],
            'late_rate_by_route' => array_values($lateRateByRoute),
            'skip_reasons' => $skipReasons,
        ]);
    }
}