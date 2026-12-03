<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('live_games', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('course_class_id')->constrained()->restrictOnDelete();
            $table->foreignId('quiz_template_id')->constrained()->restrictOnDelete();
            $table->foreignId('host_id')->constrained('users')->restrictOnDelete();
            $table->char('join_code', 26)->unique();
            $table->char('projector_code', 32)->unique();
            $table->unsignedTinyInteger('active_slot')->nullable()->unique();
            $table->string('class_label', 320);
            $table->string('quiz_title', 150);
            $table->string('state', 16);
            $table->json('question');
            $table->json('eligible_students');
            $table->unsignedBigInteger('starts_at_ms')->nullable();
            $table->unsignedBigInteger('ends_at_ms')->nullable();
            $table->unsignedBigInteger('closed_at_ms')->nullable();
            $table->unsignedBigInteger('revealed_at_ms')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('live_games');
    }
};
