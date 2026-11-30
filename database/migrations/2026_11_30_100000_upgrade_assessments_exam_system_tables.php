<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        $driver = DB::getDriverName();

        // 1. Bảng danh mục câu hỏi / đề thi
        if (!Schema::hasTable('question_categories')) {
            Schema::create('question_categories', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('slug')->unique();
                $table->string('description')->nullable();
                $table->string('color', 30)->default('#2563eb');
                $table->string('icon', 60)->default('bi-bookmark-star');
                $table->integer('sort_order')->default(0);
                $table->timestamps();
            });

            $now = now();
            DB::table('question_categories')->insert([
                [
                    'name' => 'Từ vựng',
                    'slug' => 'vocabulary',
                    'description' => 'Câu hỏi kiểm tra nghĩa, từ loại, đồng nghĩa - trái nghĩa',
                    'color' => '#2563eb',
                    'icon' => 'bi-book',
                    'sort_order' => 1,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
                [
                    'name' => 'Ngữ pháp',
                    'slug' => 'grammar',
                    'description' => 'Thì động từ, cấu trúc câu, mệnh đề, giới từ',
                    'color' => '#7c3aed',
                    'icon' => 'bi-diagram-3',
                    'sort_order' => 2,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
                [
                    'name' => 'Đọc hiểu',
                    'slug' => 'reading',
                    'description' => 'Đoạn văn đọc hiểu, True/False/Not Given, chọn ý chính',
                    'color' => '#059669',
                    'icon' => 'bi-file-earmark-text',
                    'sort_order' => 3,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
                [
                    'name' => 'Nghe hiểu',
                    'slug' => 'listening',
                    'description' => 'Câu hỏi luyện nghe và điền thông tin',
                    'color' => '#0891b2',
                    'icon' => 'bi-headphones',
                    'sort_order' => 4,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
                [
                    'name' => 'Viết / Tự luận',
                    'slug' => 'writing',
                    'description' => 'Viết lại câu, viết đoạn văn và tự luận',
                    'color' => '#d97706',
                    'icon' => 'bi-pencil-square',
                    'sort_order' => 5,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
                [
                    'name' => 'TOEIC',
                    'slug' => 'toeic',
                    'description' => 'Đề thi & câu hỏi theo chuẩn TOEIC Part 1 - Part 7',
                    'color' => '#dc2626',
                    'icon' => 'bi-award',
                    'sort_order' => 6,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
                [
                    'name' => 'IELTS',
                    'slug' => 'ielts',
                    'description' => 'Đề thi & câu hỏi học thuật chuẩn IELTS',
                    'color' => '#e11d48',
                    'icon' => 'bi-mortarboard',
                    'sort_order' => 7,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
                [
                    'name' => 'Tổng hợp',
                    'slug' => 'general',
                    'description' => 'Đề thi tổng hợp nhiều kỹ năng tiếng Anh',
                    'color' => '#475569',
                    'icon' => 'bi-collection',
                    'sort_order' => 8,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
            ]);
        }

        if ($driver === 'sqlite') {
            $this->upgradeSqlite();
        } else {
            $this->upgradeMysql();
        }
    }

    private function upgradeSqlite(): void
    {
        DB::statement('PRAGMA foreign_keys = OFF');

        try {
            // 2. Recreate bảng assessments để bỏ CHECK constraint trên type và cho phép start_time/end_time NULL
            if (!Schema::hasColumn('assessments', 'source')) {
                $existingAssessments = DB::table('assessments')->get();

                Schema::dropIfExists('assessments_new');
                Schema::create('assessments_new', function (Blueprint $table) {
                    $table->id();
                    $table->string('title');
                    $table->text('description')->nullable();
                    $table->string('type', 50)->default('mixed');
                    $table->string('source', 30)->default('manual');
                    $table->foreignId('category_id')->nullable()->constrained('question_categories')->nullOnDelete();
                    $table->string('method')->nullable();
                    $table->integer('quantity')->default(0);
                    $table->dateTime('start_time')->nullable();
                    $table->dateTime('end_time')->nullable();
                    $table->integer('duration')->default(30);
                    $table->boolean('allow_retake')->default(true);
                    $table->string('location')->nullable();
                    $table->text('note')->nullable();
                    $table->decimal('min_score', 5, 2)->default(0);
                    $table->decimal('min_performance', 5, 2)->default(0);
                    $table->decimal('passing_score', 5, 2)->default(50.00);
                    $table->decimal('total_points', 8, 2)->default(0);
                    $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                    $table->timestamps();
                });

                foreach ($existingAssessments as $row) {
                    DB::table('assessments_new')->insert([
                        'id' => $row->id,
                        'title' => $row->title,
                        'description' => null,
                        'type' => $row->type ?? 'mixed',
                        'source' => 'manual',
                        'category_id' => null,
                        'method' => $row->method ?? null,
                        'quantity' => $row->quantity ?? 0,
                        'start_time' => $row->start_time ?? null,
                        'end_time' => $row->end_time ?? null,
                        'duration' => $row->duration ?? 30,
                        'allow_retake' => true,
                        'location' => $row->location ?? null,
                        'note' => $row->note ?? null,
                        'min_score' => $row->min_score ?? 0,
                        'min_performance' => $row->min_performance ?? 0,
                        'passing_score' => ($row->min_performance ?? 0) > 0 ? $row->min_performance : 50.00,
                        'total_points' => $row->quantity ?? 0,
                        'created_by' => null,
                        'created_at' => $row->created_at ?? now(),
                        'updated_at' => $row->updated_at ?? now(),
                    ]);
                }

                Schema::drop('assessments');
                Schema::rename('assessments_new', 'assessments');
            }

            // 3. Recreate bảng assessment_details để gỡ FK hỏng tới bảng cũ `vocabulary` và thêm các cột mới
            if (!Schema::hasColumn('assessment_details', 'question_type')) {
                $existingDetails = DB::table('assessment_details')->get();

                Schema::dropIfExists('assessment_details_new');
                Schema::create('assessment_details_new', function (Blueprint $table) {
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
                    DB::table('assessment_details_new')->insert([
                        'id' => $row->id,
                        'assessment_id' => $row->assessment_id,
                        'question_type' => 'fill_blank',
                        'category_id' => null,
                        'section_title' => null,
                        'passage_group' => null,
                        'passage_content' => null,
                        'vocabulary_id' => $row->vocabulary_id ?? null,
                        'grammar_id' => $row->grammar_id ?? null,
                        'question' => $row->question ?? null,
                        'options' => null,
                        'answer' => $row->answer ?? null,
                        'explanation' => null,
                        'skill' => $row->skill ?? null,
                        'point' => (float) ($row->point ?? 1),
                        'sort_order' => $idx + 1,
                        'created_at' => $row->created_at ?? now(),
                        'updated_at' => $row->updated_at ?? now(),
                    ]);
                }

                Schema::drop('assessment_details');
                Schema::rename('assessment_details_new', 'assessment_details');
            }

            // 4. Recreate bảng user_assessments để bỏ UNIQUE(user_id, assessment_id)
            if (!Schema::hasColumn('user_assessments', 'attempt_number')) {
                $existingAttempts = DB::table('user_assessments')->get();

                Schema::dropIfExists('user_assessments_new');
                Schema::create('user_assessments_new', function (Blueprint $table) {
                    $table->id();
                    $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                    $table->foreignId('assessment_id')->constrained()->cascadeOnDelete();
                    $table->integer('attempt_number')->default(1);
                    $table->string('mode', 30)->default('full');
                    $table->json('question_ids')->nullable();
                    $table->integer('score')->nullable();
                    $table->integer('total_questions')->default(0);
                    $table->integer('correct_count')->default(0);
                    $table->integer('wrong_count')->default(0);
                    $table->integer('blank_count')->default(0);
                    $table->decimal('earned_points', 8, 2)->default(0);
                    $table->decimal('max_points', 8, 2)->default(0);
                    $table->decimal('percentage', 5, 2)->default(0);
                    $table->boolean('is_passed')->default(false);
                    $table->string('status', 20)->default('in_progress');
                    $table->timestamp('started_at')->nullable();
                    $table->timestamp('finished_at')->nullable();
                    $table->integer('duration_seconds')->default(0);
                    $table->timestamps();

                    $table->index(['user_id', 'assessment_id']);
                });

                foreach ($existingAttempts as $row) {
                    $isFinished = !empty($row->finished_at);
                    DB::table('user_assessments_new')->insert([
                        'id' => $row->id,
                        'user_id' => $row->user_id,
                        'assessment_id' => $row->assessment_id,
                        'attempt_number' => 1,
                        'mode' => 'full',
                        'question_ids' => null,
                        'score' => $row->score ?? 0,
                        'total_questions' => 0,
                        'correct_count' => (int) ($row->score ?? 0),
                        'wrong_count' => 0,
                        'blank_count' => 0,
                        'earned_points' => (float) ($row->score ?? 0),
                        'max_points' => 0,
                        'percentage' => 0,
                        'is_passed' => false,
                        'status' => $isFinished ? 'completed' : 'in_progress',
                        'started_at' => $row->started_at ?? null,
                        'finished_at' => $row->finished_at ?? null,
                        'duration_seconds' => 0,
                        'created_at' => $row->created_at ?? now(),
                        'updated_at' => $row->updated_at ?? now(),
                    ]);
                }

                Schema::drop('user_assessments');
                Schema::rename('user_assessments_new', 'user_assessments');
            }

            // 5. Nâng cấp bảng results
            Schema::table('results', function (Blueprint $table) {
                if (!Schema::hasColumn('results', 'user_assessment_id')) {
                    $table->unsignedBigInteger('user_assessment_id')->nullable();
                }
                if (!Schema::hasColumn('results', 'earned_point')) {
                    $table->decimal('earned_point', 6, 2)->default(0);
                }
                if (!Schema::hasColumn('results', 'is_graded')) {
                    $table->boolean('is_graded')->default(true);
                }
                if (!Schema::hasColumn('results', 'self_note')) {
                    $table->text('self_note')->nullable();
                }
            });
        } finally {
            DB::statement('PRAGMA foreign_keys = ON');
        }
    }

    private function upgradeMysql(): void
    {
        DB::statement("ALTER TABLE `assessments` MODIFY `type` VARCHAR(50) NOT NULL DEFAULT 'mixed'");
        DB::statement("ALTER TABLE `assessments` MODIFY `start_time` DATETIME NULL");
        DB::statement("ALTER TABLE `assessments` MODIFY `end_time` DATETIME NULL");

        Schema::table('assessments', function (Blueprint $table) {
            if (!Schema::hasColumn('assessments', 'source')) {
                $table->string('source', 30)->default('manual')->after('type');
            }
            if (!Schema::hasColumn('assessments', 'description')) {
                $table->text('description')->nullable()->after('title');
            }
            if (!Schema::hasColumn('assessments', 'category_id')) {
                $table->foreignId('category_id')->nullable()->after('source')
                    ->constrained('question_categories')->nullOnDelete();
            }
            if (!Schema::hasColumn('assessments', 'allow_retake')) {
                $table->boolean('allow_retake')->default(true)->after('duration');
            }
            if (!Schema::hasColumn('assessments', 'passing_score')) {
                $table->decimal('passing_score', 5, 2)->default(50.00)->after('min_performance');
            }
            if (!Schema::hasColumn('assessments', 'total_points')) {
                $table->decimal('total_points', 8, 2)->default(0)->after('passing_score');
            }
            if (!Schema::hasColumn('assessments', 'created_by')) {
                $table->foreignId('created_by')->nullable()->after('total_points')
                    ->constrained('users')->nullOnDelete();
            }
        });

        DB::statement("ALTER TABLE `assessment_details` MODIFY `point` DECIMAL(6,2) NOT NULL DEFAULT 1.00");

        Schema::table('assessment_details', function (Blueprint $table) {
            if (!Schema::hasColumn('assessment_details', 'question_type')) {
                $table->string('question_type', 40)->default('fill_blank')->after('assessment_id');
            }
            if (!Schema::hasColumn('assessment_details', 'category_id')) {
                $table->foreignId('category_id')->nullable()->after('question_type')
                    ->constrained('question_categories')->nullOnDelete();
            }
            if (!Schema::hasColumn('assessment_details', 'section_title')) {
                $table->string('section_title')->nullable()->after('category_id');
            }
            if (!Schema::hasColumn('assessment_details', 'passage_group')) {
                $table->string('passage_group', 100)->nullable()->after('section_title');
            }
            if (!Schema::hasColumn('assessment_details', 'passage_content')) {
                $table->longText('passage_content')->nullable()->after('passage_group');
            }
            if (!Schema::hasColumn('assessment_details', 'options')) {
                $table->json('options')->nullable()->after('question');
            }
            if (!Schema::hasColumn('assessment_details', 'explanation')) {
                $table->text('explanation')->nullable()->after('answer');
            }
            if (!Schema::hasColumn('assessment_details', 'sort_order')) {
                $table->integer('sort_order')->default(0)->after('point');
            }
        });

        $indexes = collect(DB::select("SHOW INDEX FROM `user_assessments`"));
        $hasUniquePair = $indexes->contains(fn ($idx) => $idx->Key_name === 'user_assessments_user_id_assessment_id_unique');
        $hasUserIdx = $indexes->contains(fn ($idx) => $idx->Key_name === 'user_assessments_user_id_index');
        $hasAssessmentIdx = $indexes->contains(fn ($idx) => $idx->Key_name === 'user_assessments_assessment_id_index');

        Schema::table('user_assessments', function (Blueprint $table) use ($hasUniquePair, $hasUserIdx, $hasAssessmentIdx) {
            if (!$hasUserIdx) {
                $table->index('user_id', 'user_assessments_user_id_index');
            }
            if (!$hasAssessmentIdx) {
                $table->index('assessment_id', 'user_assessments_assessment_id_index');
            }
            if ($hasUniquePair) {
                $table->dropUnique('user_assessments_user_id_assessment_id_unique');
            }

            if (!Schema::hasColumn('user_assessments', 'attempt_number')) {
                $table->integer('attempt_number')->default(1)->after('assessment_id');
            }
            if (!Schema::hasColumn('user_assessments', 'mode')) {
                $table->string('mode', 30)->default('full')->after('attempt_number');
            }
            if (!Schema::hasColumn('user_assessments', 'question_ids')) {
                $table->json('question_ids')->nullable()->after('mode');
            }
            if (!Schema::hasColumn('user_assessments', 'total_questions')) {
                $table->integer('total_questions')->default(0)->after('score');
            }
            if (!Schema::hasColumn('user_assessments', 'correct_count')) {
                $table->integer('correct_count')->default(0)->after('total_questions');
            }
            if (!Schema::hasColumn('user_assessments', 'wrong_count')) {
                $table->integer('wrong_count')->default(0)->after('correct_count');
            }
            if (!Schema::hasColumn('user_assessments', 'blank_count')) {
                $table->integer('blank_count')->default(0)->after('wrong_count');
            }
            if (!Schema::hasColumn('user_assessments', 'earned_points')) {
                $table->decimal('earned_points', 8, 2)->default(0)->after('blank_count');
            }
            if (!Schema::hasColumn('user_assessments', 'max_points')) {
                $table->decimal('max_points', 8, 2)->default(0)->after('earned_points');
            }
            if (!Schema::hasColumn('user_assessments', 'percentage')) {
                $table->decimal('percentage', 5, 2)->default(0)->after('max_points');
            }
            if (!Schema::hasColumn('user_assessments', 'is_passed')) {
                $table->boolean('is_passed')->default(false)->after('percentage');
            }
            if (!Schema::hasColumn('user_assessments', 'status')) {
                $table->string('status', 20)->default('in_progress')->after('is_passed');
            }
            if (!Schema::hasColumn('user_assessments', 'duration_seconds')) {
                $table->integer('duration_seconds')->default(0)->after('finished_at');
            }
        });

        DB::table('user_assessments')
            ->whereNotNull('finished_at')
            ->where('status', 'in_progress')
            ->update(['status' => 'completed']);

        DB::statement("ALTER TABLE `results` MODIFY `user_answer` LONGTEXT NULL");

        Schema::table('results', function (Blueprint $table) {
            if (!Schema::hasColumn('results', 'user_assessment_id')) {
                $table->foreignId('user_assessment_id')->nullable()->after('user_id')
                    ->constrained('user_assessments')->cascadeOnDelete();
            }
            if (!Schema::hasColumn('results', 'earned_point')) {
                $table->decimal('earned_point', 6, 2)->default(0)->after('is_correct');
            }
            if (!Schema::hasColumn('results', 'is_graded')) {
                $table->boolean('is_graded')->default(true)->after('earned_point');
            }
            if (!Schema::hasColumn('results', 'self_note')) {
                $table->text('self_note')->nullable()->after('is_graded');
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('question_categories');
    }
};
