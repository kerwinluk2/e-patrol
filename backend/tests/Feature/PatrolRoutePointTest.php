<?php

namespace Tests\Feature;

use Tests\TestCase;

class PatrolRoutePointTest extends TestCase
{
    public function test_route_point_exists()
    {
        $this->assertTrue(class_exists(\App\Models\PatrolRoutePoint::class));
    }
}