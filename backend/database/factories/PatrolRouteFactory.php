<?php

namespace Database\Factories;

use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;

class PatrolRouteFactory extends Factory
{
    public function definition(): array
    {
        return [
            'tenant_id' => Tenant::factory(),
            'name' => $this->faker->name,
            'sequence_mode' => 'OPTIONAL',
            'in_time_minutes' => 60,
        ];
    }
}
