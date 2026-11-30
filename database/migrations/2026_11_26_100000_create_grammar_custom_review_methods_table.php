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
        Schema::create('grammar_custom_review_methods', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lesson_id')->constrained('grammar_lessons')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('name');
            $table->text('description')->nullable();
            $table->unsignedTinyInteger('passing_score')->default(80);
            $table->json('items');
            $table->timestamps();
        });

        Schema::table('grammar_reviews', function (Blueprint $table) {
            $table->string('review_mode', 40)->default('structured_recall')->after('lesson_id');
            $table->foreignId('custom_method_id')
                ->nullable()
                ->after('review_mode')
                ->constrained('grammar_custom_review_methods')
                ->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('grammar_reviews', function (Blueprint $table) {
            $table->dropConstrainedForeignId('custom_method_id');
            $table->dropColumn('review_mode');
        });

        Schema::dropIfExists('grammar_custom_review_methods');
    }
};
