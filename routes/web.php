<?php

use App\Http\Controllers\HomeController;
use App\Http\Controllers\Document\DocumentController;
use App\Http\Controllers\Grammar\GrammarLessonController;
use App\Http\Controllers\Listening\ListeningController;
use App\Http\Controllers\Listening\ListeningMergerController;
use App\Http\Controllers\Reading\ReadingAnalyzerController;
use App\Models\Document\Document;
use Illuminate\Support\Facades\Route;
// 
use App\Http\Controllers\AssessmentController;
//
use App\Http\Controllers\VocabularyController;
use App\Http\Controllers\VocabBatchSessionController;
//
use App\Http\Controllers\Grammar\GrammarController;
use App\Http\Controllers\Grammar\GrammarCategoryController;
use App\Http\Controllers\Grammar\GrammarTopicController;
use App\Http\Controllers\Grammar\GrammarPeriodicAssessmentController;
use App\Http\Controllers\Grammar\GrammarReviewController;
use App\Http\Controllers\Grammar\GrammarCustomReviewMethodController;
use App\Http\Controllers\Grammar\GrammarEvaluationController;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::post('/home/goal', [HomeController::class, 'updateGoal'])->name('home.goal.update');

// Assessment — Excel / Word / PDF Import, Templates, Categories & History (phải đặt trước resource route)
Route::get('/assessments/template', [AssessmentController::class, 'downloadTemplate'])->name('assessments.template');
Route::get('/assessments/template-word', [AssessmentController::class, 'downloadWordTemplate'])->name('assessments.template.word');
Route::get('/assessments/import', [AssessmentController::class, 'importForm'])->name('assessments.import.form');
Route::post('/assessments/import/preview', [AssessmentController::class, 'importPreview'])->name('assessments.import.preview');
Route::post('/assessments/import/confirm', [AssessmentController::class, 'importConfirm'])->name('assessments.import.confirm');

Route::prefix('assessments/categories')->name('assessments.categories.')->group(function () {
    Route::get('/', [AssessmentController::class, 'categoriesIndex'])->name('index');
    Route::post('/', [AssessmentController::class, 'categoryStore'])->name('store');
    Route::put('/{id}', [AssessmentController::class, 'categoryUpdate'])->name('update');
    Route::delete('/{id}', [AssessmentController::class, 'categoryDestroy'])->name('destroy');
});

Route::get('/assessments/history', [AssessmentController::class, 'allHistory'])->name('assessments.history.all');
Route::post('/assessments/attempts/{attemptId}/self-grade', [AssessmentController::class, 'selfGrade'])->name('assessments.attempts.self-grade');
Route::post('/roadmap/assessments/attach', [AssessmentController::class, 'attachToRoadmap'])->name('assessments.roadmap.attach');
Route::delete('/roadmap/assessments/detach', [AssessmentController::class, 'detachFromRoadmap'])->name('assessments.roadmap.detach');

// Assessment Resource
Route::resource('assessments', AssessmentController::class, [
    'names' => [
        'index' => 'assessments.index',
        'create' => 'assessments.create',
        'store' => 'assessments.store',
        'show' => 'assessments.show',
        'edit' => 'assessments.edit',
        'update' => 'assessments.update',
        'destroy' => 'assessments.destroy',
    ]
]);

// Assessment Management Panel (Admin)
Route::prefix('assessments-admin')->name('assessments.admin.')->middleware(['auth', 'admin'])->group(function () {
    Route::get('/', [AssessmentController::class, 'adminIndex'])->name('index');
});

// Làm đề thi
Route::get('/assessments/{id}/do', [AssessmentController::class, 'doExam'])->name('assessments.do');

// Gửi bài thi
Route::post('/assessments/{id}/submit', [AssessmentController::class, 'submit'])->name('assessments.submit');

// Kết quả & Lịch sử theo từng đề thi
Route::get('/assessments/{id}/result', [AssessmentController::class, 'result'])->name('assessments.result');
Route::get('/assessments/{id}/history', [AssessmentController::class, 'examHistory'])->name('assessments.history.exam');

// Route bổ sung cho summary
Route::get('/assessments/{id}/summary', [AssessmentController::class, 'summary'])
    ->name('assessments.summary');

