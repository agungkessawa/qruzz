<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('quiz_questions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('quiz_template_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('position');
            $table->text('prompt');
            $table->json('options');
            $table->char('correct_option', 1);
            $table->unsignedSmallInteger('duration_seconds');
            $table->string('image_path')->nullable();
            $table->string('image_alt')->nullable();
            $table->timestamps();
            $table->unique(['quiz_template_id', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quiz_questions');
    }
};
