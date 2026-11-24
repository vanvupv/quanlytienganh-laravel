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
        Schema::create('vocab_lesson_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('word_id')->constrained('vocab_words')->onDelete('cascade');
            $table->foreignId('user_id')->nullable()->constrained('users')->onDelete('set null');
            $table->unsignedInteger('version_number')->default(1);
            $table->string('role_type', 20)->default('user'); // 'admin' or 'user'
            $table->longText('content');
            $table->string('change_note', 255)->nullable();
            $table->boolean('is_current')->default(true);
            $table->timestamps();

            $table->index(['word_id', 'user_id', 'role_type']);
            $table->index(['word_id', 'role_type', 'is_current']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('vocab_lesson_versions');
    }
};
