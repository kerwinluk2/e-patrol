<?php

namespace Database\Factories;

use App\Models\PatrolRoute;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class PatrolInstanceFactory extends Factory
{
    public function definition(): array
    {
        return [
            'route_id' => PatrolRoute::factory(),
            'user_id' => User::factory(),
            'status' => 'NOT_STARTED',
        ];
    }
}
