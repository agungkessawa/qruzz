<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('live_games', function (Blueprint $table) {
            $table->unsignedSmallInteger('question_number')->default(1);
            $table->json('following_questions')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('live_games', function (Blueprint $table) {
            $table->dropColumn(['question_number', 'following_questions']);
        });
    }
};
