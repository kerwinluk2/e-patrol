<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('patrol_route_points', function (Blueprint $table) {
            $table->id();
            $table->foreignId('route_id')->constrained('patrol_routes')->cascadeOnDelete();
            $table->foreignId('patrol_point_id')->constrained('patrol_points')->cascadeOnDelete();
            $table->integer('sequence')->default(0);
            $table->unique(['route_id', 'patrol_point_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('patrol_route_points');
    }
};