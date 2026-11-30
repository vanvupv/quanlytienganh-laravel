<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('grammar_periodic_assessments', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('period_type', 20)->default('weekly'); // weekly | monthly
            $table->string('period_label', 60)->nullable();
            $table->string('scope_type', 30)->default('studied'); // studied | category | custom
            $table->json('lesson_ids')->nullable();
            $table->unsignedInteger('total_questions')->default(0);
            $table->unsignedInteger('correct_questions')->default(0);
            $table->unsignedInteger('score')->default(0);
            $table->unsignedInteger('passing_score')->default(80);
            $table->boolean('passed')->default(false);
            $table->unsignedInteger('duration_seconds')->default(0);
            $table->json('details')->nullable();
            $table->json('weak_lesson_ids')->nullable();
            $table->text('notes')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('grammar_periodic_assessments');
    }
};
