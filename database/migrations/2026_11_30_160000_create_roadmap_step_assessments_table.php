<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('roadmap_step_assessments')) {
            Schema::create('roadmap_step_assessments', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->string('roadmap_step_id', 80);
                $table->foreignId('assessment_id')->constrained('assessments')->cascadeOnDelete();
                $table->boolean('is_required')->default(true);
                $table->integer('sort_order')->default(0);
                $table->timestamps();

                $table->unique(['user_id', 'roadmap_step_id', 'assessment_id'], 'rsa_user_step_assessment_unique');
                $table->index(['user_id', 'roadmap_step_id']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('roadmap_step_assessments');
    }
};
