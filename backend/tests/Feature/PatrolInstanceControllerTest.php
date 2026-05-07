<?php

namespace Tests\Feature;

use App\Enums\PointStatus;
use App\Enums\RouteStatus;
use App\Enums\SequenceMode;
use App\Models\PatrolCheckpoint;
use App\Models\PatrolInstance;
use App\Models\PatrolPoint;
use App\Models\PatrolRoute;
use App\Models\PatrolRoutePoint;
use App\Models\User;
use App\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PatrolInstanceControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_skip_checkpoint_updates_status()
    {
        $tenant = Tenant::factory()->create();
        $user = User::factory()->create(['tenant_id' => $tenant->id]);
        $route = PatrolRoute::factory()->create([
            'tenant_id' => $tenant->id,
            'sequence_mode' => SequenceMode::OPTIONAL,
        ]);

        $point1 = PatrolPoint::factory()->create(['tenant_id' => $tenant->id]);
        $point2 = PatrolPoint::factory()->create(['tenant_id' => $tenant->id]);

        PatrolRoutePoint::create(['route_id' => $route->id, 'patrol_point_id' => $point1->id, 'sequence' => 1]);
        PatrolRoutePoint::create(['route_id' => $route->id, 'patrol_point_id' => $point2->id, 'sequence' => 2]);

        $instance = PatrolInstance::factory()->create([
            'route_id' => $route->id,
            'user_id' => $user->id,
            'status' => RouteStatus::IN_PROGRESS,
            'started_at' => now(),
        ]);

        PatrolCheckpoint::create(['patrol_instance_id' => $instance->id, 'patrol_point_id' => $point1->id, 'status' => PointStatus::INVALID]);
        PatrolCheckpoint::create(['patrol_instance_id' => $instance->id, 'patrol_point_id' => $point2->id, 'status' => PointStatus::INVALID]);

        $response = $this->actingAs($user)->postJson("/api/patrol-points/{$point1->id}/skip", [
            'patrol_instance_id' => $instance->id,
            'skip_reason_code' => 'HAZARD',
        ]);

        $response->assertStatus(200);
        $this->assertEquals(PointStatus::SKIPPED_WITH_REASON, $instance->checkpoints()->where('patrol_point_id', $point1->id)->first()->status);
        $this->assertEquals(RouteStatus::IN_PROGRESS, $instance->fresh()->status);
    }
}