// Export PDF & Word (.docx)
Route::get('/assessments/{id}/export', [AssessmentController::class, 'exportResult'])
    ->name('assessments.export');
Route::get('/assessments/{id}/export-pdf', [AssessmentController::class, 'exportExamPdf'])
    ->name('assessments.export.pdf');
Route::get('/assessments/{id}/export-docx', [AssessmentController::class, 'exportExamDocx'])
    ->name('assessments.export.docx');


// Vocabulary Excel Import / Export / Template (must be before resource route)
Route::get('/vocabulary/export', [VocabularyController::class, 'exportExcel'])->name('vocabulary.export');
Route::get('/vocabulary/template', [VocabularyController::class, 'downloadTemplate'])->name('vocabulary.template');
Route::post('/vocabulary/import', [VocabularyController::class, 'importExcel'])->name('vocabulary.import');

// Vocabulary Phase 1 Batch Review Sessions (100 words / 30 min — 3 rounds wrong-word filtering)
Route::prefix('vocabulary/sessions')->name('vocabulary.sessions.')->group(function () {
    Route::get('/', [VocabBatchSessionController::class, 'index'])->name('index');
    Route::get('/master-review', [VocabBatchSessionController::class, 'masterReview'])->name('master-review');
    Route::get('/export-srs', [VocabBatchSessionController::class, 'exportSrsExcel'])->name('export-srs');
    Route::get('/export-history', [VocabBatchSessionController::class, 'exportHistoryExcel'])->name('export-history');
    Route::get('/history-notebook', [VocabBatchSessionController::class, 'historyNotebook'])->name('history-notebook');
    Route::get('/export-history-pdf', [VocabBatchSessionController::class, 'exportHistoryPdf'])->name('export-history-pdf');
    Route::get('/import-template', [VocabBatchSessionController::class, 'downloadImportTemplate'])->name('import-template');
    Route::post('/import-history', [VocabBatchSessionController::class, 'importHistoryExcel'])->name('import-history');
    Route::get('/word/{wordId}/history', [VocabBatchSessionController::class, 'wordHistory'])->name('word-history');
    Route::post('/start', [VocabBatchSessionController::class, 'start'])->name('start');
    Route::get('/{id}/practice', [VocabBatchSessionController::class, 'practice'])->name('practice');
    Route::post('/{id}/item', [VocabBatchSessionController::class, 'saveItem'])->name('save-item');
    Route::post('/{id}/items-bulk', [VocabBatchSessionController::class, 'saveItemsBulk'])->name('save-items-bulk');
    Route::post('/{id}/complete', [VocabBatchSessionController::class, 'complete'])->name('complete');
    Route::get('/{id}/summary', [VocabBatchSessionController::class, 'summary'])->name('summary');
    Route::post('/items/{itemId}/toggle-flag', [VocabBatchSessionController::class, 'toggleFlag'])->name('toggle-flag');
    Route::delete('/{id}', [VocabBatchSessionController::class, 'destroy'])->name('destroy');
});

// Vocabulary 
Route::resource('vocabulary', VocabularyController::class, [
    'names' => [
        'index' => 'vocabulary.index',
        'create' => 'vocabulary.create',
        'store' => 'vocabulary.store',
        'show' => 'vocabulary.show',
        'edit' => 'vocabulary.edit',
        'update' => 'vocabulary.update',
        'destroy' => 'vocabulary.destroy',
    ]
]);

// Vocabulary Review & Recall Quiz Routes
Route::get('/vocabulary/{id}/review', [VocabularyController::class, 'review'])->name('vocabulary.review');
Route::post('/vocabulary/{id}/submit-review', [VocabularyController::class, 'submitReview'])->name('vocabulary.submit-review');
Route::get('/vocabulary/reviews/{id}', [VocabularyController::class, 'showReview'])->name('vocabulary.reviews.show');

