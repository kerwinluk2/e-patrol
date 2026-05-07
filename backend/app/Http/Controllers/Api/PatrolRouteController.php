<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\PatrolRoute;
use App\Models\PatrolRoutePoint;
use App\Models\PatrolPoint;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PatrolRouteController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $routes = PatrolRoute::where('tenant_id', $request->user()->tenant_id)
            ->with('patrolPoints')
            ->get();

        return response()->json($routes);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'sequence_mode' => 'required|in:MANDATORY,OPTIONAL',
            'in_time_minutes' => 'required|integer|min:1',
            'point_ids' => 'array',
            'point_ids.*' => 'exists:patrol_points,id',
        ]);

        $route = PatrolRoute::create([
            'tenant_id' => $request->user()->tenant_id,
            'name' => $validated['name'],
            'sequence_mode' => $validated['sequence_mode'],
            'in_time_minutes' => $validated['in_time_minutes'],
        ]);

        if (!empty($validated['point_ids'])) {
            foreach ($validated['point_ids'] as $seq => $pointId) {
                PatrolRoutePoint::create([
                    'route_id' => $route->id,
                    'patrol_point_id' => $pointId,
                    'sequence' => $seq,
                ]);
            }
        }

        return response()->json($route->load('patrolPoints'), 201);
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $route = PatrolRoute::where('tenant_id', $request->user()->tenant_id)
            ->with('patrolPoints')
            ->findOrFail($id);

        return response()->json($route);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $route = PatrolRoute::where('tenant_id', $request->user()->tenant_id)
            ->findOrFail($id);

        $validated = $request->validate([
            'name' => 'sometimes|string|max:255',
            'sequence_mode' => 'sometimes|in:MANDATORY,OPTIONAL',
            'in_time_minutes' => 'sometimes|integer|min:1',
            'point_ids' => 'sometimes|array',
            'point_ids.*' => 'exists:patrol_points,id',
        ]);

        $route->update($validated);

        if (isset($validated['point_ids'])) {
            // Replace all route points
            PatrolRoutePoint::where('route_id', $route->id)->delete();
            foreach ($validated['point_ids'] as $seq => $pointId) {
                PatrolRoutePoint::create([
                    'route_id' => $route->id,
                    'patrol_point_id' => $pointId,
                    'sequence' => $seq,
                ]);
            }
        }

        return response()->json($route->load('patrolPoints'));
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        $route = PatrolRoute::where('tenant_id', $request->user()->tenant_id)
            ->findOrFail($id);

        $route->delete();

        return response()->json(['message' => 'Route deleted']);
    }

    public function points(Request $request, int $id): JsonResponse
    {
        $route = PatrolRoute::where('tenant_id', $request->user()->tenant_id)
            ->with(['patrolPoints' => function ($q) {
                $q->orderBy('patrol_route_points.sequence');
            }])
            ->findOrFail($id);

        return response()->json($route->patrolPoints);
    }
}