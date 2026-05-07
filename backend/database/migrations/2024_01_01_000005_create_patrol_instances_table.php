<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('patrol_instances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('route_id')->constrained('patrol_routes')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('status')->default('NOT_STARTED'); // NOT_STARTED, IN_PROGRESS, COMPLETED_OK, COMPLETED_LATE, FAILED_SEQUENCE, FAILED_MISSED_POINT
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('patrol_instances');
    }
};