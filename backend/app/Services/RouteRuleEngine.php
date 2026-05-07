<?php

namespace App\Services;

use App\Enums\PointStatus;
use App\Enums\SequenceMode;
use App\Models\PatrolCheckpoint;
use App\Models\PatrolInstance;
use App\Models\PatrolRoute;
use App\Models\PatrolRoutePoint;
use Carbon\Carbon;

class RouteRuleEngine
{
    /**
     * Validate sequence rules for a checkpoint
     */
    public function validateSequence(PatrolInstance $instance, PatrolRoutePoint $routePoint): bool
    {
        $route = $instance->route;
        
        if ($route->sequence_mode === SequenceMode::OPTIONAL) {
            return true;
        }

        $previousPoints = PatrolRoutePoint::where('route_id', $route->id)
            ->where('sequence', '<', $routePoint->sequence)
            ->pluck('patrol_point_id');

        if ($previousPoints->isEmpty()) {
            return true;
        }

        $checkedInPoints = PatrolCheckpoint::where('patrol_instance_id', $instance->id)
            ->whereIn('patrol_point_id', $previousPoints)
            ->whereNotIn('status', [PointStatus::INVALID, PointStatus::MISSED])
            ->pluck('patrol_point_id');

        return $checkedInPoints->count() === $previousPoints->count();
    }

    /**
     * Calculate point status based on timing
     */
    public function calculatePointStatus(
        PatrolInstance $instance,
        int $pointId,
        ?Carbon $checkinTime = null
    ): PointStatus {
        $route = $instance->route;
        $checkinTime = $checkinTime ?? Carbon::now();

        if (!$instance->started_at) {
            return PointStatus::INVALID;
        }

        // Find the route point and its sequence
        $routePoint = PatrolRoutePoint::where('route_id', $route->id)
            ->where('patrol_point_id', $pointId)
            ->first();

        if (!$routePoint) {
            return PointStatus::INVALID;
        }

        // Validate sequence (only for MANDATORY mode)
        if ($route->sequence_mode === SequenceMode::MANDATORY) {
            if (!$this->validateSequence($instance, $routePoint)) {
                return PointStatus::INVALID_SEQUENCE;
            }
        }

        // Calculate if late
        $expectedTime = $this->calculateExpectedTime($instance, $routePoint->sequence);
        if ($checkinTime->gt($expectedTime)) {
            return PointStatus::LATE;
        }

        return PointStatus::ON_TIME;
    }

    /**
     * Calculate expected check-in time for a point based on sequence
     */
    public function calculateExpectedTime(PatrolInstance $instance, int $sequence): Carbon
    {
        $route = $instance->route;
        $startTime = $instance->started_at;

        // Simple model: each point has an expected time window
        // First point expected at start + buffer
        // Subsequent points expected at (start + sequence * in_time_minutes / total_points)
        $totalPoints = $route->patrolPoints()->count();
        if ($totalPoints === 0) {
            $totalPoints = 1;
        }

        $minutesPerPoint = $route->in_time_minutes / $totalPoints;
        return $startTime->copy()->addMinutes($sequence * $minutesPerPoint);
    }

    /**
     * Determine if a point should be marked late based on timing
     */
    public function isLate(PatrolInstance $instance, int $pointId, ?Carbon $checkinTime = null): bool
    {
        $checkinTime = $checkinTime ?? Carbon::now();
        $status = $this->calculatePointStatus($instance, $pointId, $checkinTime);
        return $status === PointStatus::LATE;
    }
}