<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vocab_batch_sessions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->default(1)->index();
            $table->unsignedTinyInteger('round_number')->default(1)->index(); // 1, 2, 3, or 0 (custom/quick)
            $table->unsignedInteger('session_number')->default(1);
            $table->string('title');
            $table->unsignedInteger('word_range_start')->nullable();
            $table->unsignedInteger('word_range_end')->nullable();
            $table->unsignedInteger('total_words')->default(100);
            $table->unsignedInteger('target_minutes')->default(30);
            $table->unsignedInteger('correct_count')->default(0);
            $table->unsignedInteger('wrong_count')->default(0);
            $table->unsignedInteger('skipped_count')->default(0);
            $table->unsignedTinyInteger('accuracy_percent')->default(0);
            $table->unsignedInteger('duration_seconds')->default(0);
            $table->string('status', 20)->default('in_progress')->index(); // in_progress, completed
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('vocab_batch_session_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('batch_session_id')
                ->constrained('vocab_batch_sessions')
                ->cascadeOnDelete();
            $table->foreignId('word_id')
                ->constrained('vocab_words')
                ->cascadeOnDelete();
            $table->unsignedInteger('item_order')->default(1);
            $table->string('expected_word');
            $table->text('expected_meaning')->nullable();
            $table->string('typed_word')->nullable();
            $table->text('typed_meaning')->nullable();
            $table->string('result', 20)->default('pending')->index(); // pending, correct, wrong, skipped
            $table->boolean('is_flagged')->default(false)->index();
            $table->unsignedInteger('time_spent_seconds')->default(0);
            $table->timestamps();

            $table->index(['batch_session_id', 'item_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vocab_batch_session_items');
        Schema::dropIfExists('vocab_batch_sessions');
    }
};
