<?php

use Illimi\Academics\Controllers\V1\AcademicTermController;
use Illimi\Academics\Controllers\V1\AcademicYearController;
use Illimi\Academics\Controllers\V1\ClassController;
use Illimi\Academics\Controllers\V1\ClassroomController;
use Illimi\Academics\Controllers\V1\CurriculumAiController;
use Illimi\Academics\Controllers\V1\ExamAttemptController;
use Illimi\Academics\Controllers\V1\ExamController;
use Illimi\Academics\Controllers\V1\GradeAppealController;
use Illimi\Academics\Controllers\V1\GradebookController;
use Illimi\Academics\Controllers\V1\GradeScaleController;
use Illimi\Academics\Controllers\V1\LessonPlanController;
use Illimi\Academics\Controllers\V1\PromotionController;
use Illimi\Academics\Controllers\V1\QuestionBankController;
use Illimi\Academics\Controllers\V1\QuestionController;
use Illimi\Academics\Controllers\V1\ResultController;
use Illimi\Academics\Controllers\V1\SchemeOfWorkController;
use Illimi\Academics\Controllers\V1\SectionController;
use Illimi\Academics\Controllers\V1\StudyMaterialController;
use Illimi\Academics\Controllers\V1\SubjectController;
use Illimi\Academics\Controllers\V1\SyllabusController;
use Illimi\Academics\Controllers\V1\TranscriptController;
use Illuminate\Support\Facades\Route;

Route::prefix('api/v1/academics')->middleware(['api', 'auth:sanctum', 'organization'])->group(function () {
    Route::prefix('ai')->middleware('core.role:admin|super-admin|principal|teacher')->group(function () {
        Route::post('syllabi/generate', [CurriculumAiController::class, 'generateSyllabus'])->name('v1.academics.ai.syllabi.generate');
        Route::post('schemes-of-work/generate', [CurriculumAiController::class, 'generateSchemeOfWork'])->name('v1.academics.ai.schemes_of_work.generate');
        Route::post('lesson-plans/generate', [CurriculumAiController::class, 'generateLessonPlan'])->name('v1.academics.ai.lesson_plans.generate');
    });

    Route::middleware('core.role:admin|super-admin|principal|teacher')->group(function () {
        Route::apiResource('classes', ClassController::class)->names('v1.academics.classes');
        Route::apiResource('sections', SectionController::class)->names('v1.academics.sections');
        Route::apiResource('classrooms', ClassroomController::class)->names('v1.academics.classrooms');
        Route::apiResource('syllabi', SyllabusController::class)->names('v1.academics.syllabi');
        Route::apiResource('subjects', SubjectController::class)->names('v1.academics.subjects');
        Route::apiResource('gradebook', GradebookController::class)->names('v1.academics.gradebook');
        Route::apiResource('question-banks', QuestionBankController::class)->names('v1.academics.question_banks');
        Route::apiResource('questions', QuestionController::class)->names('v1.academics.questions');
        Route::apiResource('schemes-of-work', SchemeOfWorkController::class)->names('v1.academics.schemes_of_work');
        Route::apiResource('lesson-plans', LessonPlanController::class)->names('v1.academics.lesson_plans');
    });

    Route::middleware('core.role:admin|super-admin|principal')->group(function () {
        Route::apiResource('academic-years', AcademicYearController::class)->names('v1.academics.academic_years');
        Route::post('academic/years/change', [AcademicYearController::class, 'changeAcademicYear'])->name('v1.academics.academic_years.change');
        Route::apiResource('terms', AcademicTermController::class)->names('v1.academics.terms');
        Route::post('academic/terms/change', [AcademicTermController::class, 'changeAcademicTerm'])->name('v1.academics.terms.change');
        Route::apiResource('grade-scales', GradeScaleController::class)->names('v1.academics.grade_scales');

        Route::get('results/publication-preview', [ResultController::class, 'publicationPreview'])->name('v1.academics.results.publication_preview');
        Route::post('results/publish', [ResultController::class, 'publish'])->name('v1.academics.results.publish');
        Route::post('results/unpublish', [ResultController::class, 'unpublish'])->name('v1.academics.results.unpublish');

        Route::post('transcripts/{studentId}/generate', [TranscriptController::class, 'generate'])->name('v1.academics.transcripts.generate');
        Route::post('promotion/bulk', [PromotionController::class, 'bulk'])->name('v1.academics.promotion.bulk');
        Route::get('exams/{id}/item-analysis', [ExamController::class, 'itemAnalysis'])->name('v1.academics.exams.item_analysis');
        Route::get('exams/{id}/results', [ExamController::class, 'results'])->name('v1.academics.exams.results');
    });

    // Student/Teacher/Admin readable endpoints (controller still enforces student scoping).
    Route::middleware('core.role:admin|super-admin|principal|teacher|student|parent')->group(function () {
        Route::apiResource('results', ResultController::class)->only(['index', 'show'])->names('v1.academics.results');
        Route::get('results/slip', [ResultController::class, 'slip'])->name('v1.academics.results.slip');
        Route::get('reports/{reportId}/slip', [ResultController::class, 'reportSlip'])->name('v1.academics.reports.slip');

        Route::apiResource('transcripts', TranscriptController::class)
            ->only(['show'])
            ->parameters(['transcripts' => 'studentId'])
            ->names('v1.academics.transcripts');
    });

    Route::middleware('core.role:admin|super-admin|principal|teacher|student')->group(function () {
        Route::apiResource('exams', ExamController::class)->names('v1.academics.exams');
        Route::post('exams/{id}/start', [ExamController::class, 'start'])->name('v1.academics.exams.start');
        Route::post('exams/{id}/submit', [ExamController::class, 'submit'])->name('v1.academics.exams.submit');
    });

    Route::apiResource('exam-attempts', ExamAttemptController::class)
        ->only(['index'])
        ->middleware('core.role:admin|super-admin|principal|teacher|student')
        ->names('v1.academics.exam_attempts');

    Route::apiResource('appeals', GradeAppealController::class)
        ->only(['index', 'store', 'show', 'destroy'])
        ->middleware('core.role:admin|super-admin|principal|teacher|student|parent')
        ->names('v1.academics.appeals');
    Route::put('appeals/{id}/resolve', [GradeAppealController::class, 'resolve'])
        ->middleware('core.role:admin|super-admin|principal|teacher')
        ->name('v1.academics.appeals.resolve');

    Route::get('study-materials', [StudyMaterialController::class, 'index'])->name('v1.academics.study_materials.index');
});
