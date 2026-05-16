<?php

namespace Illimi\Academics\Controllers\Web;

use Illimi\Academics\Enums\GradeComponentEnum;
use Illimi\Academics\Models\AcademicClass;
use Illimi\Academics\Models\AcademicTerm;
use Illimi\Academics\Models\AcademicYear;
use Illimi\Academics\Models\GradebookEntry;
use Illimi\Academics\Models\Subject;
use Illimi\Students\Models\Student;
use Inertia\Inertia;

class GradebookWebController extends AcademicsWebController
{
    public function index()
    {
        // Avoid loading the entire gradebook and full student table on initial page load.
        // The UI fetches students + entries dynamically via API once a class/subject/session/term is selected.
        $entries = collect();
        $students = collect();
        $subjects = $this->queryFor(Subject::class)->orderBy('name')->get(['id', 'name']);
        $classes = $this->queryFor(AcademicClass::class)->orderBy('name')->get(['id', 'name']);
        $components = GradeComponentEnum::cases();
        $weightings = config('illimi-academics.default_weightings', []);

        $academicYears = $this->queryFor(AcademicYear::class)
            ->orderByDesc('start_date')
            ->get(['id', 'name', 'status']);
        $academicTerms = $this->queryFor(AcademicTerm::class)
            ->orderByDesc('start_date')
            ->get(['id', 'name', 'status', 'academic_year_id']);
        $period = $this->selectedAcademicPeriod();
        $activeYear = $academicYears->firstWhere('id', $period['selectedAcademicYearId']) ?? $academicYears->firstWhere('status', 'active') ?? $academicYears->first();
        $activeTerm = $academicTerms->firstWhere('id', $period['selectedAcademicTermId']) ?? ($activeYear
            ? ($academicTerms->where('academic_year_id', $activeYear->id)->firstWhere('status', 'active')
                ?? $academicTerms->where('academic_year_id', $activeYear->id)->first())
            : null);

        return Inertia::render('Academics/Gradebook/Index', compact(
            'entries',
            'students',
            'subjects',
            'classes',
            'components',
            'weightings',
            'academicYears',
            'academicTerms',
            'activeYear',
            'activeTerm'
        ));
    }

    public function create()
    {
        $students = collect();
        $subjects = $this->queryFor(Subject::class)->orderBy('name')->get(['id', 'name']);
        $classes = $this->queryFor(AcademicClass::class)->orderBy('name')->get(['id', 'name']);
        $components = GradeComponentEnum::cases();
        $weightings = config('illimi-academics.default_weightings', []);

        $academicYears = $this->queryFor(AcademicYear::class)
            ->orderByDesc('start_date')
            ->get(['id', 'name', 'status']);
        $academicTerms = $this->queryFor(AcademicTerm::class)
            ->orderByDesc('start_date')
            ->get(['id', 'name', 'status', 'academic_year_id']);
        $period = $this->selectedAcademicPeriod();
        $activeYear = $academicYears->firstWhere('id', $period['selectedAcademicYearId']) ?? $academicYears->firstWhere('status', 'active') ?? $academicYears->first();
        $activeTerm = $academicTerms->firstWhere('id', $period['selectedAcademicTermId']) ?? ($activeYear
            ? ($academicTerms->where('academic_year_id', $activeYear->id)->firstWhere('status', 'active')
                ?? $academicTerms->where('academic_year_id', $activeYear->id)->first())
            : null);

        return Inertia::render('Academics/Gradebook/Add', compact(
            'students',
            'subjects',
            'classes',
            'components',
            'weightings',
            'academicYears',
            'academicTerms',
            'activeYear',
            'activeTerm'
        ));
    }
}