// Vocabulary Lesson Content, Media Upload & Version History Routes
Route::post('/vocabulary/{id}/lesson-content', [VocabularyController::class, 'saveLessonContent'])->name('vocabulary.lesson-content.save');
Route::post('/vocabulary/{id}/lesson-media', [VocabularyController::class, 'uploadLessonMedia'])->name('vocabulary.lesson-media.upload');
Route::post('/vocabulary/{wordId}/lesson-versions/{versionId}/restore', [VocabularyController::class, 'restoreLessonVersion'])->name('vocabulary.lesson-versions.restore');
Route::post('/vocabulary/{wordId}/lesson-versions/reset-admin', [VocabularyController::class, 'resetLessonToAdminBase'])->name('vocabulary.lesson-versions.reset-admin');
Route::post('/vocabulary/{wordId}/properties/{propertyId}/primary', [VocabularyController::class, 'setPrimaryMeaning'])->name('vocabulary.properties.primary');
Route::post('/vocabulary/{id}/frequency', [VocabularyController::class, 'updateFrequency'])->name('vocabulary.frequency.update');
Route::post('/vocabulary/{id}/study-time/estimate', [VocabularyController::class, 'updateEstimatedStudyTime'])->name('vocabulary.study-time.estimate');
Route::post('/vocabulary/{id}/study-time/log', [VocabularyController::class, 'logStudySession'])->name('vocabulary.study-time.log');

// Vocabulary Multi-Accent Audio Library Routes
Route::post('/vocabulary/{id}/audios', [VocabularyController::class, 'storeAudio'])->name('vocabulary.audios.store');
Route::post('/vocabulary/{wordId}/audios/{audioId}/update', [VocabularyController::class, 'updateAudio'])->name('vocabulary.audios.update');
Route::post('/vocabulary/{wordId}/audios/{audioId}/default', [VocabularyController::class, 'setDefaultAudio'])->name('vocabulary.audios.default');
Route::delete('/vocabulary/{wordId}/audios/{audioId}', [VocabularyController::class, 'destroyAudio'])->name('vocabulary.audios.destroy');

// Vocabulary Management Panel (Admin)
Route::prefix('vocabulary-admin')->name('vocabulary.admin.')->middleware(['auth', 'admin'])->group(function () {
    Route::get('/', [VocabularyController::class, 'adminIndex'])->name('index');
    
    // Stages CRUD
    Route::post('/stages', [VocabularyController::class, 'storeStage'])->name('stages.store');
    Route::post('/stages/{id}/update', [VocabularyController::class, 'updateStage'])->name('stages.update');
    Route::delete('/stages/{id}', [VocabularyController::class, 'destroyStage'])->name('stages.destroy');
    
    // Words CRUD
    Route::post('/words', [VocabularyController::class, 'storeWord'])->name('words.store');
    Route::post('/words/{id}/update', [VocabularyController::class, 'updateWord'])->name('words.update');
    Route::delete('/words/{id}', [VocabularyController::class, 'destroyWord'])->name('words.destroy');
    
    // Properties CRUD
    Route::post('/properties', [VocabularyController::class, 'storeProperty'])->name('properties.store');
    Route::post('/properties/{id}/update', [VocabularyController::class, 'updateProperty'])->name('properties.update');
    Route::delete('/properties/{id}', [VocabularyController::class, 'destroyProperty'])->name('properties.destroy');
});

// Grammar Periodic Assessments (Tuần / Tháng — must be before resource route)
Route::prefix('grammar/periodic-assessments')->name('grammar.periodic.')->group(function () {
    Route::get('/', [GrammarPeriodicAssessmentController::class, 'index'])->name('index');
    Route::post('/start', [GrammarPeriodicAssessmentController::class, 'start'])->name('start');
    Route::post('/submit', [GrammarPeriodicAssessmentController::class, 'submit'])->name('submit');
    Route::get('/{id}', [GrammarPeriodicAssessmentController::class, 'show'])->name('show');
    Route::post('/{id}/note', [GrammarPeriodicAssessmentController::class, 'updateNote'])->name('note');
    Route::delete('/{id}', [GrammarPeriodicAssessmentController::class, 'destroy'])->name('destroy');
});

// Grammar
Route::resource('grammar', GrammarController::class, [
    'names' => [
        'index' => 'grammar.index',
        'create' => 'grammar.create',
        'store' => 'grammar.store',
        'show' => 'grammar.show',
        'edit' => 'grammar.edit',
        'update' => 'grammar.update',
        'destroy' => 'grammar.destroy',
    ]
]);

