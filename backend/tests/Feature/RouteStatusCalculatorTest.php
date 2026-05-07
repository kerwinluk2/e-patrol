<?php

namespace Tests\Feature;

use App\Enums\PointStatus;
use App\Enums\RouteStatus;
use App\Enums\SequenceMode;
use App\Models\PatrolCheckpoint;
use App\Models\PatrolInstance;
use App\Models\PatrolPoint;
use App\Models\PatrolRoute;
use App\Services\RouteStatusCalculator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RouteStatusCalculatorTest extends TestCase
{
    use RefreshDatabase;

    public function test_calculate_not_started()
    {
        $calculator = new RouteStatusCalculator();
        $route = PatrolRoute::factory()->create(['sequence_mode' => SequenceMode::OPTIONAL]);
        $instance = PatrolInstance::factory()->create(['route_id' => $route->id]);

        $this->assertEquals(RouteStatus::NOT_STARTED, $calculator->calculate($instance));
    }

    public function test_calculate_completed_ok()
    {
        $calculator = new RouteStatusCalculator();
        $route = PatrolRoute::factory()->create(['sequence_mode' => SequenceMode::OPTIONAL]);
        $instance = PatrolInstance::factory()->create(['route_id' => $route->id]);
        $point = PatrolPoint::factory()->create();

        PatrolCheckpoint::create([
            'patrol_instance_id' => $instance->id,
            'patrol_point_id' => $point->id,
            'status' => PointStatus::ON_TIME,
        ]);

        $this->assertEquals(RouteStatus::COMPLETED_OK, $calculator->calculate($instance->fresh()));
    }

    public function test_calculate_failed_sequence()
    {
        $calculator = new RouteStatusCalculator();
        $route = PatrolRoute::factory()->create(['sequence_mode' => SequenceMode::OPTIONAL]);
        $instance = PatrolInstance::factory()->create(['route_id' => $route->id]);
        $point = PatrolPoint::factory()->create();

        PatrolCheckpoint::create([
            'patrol_instance_id' => $instance->id,
            'patrol_point_id' => $point->id,
            'status' => PointStatus::INVALID_SEQUENCE,
        ]);

        $this->assertEquals(RouteStatus::FAILED_SEQUENCE, $calculator->calculate($instance->fresh()));
    }

    public function test_calculate_failed_missed_point_mandatory()
    {
        $calculator = new RouteStatusCalculator();
        $route = PatrolRoute::factory()->create(['sequence_mode' => SequenceMode::MANDATORY]);
        $instance = PatrolInstance::factory()->create(['route_id' => $route->id]);
        $point = PatrolPoint::factory()->create();

        PatrolCheckpoint::create([
            'patrol_instance_id' => $instance->id,
            'patrol_point_id' => $point->id,
            'status' => PointStatus::MISSED,
        ]);

        $this->assertEquals(RouteStatus::FAILED_MISSED_POINT, $calculator->calculate($instance->fresh()));
    }

    public function test_calculate_in_progress()
    {
        $calculator = new RouteStatusCalculator();
        $route = PatrolRoute::factory()->create(['sequence_mode' => SequenceMode::OPTIONAL]);
        $instance = PatrolInstance::factory()->create(['route_id' => $route->id]);
        $point = PatrolPoint::factory()->create();

        PatrolCheckpoint::create([
            'patrol_instance_id' => $instance->id,
            'patrol_point_id' => $point->id,
            'status' => PointStatus::INVALID,
        ]);

        $this->assertEquals(RouteStatus::IN_PROGRESS, $calculator->calculate($instance->fresh()));
    }

    public function test_calculate_late()
    {
        $calculator = new RouteStatusCalculator();
        $route = PatrolRoute::factory()->create(['sequence_mode' => SequenceMode::OPTIONAL]);
        $instance = PatrolInstance::factory()->create(['route_id' => $route->id]);
        $point = PatrolPoint::factory()->create();

        PatrolCheckpoint::create([
            'patrol_instance_id' => $instance->id,
            'patrol_point_id' => $point->id,
            'status' => PointStatus::LATE,
        ]);

        $this->assertEquals(RouteStatus::COMPLETED_LATE, $calculator->calculate($instance->fresh()));
    }
}