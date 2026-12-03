<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('live_game_participants', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('live_game_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained()->restrictOnDelete();
            $table->string('student_name');
            $table->string('nim', 32);
            $table->char('session_token', 64)->nullable();
            $table->unsignedInteger('pure_score')->default(0);
            $table->unsignedInteger('speed_score')->default(0);
            $table->timestamps();
            $table->unique(['live_game_id', 'student_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('live_game_participants');
    }
};
