<?php

namespace Illimi\Academics\Controllers\Web;

use Illimi\Academics\Models\Subject;
use Illimi\Academics\Models\Syllabus;
use Inertia\Inertia;

class SyllabusWebController extends AcademicsWebController
{
    public function index()
    {
        // Detach web UI from backend queries: the frontend loads data via API.
        return Inertia::render('Academics/Syllabi', [
            'syllabi' => [
                'data' => [],
                'current_page' => 1,
                'last_page' => 1,
                'per_page' => 20,
                'total' => 0,
                'next_page_url' => null,
            ],
            'subjects' => [],
        ]);
    }
}
