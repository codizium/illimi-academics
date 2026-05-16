<?php

namespace Illimi\Academics\Controllers\Web;

use Illimi\Academics\Models\LessonPlan;
use Illimi\Academics\Models\SchemeOfWork;
use Illimi\Academics\Models\Syllabus;
use Illimi\Staff\Models\Staff;
use Inertia\Inertia;

class LessonPlanWebController extends AcademicsWebController
{
    public function index()
    {
        // Detach web UI from backend queries: the frontend loads data via API.
        return Inertia::render('Academics/LessonPlan', [
            'plans' => [
                'data' => [],
                'current_page' => 1,
                'last_page' => 1,
                'per_page' => 20,
                'total' => 0,
                'next_page_url' => null,
            ],
            'schemes' => [],
            'syllabi' => [],
            'staff' => [],
        ]);
    }
}
