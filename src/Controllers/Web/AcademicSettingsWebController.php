<?php

namespace Illimi\Academics\Controllers\Web;

use Illimi\Academics\Models\AcademicClass;
use Illimi\Academics\Models\AcademicTerm;
use Illimi\Academics\Models\AcademicYear;
use Illimi\Academics\Models\GradeScale;
use Illimi\Academics\Models\Subject;
use Illimi\Gradebook\Models\AssessmentTemplate;
use Illuminate\Http\Request;
use Inertia\Inertia;

class AcademicSettingsWebController extends AcademicsWebController
{
    public function index(Request $request)
    {
        $activeTab = $request->query('tab', 'sessions');
        // Fetch Academic Years
        $academicYears = $this->queryFor(AcademicYear::class)
            ->withCount('terms')
            ->orderByDesc('start_date')
            ->get();

        // Fetch Academic Terms
        $terms = $this->queryFor(AcademicTerm::class)
            ->with('academicYear')
            ->orderByDesc('start_date')
            ->get();

        // Fetch Grade Scales
        $gradeScales = $this->queryFor(GradeScale::class)
            ->orderByDesc('is_default')
            ->orderBy('name')
            ->get();

        // Fetch Grading Templates (from Gradebook)
        $templates = AssessmentTemplate::query()
            ->when(organization(), fn ($query, $org) => $query->where('organization_id', $org->id))
            ->with(['subject', 'academicClass.section', 'academicYear', 'academicTerm', 'items'])
            ->latest()
            ->get();

        $statuses = ['active', 'inactive', 'closed'];

        $subjects = Subject::orderBy('name')->get();
        $classes = AcademicClass::with('section')->orderBy('name')->get();

        return Inertia::render('Academics/AcademicSettings', [
            'activeTab' => $activeTab,
            'academicYears' => $academicYears,
            'academicTerms' => $terms,
            'gradeScales' => $gradeScales,
            'gradingTemplates' => $templates,
            'statuses' => $statuses,
            'subjects' => $subjects,
            'classes' => $classes,
        ]);
    }
}
