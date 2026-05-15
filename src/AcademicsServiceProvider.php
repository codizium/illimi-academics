<?php

namespace Illimi\Academics;

use Illimi\Academics\Console\AnalyseExamItemsCommand;
use Illimi\Academics\Console\BackfillSubjectClassAssignmentsCommand;
use Illimi\Academics\Console\PublishResultsCommand;
use Illimi\Academics\Events\GradeAppealSubmitted;
use Illimi\Academics\Events\ResultsPublished;
use Illimi\Academics\Listeners\NotifyStudentsOnResultPublish;
use Illimi\Academics\Listeners\NotifyTeacherOnAppeal;
use Illimi\Academics\Listeners\TriggerTranscriptGeneration;
use Illimi\Academics\Models\Exam;
use Illimi\Academics\Models\LessonPlan;
use Illimi\Academics\Models\Question;
use Illimi\Academics\Models\QuestionBank;
use Illimi\Academics\Models\Result;
use Illimi\Academics\Models\SchemeOfWork;
use Illimi\Academics\Models\Subject;
use Illimi\Academics\Models\Syllabus;
use Illimi\Academics\Policies\ExamPolicy;
use Illimi\Academics\Policies\LessonPlanPolicy;
use Illimi\Academics\Policies\QuestionBankPolicy;
use Illimi\Academics\Policies\QuestionPolicy;
use Illimi\Academics\Policies\ResultPolicy;
use Illimi\Academics\Policies\SchemeOfWorkPolicy;
use Illimi\Academics\Policies\SubjectPolicy;
use Illimi\Academics\Policies\SyllabusPolicy;
use Illimi\IllimiCore\Facades\IllimiCore;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AcademicsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/illimi-academics.php', 'illimi-academics');

        $this->app->singleton('illimi-academics', function () {
            return new IllimiAcademics;
        });
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');
        $this->loadRoutesFrom(__DIR__.'/../routes/api.php');
        $this->loadRoutesFrom(__DIR__.'/../routes/web.php');
        $this->loadTranslationsFrom(__DIR__.'/../resources/lang', 'illimi-academics');
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'illimi-academics');

        $this->publishes([
            __DIR__.'/../config/illimi-academics.php' => config_path('illimi-academics.php'),
        ], 'illimi-academics-config');

        Gate::policy(Result::class, ResultPolicy::class);
        Gate::policy(Exam::class, ExamPolicy::class);
        Gate::policy(QuestionBank::class, QuestionBankPolicy::class);
        Gate::policy(Question::class, QuestionPolicy::class);
        Gate::policy(Syllabus::class, SyllabusPolicy::class);
        Gate::policy(SchemeOfWork::class, SchemeOfWorkPolicy::class);
        Gate::policy(LessonPlan::class, LessonPlanPolicy::class);
        Gate::policy(Subject::class, SubjectPolicy::class);

        Event::listen(ResultsPublished::class, NotifyStudentsOnResultPublish::class);
        Event::listen(ResultsPublished::class, TriggerTranscriptGeneration::class);
        Event::listen(GradeAppealSubmitted::class, NotifyTeacherOnAppeal::class);

        if ($this->app->runningInConsole()) {
            $this->commands([
                PublishResultsCommand::class,
                AnalyseExamItemsCommand::class,
                BackfillSubjectClassAssignmentsCommand::class,
            ]);
        }

        $this->registerMenu();
    }

    protected function registerMenu()
    {
        if (class_exists(IllimiCore::class)) {
            $nav = IllimiCore::navigation();

            // Classes & Academics
            $nav->register('classes', [
                'label' => 'Classes',
                'icon' => 'ri-list-view',
                'category' => 'academics',
                'priority' => 20,
                'roles' => ['admin', 'super-admin'],
                'feature' => 'class_management',
                'children' => [
                    ['label' => 'Dashboard', 'route' => 'academics.dashboard'],
                    ['label' => 'Sections', 'route' => 'academics.sections.index'],
                    ['label' => 'Classes', 'route' => 'academics.classes.index'],
                    ['label' => 'Classrooms', 'route' => 'academics.classrooms.index'],
                    ['label' => 'Subjects', 'route' => 'academics.subjects.index'],
                    ['label' => 'Syllabi', 'route' => 'academics.syllabi.index'],
                    ['label' => 'Schemes of Work', 'route' => 'academics.scheme_of_work.index'],
                    ['label' => 'Lesson Plans', 'route' => 'academics.lesson_plans.index'],
                    // ['label' => 'Academic Years', 'route' => 'academics.academic_years.index'],
                    // ['label' => 'Academic Terms', 'route' => 'academics.terms.index'],
                ],
            ]);

            // Examinations
            $nav->register('exams', [
                'label' => 'Result',
                'icon' => 'ri-file-edit-line',
                'category' => 'exams',
                'priority' => 30,
                'roles' => ['admin', 'super-admin'],
                'feature' => 'exam_management',
                'children' => [
                    // ['label' => 'Exams', 'route' => 'academics.exams.index'],
                    // ['label' => 'Gradebook', 'route' => 'academics.gradebook.index'],
                    // ['label' => 'Exam Results', 'route' => 'academics.results.index'],
                    ['label' => 'Publish Results', 'route' => 'academics.results.publish'],
                    ['label' => 'Transcripts', 'route' => 'academics.transcripts.index'],
                    ['label' => 'Check Results', 'route' => 'academics.results.check'],
                    ['label' => 'Appeals', 'route' => 'academics.appeals.index'],
                    // ['label' => 'Question Banks', 'route' => 'academics.question_banks.index'],
                ],
            ]);

            // Student Utilities
            $nav->register('student-utilities', [
                'label' => 'Student Utilities',
                'icon' => 'ri-tools-line',
                'category' => 'students',
                'priority' => 40,
                'roles' => ['admin', 'super-admin'],
                'children' => [
                    ['label' => 'Promotion', 'route' => 'academics.promotion.index'],
                    ['label' => 'Barcodes & ID Cards', 'route' => 'academics.barcodes.index'],
                    ['label' => 'Certificates', 'route' => 'academics.certificates.index'],
                ],
            ]);

            // Academic Settings
            $nav->register('academic-settings', [
                'label' => 'Settings',
                'icon' => 'ri-settings-3-line',
                'category' => 'academics',
                'priority' => 90,
                'roles' => ['admin', 'super-admin'],
                'children' => [
                    ['label' => 'Academic Settings', 'route' => 'academics.settings'],
                    ['label' => 'Grade Scales', 'route' => 'academics.grade_scales.index'],
                ],
            ]);

            // Teacher Specific Academics
            $nav->register('teacher-academics', [
                'label' => 'Academics',
                'icon' => 'ri-mortarboard-line',
                'category' => 'academics',
                'priority' => 21,
                'roles' => ['teacher'],
                'children' => [
                    ['label' => 'Subjects', 'route' => 'academics.subjects.index'],
                    ['label' => 'Syllabi', 'route' => 'academics.syllabi.index'],
                    ['label' => 'Schemes of Work', 'route' => 'academics.scheme_of_work.index'],
                    ['label' => 'Lesson Plans', 'route' => 'academics.lesson_plans.index'],
                    ['label' => 'Gradebook', 'route' => 'gradebook.index'],
                    // ['label' => 'Exams', 'route' => 'academics.exams.index'],
                ],
            ]);

            // Student Specific Academics
            $nav->register('student-academics', [
                'label' => 'My Academics',
                'icon' => 'ri-mortarboard-line',
                'category' => 'academics',
                'priority' => 22,
                'roles' => ['student'],
                'children' => [
                    ['label' => 'My Results', 'route' => 'academics.results.index'],
                    ['label' => 'My Exams', 'route' => 'academics.exams.index'],
                    // ['label' => 'Result Checker', 'route' => 'academics.results.check'],
                    ['label' => 'My Result Tokens', 'route' => 'academics.results.tokens'],
                ],
            ]);
        }
    }
}
