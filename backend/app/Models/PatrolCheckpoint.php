<?php

namespace App\Models;

use App\Enums\PointStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PatrolCheckpoint extends Model
{
    use HasFactory;

    protected $fillable = [
        'patrol_instance_id',
        'patrol_point_id',
        'status',
        'checkin_time',
        'skip_reason_code',
        'skip_reason_text',
    ];

    protected function casts(): array
    {
        return [
            'status' => PointStatus::class,
            'checkin_time' => 'datetime',
        ];
    }

    public function patrolInstance(): BelongsTo
    {
        return $this->belongsTo(PatrolInstance::class);
    }

    public function patrolPoint(): BelongsTo
    {
        return $this->belongsTo(PatrolPoint::class);
    }
}