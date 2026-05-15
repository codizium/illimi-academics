<?php

namespace Illimi\Academics\Controllers\Web;

use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Illimi\Academics\Models\AcademicClass;
use Illimi\Academics\Models\Exam;
use Illimi\Academics\Models\GradeAppeal;
use Illimi\Academics\Models\LessonPlan;
use Illimi\Academics\Models\Question;
use Illimi\Academics\Models\QuestionBank;
use Illimi\Academics\Models\Result;
use Illimi\Academics\Models\SchemeOfWork;
use Illimi\Academics\Models\Section;
use Illimi\Academics\Models\Subject;
use Illimi\Academics\Models\Syllabus;
use Illimi\Academics\Models\Transcript;

class AcademicsDashboardWebController extends AcademicsWebController
{
    public function index()
    {
        $entityCounts = [
            'sections' => $this->queryFor(Section::class)->count(),
            'classes' => $this->queryFor(AcademicClass::class)->count(),
            'subjects' => $this->queryFor(Subject::class)->count(),
            'syllabi' => $this->queryFor(Syllabus::class)->count(),
            'schemes_of_work' => $this->queryFor(SchemeOfWork::class)->count(),
            'lesson_plans' => $this->queryFor(LessonPlan::class)->count(),
            'exams' => $this->queryFor(Exam::class)->count(),
            'question_banks' => $this->queryFor(QuestionBank::class)->count(),
            'questions' => $this->queryFor(Question::class)->count(),
            'results' => $this->queryFor(Result::class)->count(),
            'transcripts' => $this->queryFor(Transcript::class)->count(),
            'appeals' => $this->queryFor(GradeAppeal::class)->count(),
        ];

        $resultsTrend = $this->queryFor(Result::class)
            ->selectRaw('DATE_FORMAT(created_at, "%Y-%m") as ym, COUNT(*) as aggregate')
            ->groupBy('ym')
            ->orderBy('ym')
            ->limit(12)
            ->get()
            ->map(fn ($row) => [
                'month' => $row->ym,
                'count' => (int) $row->aggregate,
            ])
            ->values();

        $appealStatus = $this->queryFor(GradeAppeal::class)
            ->select('status', DB::raw('COUNT(*) as aggregate'))
            ->groupBy('status')
            ->get()
            ->map(fn ($row) => [
                'status' => (string) ($row->status ?? 'unknown'),
                'count' => (int) $row->aggregate,
            ])
            ->values();

        $entityDistribution = collect([
            ['name' => 'Sections', 'count' => $entityCounts['sections']],
            ['name' => 'Classes', 'count' => $entityCounts['classes']],
            ['name' => 'Subjects', 'count' => $entityCounts['subjects']],
            ['name' => 'Syllabi', 'count' => $entityCounts['syllabi']],
            ['name' => 'Schemes', 'count' => $entityCounts['schemes_of_work']],
            ['name' => 'Lessons', 'count' => $entityCounts['lesson_plans']],
            ['name' => 'Exams', 'count' => $entityCounts['exams']],
            ['name' => 'Q-Banks', 'count' => $entityCounts['question_banks']],
            ['name' => 'Questions', 'count' => $entityCounts['questions']],
            ['name' => 'Results', 'count' => $entityCounts['results']],
            ['name' => 'Transcripts', 'count' => $entityCounts['transcripts']],
            ['name' => 'Appeals', 'count' => $entityCounts['appeals']],
        ]);

        return Inertia::render('Academics/Dashboard', [
            'entityCounts' => $entityCounts,
            'resultsTrend' => $resultsTrend,
            'appealStatus' => $appealStatus,
            'entityDistribution' => $entityDistribution,
        ]);
    }
}

