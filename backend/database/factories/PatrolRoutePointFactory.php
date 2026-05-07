<?php

namespace Database\Factories;

use App\Models\PatrolPoint;
use App\Models\PatrolRoute;
use Illuminate\Database\Eloquent\Factories\Factory;
use App\Models\PatrolRoutePoint;

class PatrolRoutePointFactory extends Factory
{
    protected $model = PatrolRoutePoint::class;

    public function definition(): array
    {
        return [
            'route_id' => PatrolRoute::factory(),
            'patrol_point_id' => PatrolPoint::factory(),
            'sequence' => 1,
        ];
    }
}
