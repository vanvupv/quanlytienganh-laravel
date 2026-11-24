<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('vocab_study_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->foreignId('word_id')->constrained('vocab_words')->onDelete('cascade');
            $table->unsignedInteger('duration_seconds')->default(0);
            $table->unsignedSmallInteger('duration_minutes')->default(1);
            $table->string('study_mode', 20)->default('guided'); // 'guided', 'quick', 'manual'
            $table->unsignedTinyInteger('completed_steps')->default(0);
            $table->unsignedTinyInteger('total_steps')->default(5);
            $table->json('completed_step_keys')->nullable();
            $table->text('personal_example')->nullable();
            $table->timestamps();

            $table->index(['word_id', 'user_id', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('vocab_study_sessions');
    }
};
