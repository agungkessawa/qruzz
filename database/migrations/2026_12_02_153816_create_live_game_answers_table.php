<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('live_game_answers', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('live_game_participant_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('question_number');
            $table->char('selected_option', 1);
            $table->unsignedInteger('response_time_ms');
            $table->unsignedSmallInteger('pure_score');
            $table->unsignedSmallInteger('speed_score');
            $table->timestamps();
            $table->unique(['live_game_participant_id', 'question_number'], 'live_answers_participant_question_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('live_game_answers');
    }
};