//
Route::get('/grammar/lesson/{id}', [GrammarLessonController::class, 'show'])->name('grammar.lesson.show');
Route::post('/grammar/lesson/{id}/save-html', [GrammarLessonController::class, 'saveHtmlContent'])->name('grammar.lesson.save-html');
Route::post('/grammar/lesson/{id}/versions/{versionId}/restore', [GrammarLessonController::class, 'restoreVersion'])->name('grammar.lesson.versions.restore');
Route::post('/grammar/lesson/{id}/versions/reset-admin', [GrammarLessonController::class, 'resetToAdminBase'])->name('grammar.lesson.versions.reset-admin');

// Chức năng ôn tập & xem chi tiết bài ôn (Module GrammarReviewController)
Route::get('/grammar/lessons/{id}/review', [GrammarReviewController::class, 'index'])->name('grammar.lessons.review');
Route::post('/grammar/lessons/{id}/review', [GrammarReviewController::class, 'submit'])->name('grammar.lessons.submit-review');
Route::get('/grammar/reviews/{id}', [GrammarReviewController::class, 'show'])->name('grammar.reviews.show');
Route::post('/grammar/reviews/{id}/evaluate', [GrammarEvaluationController::class, 'evaluate'])->name('grammar.reviews.evaluate');

// Phương pháp ôn tập tùy chỉnh cho từng bài ngữ pháp (Module GrammarCustomReviewMethodController)
Route::post('/grammar/lessons/{id}/custom-methods', [GrammarCustomReviewMethodController::class, 'store'])->name('grammar.lessons.custom-methods.store');
Route::put('/grammar/lessons/{id}/custom-methods/{methodId}', [GrammarCustomReviewMethodController::class, 'update'])->name('grammar.lessons.custom-methods.update');
Route::delete('/grammar/lessons/{id}/custom-methods/{methodId}', [GrammarCustomReviewMethodController::class, 'destroy'])->name('grammar.lessons.custom-methods.destroy');

// Chức năng theo dõi tiến trình học từng phần kiến thức (Quá trình học một kiến thức)
Route::post('/grammar/lesson/{id}/progress', [GrammarLessonController::class, 'saveProgress'])->name('grammar.lesson.progress.save');
Route::post('/grammar/lesson/{id}/progress/delete', [GrammarLessonController::class, 'deleteProgress'])->name('grammar.lesson.progress.delete');
Route::post('/grammar/lesson/{id}/progress/reset', [GrammarLessonController::class, 'resetProgress'])->name('grammar.lesson.progress.reset');

// Grammar Management Panel (Admin)
Route::prefix('grammar-admin')->name('grammar.admin.')->middleware(['auth', 'admin'])->group(function () {
    Route::get('/', [GrammarController::class, 'adminIndex'])->name('index');
    Route::resource('categories', GrammarCategoryController::class)->except(['index', 'create', 'show', 'edit']);
    Route::resource('topics', GrammarTopicController::class)->except(['index', 'create', 'show', 'edit']);
    Route::resource('lessons', GrammarLessonController::class)->except(['show']);
});


