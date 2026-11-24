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
        Schema::table('vocab_study_sessions', function (Blueprint $table) {
            if (!Schema::hasColumn('vocab_study_sessions', 'details')) {
                $table->json('details')->nullable()->after('personal_example');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('vocab_study_sessions', function (Blueprint $table) {
            if (Schema::hasColumn('vocab_study_sessions', 'details')) {
                $table->dropColumn('details');
            }
        });
    }
};
