<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Tenant extends Model
{
    use HasFactory;

    protected $fillable = ['name'];

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function patrolRoutes(): HasMany
    {
        return $this->hasMany(PatrolRoute::class);
    }

    public function patrolPoints(): HasMany
    {
        return $this->hasMany(PatrolPoint::class);
    }
}