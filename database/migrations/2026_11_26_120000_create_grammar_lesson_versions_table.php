<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('grammar_lesson_versions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('lesson_id');
            $table->unsignedBigInteger('user_id')->nullable();
            $table->unsignedInteger('version_number')->default(1);
            $table->string('role_type', 20)->default('user'); // 'admin' | 'user'
            $table->longText('content');
            $table->string('change_note', 255)->nullable();
            $table->boolean('is_current')->default(true);
            $table->timestamps();

            $table->index(['lesson_id', 'role_type', 'is_current'], 'glv_lesson_role_current_idx');
            $table->index(['lesson_id', 'user_id', 'is_current'], 'glv_lesson_user_current_idx');
            $table->foreign('lesson_id')->references('id')->on('grammar_lessons')->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('grammar_lesson_versions');
    }
};
