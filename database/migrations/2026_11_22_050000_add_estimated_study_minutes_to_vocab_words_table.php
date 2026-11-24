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
        Schema::table('vocab_words', function (Blueprint $table) {
            if (!Schema::hasColumn('vocab_words', 'estimated_study_minutes')) {
                $table->unsignedSmallInteger('estimated_study_minutes')->nullable()->after('frequency_level');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('vocab_words', function (Blueprint $table) {
            if (Schema::hasColumn('vocab_words', 'estimated_study_minutes')) {
                $table->dropColumn('estimated_study_minutes');
            }
        });
    }
};
