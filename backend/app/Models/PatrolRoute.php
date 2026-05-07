<?php

namespace App\Models;

use App\Enums\SequenceMode;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class PatrolRoute extends Model
{
    use HasFactory;

    protected $fillable = [
        'tenant_id',
        'name',
        'sequence_mode',
        'in_time_minutes',
    ];

    protected function casts(): array
    {
        return [
            'sequence_mode' => SequenceMode::class,
            'in_time_minutes' => 'integer',
        ];
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function patrolPoints(): BelongsToMany
    {
        return $this->belongsToMany(PatrolPoint::class, 'patrol_route_points', 'route_id', 'patrol_point_id')
            ->withPivot('sequence')
            ->orderBy('patrol_route_points.sequence');
    }

    public function instances(): HasMany
    {
        return $this->hasMany(PatrolInstance::class);
    }
}