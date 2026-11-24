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
            if (!Schema::hasColumn('vocab_words', 'frequency_level')) {
                $table->string('frequency_level', 30)->nullable()->after('us_phonetic');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('vocab_words', function (Blueprint $table) {
            if (Schema::hasColumn('vocab_words', 'frequency_level')) {
                $table->dropColumn('frequency_level');
            }
        });
    }
};
