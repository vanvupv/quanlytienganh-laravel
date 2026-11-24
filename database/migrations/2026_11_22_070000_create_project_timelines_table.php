<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('project_timelines', function (Blueprint $table) {
            $table->id();
            $table->date('work_date')->index();
            $table->string('time_slot', 50)->nullable();
            $table->string('module', 80)->default('general')->index();
            $table->string('title');
            $table->text('summary')->nullable();
            $table->json('details')->nullable();
            $table->json('files_changed')->nullable();
            $table->string('status', 30)->default('completed')->index();
            $table->string('priority', 20)->default('normal');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('project_timelines');
    }
};
