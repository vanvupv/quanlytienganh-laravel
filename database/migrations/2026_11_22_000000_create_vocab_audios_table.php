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
        Schema::create('vocab_audios', function (Blueprint $table) {
            $table->id();
            $table->foreignId('word_id')->constrained('vocab_words')->onDelete('cascade');
            $table->foreignId('user_id')->nullable()->constrained('users')->onDelete('set null');
            $table->string('label', 120); // e.g. "Giọng Mỹ chuẩn", "Khách hàng Ấn Độ", "Sếp John"
            $table->string('accent', 40)->nullable(); // e.g. "US", "UK", "AU", "IN", "SG", "Other"
            $table->string('speaker_gender', 20)->nullable(); // "male", "female", "other"
            $table->string('source_type', 20)->default('upload'); // "upload", "record", "url"
            $table->string('audio_path', 500)->nullable(); // relative path on public disk
            $table->string('audio_url', 1000)->nullable(); // external audio URL
            $table->text('note')->nullable(); // pronunciation note
            $table->boolean('is_default')->default(false);
            $table->timestamps();

            $table->index(['word_id', 'is_default']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('vocab_audios');
    }
};
