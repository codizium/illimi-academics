<?php

use Illimi\Academics\Controllers\Web\AcademicSettingsWebController;
use Illimi\Academics\Controllers\Web\AcademicsDashboardWebController;
use Illimi\Academics\Controllers\Web\AcademicTermWebController;
use Illimi\Academics\Controllers\Web\AcademicYearWebController;
use Illimi\Academics\Controllers\Web\AppealWebController;
use Illimi\Academics\Controllers\Web\BarcodeWebController;
use Illimi\Academics\Controllers\Web\CertificateWebController;
use Illimi\Academics\Controllers\Web\ClassroomWebController;
use Illimi\Academics\Controllers\Web\ClassWebController;
use Illimi\Academics\Controllers\Web\ExamWebController;
use Illimi\Academics\Controllers\Web\GradebookWebController;
use Illimi\Academics\Controllers\Web\GradeScaleWebController;
use Illimi\Academics\Controllers\Web\LessonPlanWebController;
use Illimi\Academics\Controllers\Web\PromotionWebController;
use Illimi\Academics\Controllers\Web\QuestionBankWebController;
use Illimi\Academics\Controllers\Web\QuestionWebController;
use Illimi\Academics\Controllers\Web\ResultWebController;
use Illimi\Academics\Controllers\Web\SchemeOfWorkWebController;
use Illimi\Academics\Controllers\Web\SectionWebController;
use Illimi\Academics\Controllers\Web\SubjectWebController;
use Illimi\Academics\Controllers\Web\SyllabusWebController;
use Illimi\Academics\Controllers\Web\TranscriptWebController;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'organization'])
    ->prefix('academics')
    ->name('academics.')
    ->group(function () {
        Route::get('/result-check', [ResultWebController::class, 'check'])->name('results.check');
        Route::get('/result-check/view', [ResultWebController::class, 'showCheck'])->name('results.check.view');
    });

Route::middleware(['web', 'organization'])
    ->prefix('academics')
    ->group(function () {
        Route::get('/result-check', [ResultWebController::class, 'check'])->name('results.check');
        Route::get('/result-check/view', [ResultWebController::class, 'showCheck'])->name('results.show-check');
    });

Route::middleware(['web', 'auth', 'organization'])
    ->prefix('academics')
    ->name('academics.')
    ->group(function () {
        Route::get('/dashboard', [AcademicsDashboardWebController::class, 'index'])
            ->middleware('core.role:admin|super-admin|principal')
            ->name('dashboard');
        Route::middleware('core.role:admin|super-admin|principal')->group(function () {
            Route::get('/settings', [AcademicSettingsWebController::class, 'index'])->name('settings');
            Route::resource('classes', ClassWebController::class)->only(['index']);
            Route::resource('classrooms', ClassroomWebController::class)->only(['index']);
            Route::resource('sections', SectionWebController::class)->only(['index']);
            Route::resource('academic-years', AcademicYearWebController::class)
                ->only(['index', 'store'])
                ->names('academic_years');
            Route::resource('terms', AcademicTermWebController::class)->only(['index', 'create', 'edit', 'store']);
            Route::resource('grade-scales', GradeScaleWebController::class)
                ->only(['index'])
                ->names('grade_scales');

            Route::get('/results/publish', [ResultWebController::class, 'publish'])->name('results.publish');
            Route::get('/results/publish/manage', [ResultWebController::class, 'manage'])->name('results.publish.manage');
            Route::resource('transcripts', TranscriptWebController::class)->only(['index']);

            Route::get('/barcodes', [BarcodeWebController::class, 'index'])->name('barcodes.index');
            Route::get('/certificates', [CertificateWebController::class, 'index'])->name('certificates.index');
            Route::get('/promotion', [PromotionWebController::class, 'index'])->name('promotion.index');
        });

        // Teacher + Admin routes
        Route::middleware('core.role:admin|super-admin|principal|teacher')->group(function () {
            Route::resource('subjects', SubjectWebController::class)->only(['index']);
            Route::resource('syllabi', SyllabusWebController::class)->only(['index']);
            Route::resource('schemes-of-work', SchemeOfWorkWebController::class)
                ->only(['index'])
                ->names('scheme_of_work');
            Route::resource('lesson-plans', LessonPlanWebController::class)
                ->only(['index'])
                ->names('lesson_plans');
            Route::resource('gradebook', GradebookWebController::class)->only(['index', 'create']);
            Route::resource('question-banks', QuestionBankWebController::class)
                ->only(['index', 'create'])
                ->names('question_banks');
            Route::resource('questions', QuestionWebController::class)->only(['index', 'create']);
            Route::get('/exams/attempts', [ExamWebController::class, 'attempts'])->name('exams.attempts');
            Route::get('/exams/item-analysis', [ExamWebController::class, 'itemAnalysis'])->name('exams.item_analysis');
        });

        // Student routes
        Route::middleware('core.role:student')->group(function () {
            Route::resource('results', ResultWebController::class)->only(['index']);
            Route::resource('exams', ExamWebController::class)->only(['index']);
            Route::get('result-tokens', [ResultWebController::class, 'tokens'])->name('results.tokens');
        });

        // Appeals: allow authenticated users (student/teacher/admin) unless further restricted by policy
        Route::resource('appeals', AppealWebController::class)->only(['index', 'create']);
    });
