<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('nfc_tags', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patrol_point_id')->constrained()->cascadeOnDelete();
            $table->string('uid_hash'); // hashed for privacy
            $table->timestamps();
            $table->unique(['patrol_point_id', 'uid_hash']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('nfc_tags');
    }
};