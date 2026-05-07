<?php

namespace Tests\Feature;

use App\Enums\PointStatus;
use App\Enums\SequenceMode;
use App\Models\PatrolCheckpoint;
use App\Models\PatrolInstance;
use App\Models\PatrolRoute;
use App\Models\PatrolRoutePoint;
use App\Models\PatrolPoint;
use App\Services\RouteRuleEngine;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RouteRuleEngineTest extends TestCase
{
    use RefreshDatabase;

    public function test_validate_sequence_with_skipped_previous()
    {
        $engine = new RouteRuleEngine();
        $route = PatrolRoute::factory()->create(['sequence_mode' => SequenceMode::MANDATORY]);
        $instance = PatrolInstance::factory()->create(['route_id' => $route->id]);

        $point1 = PatrolRoutePoint::factory()->create(['route_id' => $route->id, 'sequence' => 1]);
        $point2 = PatrolRoutePoint::factory()->create(['route_id' => $route->id, 'sequence' => 2]);

        PatrolCheckpoint::create([
            'patrol_instance_id' => $instance->id,
            'patrol_point_id' => $point1->patrol_point_id,
            'status' => PointStatus::SKIPPED_WITH_REASON,
        ]);

        $this->assertTrue($engine->validateSequence($instance, $point2));
    }
}