// Listening, Document & Reading Analyzer (Admin Only — đang xây dựng)
Route::middleware(['auth', 'admin'])->group(function () {
    // Listening — Full CRUD
    Route::resource('listening', ListeningController::class, [
        'names' => [
            'index'   => 'listening.index',
            'create'  => 'listening.create',
            'store'   => 'listening.store',
            'show'    => 'listening.show',
            'edit'    => 'listening.edit',
            'update'  => 'listening.update',
            'destroy' => 'listening.destroy',
        ]
    ]);

    // Listening — Audio Merger
    Route::get('/listening-merger', [ListeningMergerController::class, 'index'])->name('listening.merger.index');
    Route::post('/listening-merger/save', [ListeningMergerController::class, 'store'])->name('listening.merger.store');

    // Listening Management Panel (Admin)
    Route::prefix('listening-admin')->name('listening.admin.')->group(function () {
        Route::get('/', [ListeningController::class, 'adminIndex'])->name('index');
    });

    // Listening — Session & Assessment
    Route::post('/listening/{id}/session/start', [ListeningController::class, 'startSession'])
        ->name('listening.session.start');
    Route::post('/listening/{id}/assessment/submit', [ListeningController::class, 'submitAssessment'])
        ->name('listening.assessment.submit');
    Route::get('/listening/{id}/result', [ListeningController::class, 'result'])
        ->name('listening.result');

    // Listening — Legacy tree view
    Route::get('/listening/tree/{id}', [ListeningController::class, 'showDocumentTree'])
        ->name('listening.tree');

    // Document — Full CRUD
    Route::resource('document', DocumentController::class, [
        'names' => [
            'index'   => 'document.index',
            'create'  => 'document.create',
            'store'   => 'document.store',
            'show'    => 'document.show',
            'edit'    => 'document.edit',
            'update'  => 'document.update',
            'destroy' => 'document.destroy',
        ]
    ]);

    // Document Management Panel (Admin)
    Route::prefix('document-admin')->name('document.admin.')->group(function () {
        Route::get('/', [DocumentController::class, 'adminIndex'])->name('index');
    });

    // API: Lấy danh sách chương theo tài liệu (cho form select)
    Route::get('/api/document/{id}/parts', function (int $id) {
        $parts = \App\Models\Document\DocumentPart::where('document_id', $id)
            ->orderBy('order')->get(['id', 'name', 'order']);
        return response()->json($parts);
    })->name('api.document.parts');

    // Reading Analyzer
    Route::prefix('reading-analyzer')->name('reading.analyzer.')->group(function () {
        Route::get('/', [ReadingAnalyzerController::class, 'index'])->name('index');
        Route::post('/upload', [ReadingAnalyzerController::class, 'upload'])->name('upload');
        Route::post('/save-words', [ReadingAnalyzerController::class, 'saveWords'])->name('saveWords');
        Route::post('/export-docx', [ReadingAnalyzerController::class, 'exportDocx'])->name('exportDocx');
        Route::post('/export-csv', [ReadingAnalyzerController::class, 'exportCsv'])->name('exportCsv');

        // History
        Route::get('/history', [ReadingAnalyzerController::class, 'historyIndex'])->name('history');
        Route::delete('/history/{id}', [ReadingAnalyzerController::class, 'historyDestroy'])->name('history.destroy');

        // Filter Management
        Route::get('/filters', [ReadingAnalyzerController::class, 'filterIndex'])->name('filter.index');
        Route::post('/filters', [ReadingAnalyzerController::class, 'filterStore'])->name('filter.store');
        Route::post('/filters/{id}/update', [ReadingAnalyzerController::class, 'filterUpdate'])->name('filter.update');
        Route::delete('/filters/{id}', [ReadingAnalyzerController::class, 'filterDestroy'])->name('filter.destroy');
    });
});


// User Smart Profile & Analytics Dashboard
Route::get('/profile', [\App\Http\Controllers\ProfileController::class, 'index'])->name('profile.index');
Route::post('/profile/update', [\App\Http\Controllers\ProfileController::class, 'update'])->name('profile.update');
Route::post('/profile/roadmap/toggle', [\App\Http\Controllers\ProfileController::class, 'toggleRoadmapStep'])->name('profile.roadmap.toggle');
Route::get('/roadmap', [\App\Http\Controllers\ProfileController::class, 'showRoadmap'])->name('roadmap.index');
Route::post('/roadmap/phase1/update', [\App\Http\Controllers\ProfileController::class, 'updatePhase1Session'])->name('roadmap.phase1.update');
Route::post('/roadmap/phase1/start-date', [\App\Http\Controllers\ProfileController::class, 'updatePhase1StartDate'])->name('roadmap.phase1.start-date');
Route::get('/roadmap/actual/template', [\App\Http\Controllers\ProfileController::class, 'downloadActualRoadmapTemplate'])->name('roadmap.actual.template');
Route::get('/roadmap/actual/export', [\App\Http\Controllers\ProfileController::class, 'exportActualRoadmap'])->name('roadmap.actual.export');
Route::post('/roadmap/actual/import', [\App\Http\Controllers\ProfileController::class, 'importActualRoadmap'])->name('roadmap.actual.import');
Route::post('/roadmap/actual/clear', [\App\Http\Controllers\ProfileController::class, 'clearActualRoadmap'])->name('roadmap.actual.clear');

