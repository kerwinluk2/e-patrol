<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('patrol_checkpoints', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patrol_instance_id')->constrained('patrol_instances')->cascadeOnDelete();
            $table->foreignId('patrol_point_id')->constrained('patrol_points')->cascadeOnDelete();
            $table->string('status')->default('PENDING'); // ON_TIME, LATE, INVALID_SEQUENCE, SKIPPED_WITH_REASON, MISSED, INVALID, PENDING
            $table->timestamp('checkin_time')->nullable();
            $table->string('skip_reason_code')->nullable();
            $table->text('skip_reason_text')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('patrol_checkpoints');
    }
};