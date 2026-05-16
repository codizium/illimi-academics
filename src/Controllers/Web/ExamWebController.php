<?php

namespace Illimi\Academics\Controllers\Web;

use Illimi\Academics\Models\AcademicClass;
use Illimi\Academics\Models\Exam;
use Illimi\Academics\Models\ExamAttempt;
use Illimi\Academics\Models\Subject;
use Inertia\Inertia;

class ExamWebController extends AcademicsWebController
{
    public function index()
    {
        // Detach web UI from backend queries: the frontend loads data via API.
        return Inertia::render('Academics/Exams', [
            'exams' => [
                'data' => [],
                'current_page' => 1,
                'last_page' => 1,
                'per_page' => 15,
                'total' => 0,
                'next_page_url' => null,
            ],
            'subjects' => [],
            'classes' => [],
        ]);
    }

    public function create()
    {
        return Inertia::render('Academics/ExamAdd', [
            'subjects' => [],
            'classes' => [],
        ]);
    }

    public function attempts()
    {
        return Inertia::render('Academics/ExamAttempts', [
            'attempts' => [],
        ]);
    }

    public function itemAnalysis()
    {
        return Inertia::render('Academics/ItemAnalysis', [
            'exams' => [],
        ]);
    }
}