// Achievements Admin CRUD Panel
Route::prefix('achievements-admin')->name('achievements.admin.')->middleware(['auth', 'admin'])->group(function () {
    Route::get('/', [\App\Http\Controllers\Admin\AchievementAdminController::class, 'index'])->name('index');
    Route::post('/store', [\App\Http\Controllers\Admin\AchievementAdminController::class, 'store'])->name('store');
    Route::post('/{id}/update', [\App\Http\Controllers\Admin\AchievementAdminController::class, 'update'])->name('update');
    Route::delete('/{id}', [\App\Http\Controllers\Admin\AchievementAdminController::class, 'destroy'])->name('destroy');
});

// Project Timeline (Admin Only)
Route::prefix('admin/project-timeline')->name('admin.timeline.')->middleware(['auth', 'admin'])->group(function () {
    Route::get('/', [\App\Http\Controllers\Admin\ProjectTimelineController::class, 'index'])->name('index');
    Route::post('/store', [\App\Http\Controllers\Admin\ProjectTimelineController::class, 'store'])->name('store');
    Route::post('/{id}/update', [\App\Http\Controllers\Admin\ProjectTimelineController::class, 'update'])->name('update');
    Route::delete('/{id}', [\App\Http\Controllers\Admin\ProjectTimelineController::class, 'destroy'])->name('destroy');
});

// Phân hệ quản lý cây phân cấp động (Polymorphic Hierarchy Tree Module)
Route::middleware(['auth', 'admin'])->group(function () {
    Route::get('/admin/hierarchy', [\App\Http\Controllers\Hierarchy\HierarchyController::class, 'index'])->name('hierarchy.index');
    Route::post('/admin/hierarchy', [\App\Http\Controllers\Hierarchy\HierarchyController::class, 'store'])->name('hierarchy.store');
    Route::get('/admin/hierarchy/{id}/manage', [\App\Http\Controllers\Hierarchy\HierarchyController::class, 'manage'])->name('hierarchy.manage');
    Route::get('/admin/hierarchy/{id}/export-pdf', [\App\Http\Controllers\Hierarchy\HierarchyController::class, 'exportPdf'])->name('hierarchy.export-pdf');
    
    // APIs cho thao tác nút (Nodes)
    Route::post('/admin/hierarchy/nodes', [\App\Http\Controllers\Hierarchy\HierarchyController::class, 'storeNode'])->name('hierarchy.nodes.store');
    Route::put('/admin/hierarchy/nodes/{id}', [\App\Http\Controllers\Hierarchy\HierarchyController::class, 'updateNode'])->name('hierarchy.nodes.update');
    Route::delete('/admin/hierarchy/nodes/{id}', [\App\Http\Controllers\Hierarchy\HierarchyController::class, 'destroyNode'])->name('hierarchy.nodes.destroy');
    Route::post('/admin/hierarchy/{id}/save-structure', [\App\Http\Controllers\Hierarchy\HierarchyController::class, 'saveStructure'])->name('hierarchy.save-structure');

    // Quản lý Phiên Bản (Versioning)
    Route::post('/admin/hierarchy/{id}/version', [\App\Http\Controllers\Hierarchy\HierarchyController::class, 'saveVersion'])->name('hierarchy.version.store');
    Route::post('/admin/hierarchy/version/{version_id}/restore', [\App\Http\Controllers\Hierarchy\HierarchyController::class, 'restoreVersion'])->name('hierarchy.version.restore');
});

// User Authentication System (Login, Register, Logout)
Route::get('/login', [\App\Http\Controllers\AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [\App\Http\Controllers\AuthController::class, 'login']);
Route::get('/register', [\App\Http\Controllers\AuthController::class, 'showRegister'])->name('register');
Route::post('/register', [\App\Http\Controllers\AuthController::class, 'register']);
Route::any('/logout', [\App\Http\Controllers\AuthController::class, 'logout'])->name('logout');



