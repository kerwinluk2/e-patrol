<?php

namespace App\Services;

use App\Enums\PointStatus;
use App\Enums\RouteStatus;
use App\Models\PatrolCheckpoint;
use App\Models\PatrolInstance;
use App\Models\PatrolRoute;

class RouteStatusCalculator
{
    /**
     * Calculate route status based on checkpoint statuses
     * Priority order:
     * 1. Any INVALID_SEQUENCE → FAILED_SEQUENCE
     * 2. Any MISSED or SKIPPED_WITH_REASON on mandatory → FAILED_MISSED_POINT
     * 3. Any LATE → COMPLETED_LATE
     * 4. Otherwise → COMPLETED_OK
     */
    public function calculate(PatrolInstance $instance): RouteStatus
    {
        $route = $instance->route;
        $checkpoints = $instance->checkpoints;

        // If no checkpoints yet, it's in progress or not started
        if ($checkpoints->isEmpty()) {
            return RouteStatus::NOT_STARTED;
        }

        // If there are checkpoints but not all are checked in, and no failure conditions are met yet
        $hasPending = $checkpoints->contains(fn($cp) => in_array($cp->status, [PointStatus::INVALID]));


        // Check for INVALID_SEQUENCE (highest priority)
        $hasInvalidSequence = $checkpoints->contains(fn($cp) => $cp->status === PointStatus::INVALID_SEQUENCE);
        if ($hasInvalidSequence) {
            return RouteStatus::FAILED_SEQUENCE;
        }

        // Check for MISSED or SKIPPED_WITH_REASON on mandatory route
        if ($route->sequence_mode === \App\Enums\SequenceMode::MANDATORY) {
            $hasFailedMandatory = $checkpoints->contains(fn($cp) => 
                $cp->status === PointStatus::MISSED || 
                $cp->status === PointStatus::SKIPPED_WITH_REASON
            );
            if ($hasFailedMandatory) {
                return RouteStatus::FAILED_MISSED_POINT;
            }
        }

        if ($hasPending) {
            return RouteStatus::IN_PROGRESS;
        }

        // Check for LATE
        $hasLate = $checkpoints->contains(fn($cp) => $cp->status === PointStatus::LATE);
        if ($hasLate) {
            return RouteStatus::COMPLETED_LATE;
        }

        // All checkpoints are ON_TIME
        return RouteStatus::COMPLETED_OK;
    }

    /**
     * Mark remaining checkpoints as MISSED if route is completed/failed
     */
    public function markMissedCheckpoints(PatrolInstance $instance): void
    {
        $checkedInPointIds = $instance->checkpoints->pluck('patrol_point_id')->toArray();
        
        $routePointIds = $instance->route->patrolPoints->pluck('id')->toArray();
        $missedPointIds = array_diff($routePointIds, $checkedInPointIds);

        foreach ($missedPointIds as $pointId) {
            PatrolCheckpoint::create([
                'patrol_instance_id' => $instance->id,
                'patrol_point_id' => $pointId,
                'status' => PointStatus::MISSED,
            ]);
        }
    }
}