<?php

namespace Illimi\Academics\Controllers\Web;

use Inertia\Inertia;

class ClassroomWebController extends AcademicsWebController
{
    public function index()
    {
        // Detach web UI from backend queries: the frontend loads data via API.
        return Inertia::render('Academics/Classrooms', [
            'classrooms' => [],
        ]);
    }
}
