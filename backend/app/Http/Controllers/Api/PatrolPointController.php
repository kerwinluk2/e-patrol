<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\NfcTag;
use App\Models\PatrolPoint;
use App\Models\QrToken;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class PatrolPointController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $points = PatrolPoint::where('tenant_id', $request->user()->tenant_id)
            ->with(['nfcTags', 'qrTokens'])
            ->get();

        return response()->json($points);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
        ]);

        $point = PatrolPoint::create([
            'tenant_id' => $request->user()->tenant_id,
            'name' => $validated['name'],
        ]);

        return response()->json($point, 201);
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $point = PatrolPoint::where('tenant_id', $request->user()->tenant_id)
            ->with(['nfcTags', 'qrTokens'])
            ->findOrFail($id);

        return response()->json($point);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $point = PatrolPoint::where('tenant_id', $request->user()->tenant_id)
            ->findOrFail($id);

        $validated = $request->validate([
            'name' => 'sometimes|string|max:255',
        ]);

        $point->update($validated);

        return response()->json($point);
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        $point = PatrolPoint::where('tenant_id', $request->user()->tenant_id)
            ->findOrFail($id);

        $point->delete();

        return response()->json(['message' => 'Point deleted']);
    }

    public function bindNfc(Request $request, int $id): JsonResponse
    {
        $point = PatrolPoint::where('tenant_id', $request->user()->tenant_id)
            ->findOrFail($id);

        $validated = $request->validate([
            'nfc_uid' => 'required|string',
        ]);

        $uidHash = hash('sha256', $validated['nfc_uid']);

        $nfcTag = NfcTag::updateOrCreate(
            ['patrol_point_id' => $point->id, 'uid_hash' => $uidHash],
            []
        );

        return response()->json(['message' => 'NFC tag bound', 'nfc_tag' => $nfcTag]);
    }

    public function createQr(Request $request, int $id): JsonResponse
    {
        $point = PatrolPoint::where('tenant_id', $request->user()->tenant_id)
            ->findOrFail($id);

        $validated = $request->validate([
            'expires_at' => 'nullable|date|after:now',
        ]);

        $plainToken = Str::random(32);
        $tokenHash = hash('sha256', $plainToken);

        $qrToken = QrToken::create([
            'patrol_point_id' => $point->id,
            'token_hash' => $tokenHash,
            'expires_at' => $validated['expires_at'] ?? null,
        ]);

        // Return the plain token (only time it's visible)
        return response()->json([
            'token' => $plainToken,
            'expires_at' => $qrToken->expires_at,
            'qr_token' => $qrToken,
        ]);
    }
}