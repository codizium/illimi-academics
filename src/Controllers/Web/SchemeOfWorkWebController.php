<?php

namespace Illimi\Academics\Controllers\Web;

use Illimi\Academics\Models\AcademicClass;
use Illimi\Academics\Models\AcademicTerm;
use Illimi\Academics\Models\AcademicYear;
use Illimi\Academics\Models\SchemeOfWork;
use Illimi\Academics\Models\Syllabus;
use Illimi\Staff\Models\Staff;
use Inertia\Inertia;

class SchemeOfWorkWebController extends AcademicsWebController
{
    public function index()
    {
        // Detach web UI from backend queries: the frontend loads data via API.
        return Inertia::render('Academics/SchemeOfWork', [
            'schemes' => [
                'data' => [],
                'current_page' => 1,
                'last_page' => 1,
                'per_page' => 20,
                'total' => 0,
                'next_page_url' => null,
            ],
            'syllabi' => [],
            'academicYears' => [],
            'academicTerms' => [],
            'classes' => [],
            'staff' => [],
        ]);
    }
}
