<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (DB::getDriverName() !== 'sqlite') {
            return;
        }

        // Kiểm tra xem bảng assessment_details có FK hỏng trỏ tới bảng 'vocabulary' không
        $fks = DB::select("PRAGMA foreign_key_list('assessment_details')");
        $hasBrokenVocabFk = collect($fks)->contains(fn ($fk) => ($fk->table ?? '') === 'vocabulary');

        if (!$hasBrokenVocabFk) {
            return;
        }

        DB::statement('PRAGMA foreign_keys = OFF');
        try {
            $existingDetails = DB::table('assessment_details')->get();

            Schema::dropIfExists('assessment_details_fixed');
            Schema::create('assessment_details_fixed', function (Blueprint $table) {
                $table->id();
                $table->foreignId('assessment_id')->constrained()->cascadeOnDelete();
                $table->string('question_type', 40)->default('fill_blank');
                $table->foreignId('category_id')->nullable()->constrained('question_categories')->nullOnDelete();
                $table->string('section_title')->nullable();
                $table->string('passage_group', 100)->nullable();
                $table->longText('passage_content')->nullable();
                $table->unsignedBigInteger('vocabulary_id')->nullable();
                $table->unsignedBigInteger('grammar_id')->nullable();
                $table->text('question')->nullable();
                $table->json('options')->nullable();
                $table->text('answer')->nullable();
                $table->text('explanation')->nullable();
                $table->string('skill')->nullable();
                $table->decimal('point', 6, 2)->default(1.00);
                $table->integer('sort_order')->default(0);
                $table->timestamps();
            });

            foreach ($existingDetails as $idx => $row) {
                DB::table('assessment_details_fixed')->insert([
                    'id' => $row->id,
                    'assessment_id' => $row->assessment_id,
                    'question_type' => $row->question_type ?? 'fill_blank',
                    'category_id' => $row->category_id ?? null,
                    'section_title' => $row->section_title ?? null,
                    'passage_group' => $row->passage_group ?? null,
                    'passage_content' => $row->passage_content ?? null,
                    'vocabulary_id' => $row->vocabulary_id ?? null,
                    'grammar_id' => $row->grammar_id ?? null,
                    'question' => $row->question ?? null,
                    'options' => $row->options ?? null,
                    'answer' => $row->answer ?? null,
                    'explanation' => $row->explanation ?? null,
                    'skill' => $row->skill ?? null,
                    'point' => (float) ($row->point ?? 1),
                    'sort_order' => $row->sort_order ?? ($idx + 1),
                    'created_at' => $row->created_at ?? now(),
                    'updated_at' => $row->updated_at ?? now(),
                ]);
            }

            Schema::drop('assessment_details');
            Schema::rename('assessment_details_fixed', 'assessment_details');
        } finally {
            DB::statement('PRAGMA foreign_keys = ON');
        }
    }

    public function down(): void
    {
        // Không cần rollback FK hỏng
    }
};
