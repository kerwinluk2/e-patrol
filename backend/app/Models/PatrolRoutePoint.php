<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\Pivot;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class PatrolRoutePoint extends Pivot
{
    use HasFactory;

    protected $table = 'patrol_route_points';

    public $timestamps = false;

    protected $fillable = [
        'route_id',
        'patrol_point_id',
        'sequence',
    ];
}
