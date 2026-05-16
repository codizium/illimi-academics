<?php

namespace Illimi\Academics\Controllers\Web;

use Illimi\Academics\Models\AcademicClass;
use Illimi\Academics\Models\Classroom;
use Illimi\Academics\Models\Section;
use Illimi\Staff\Models\Staff;
use Illuminate\Http\Request;
use Inertia\Inertia;

class ClassWebController extends AcademicsWebController
{
    public function index(Request $request)
    {
        // Detach web UI from backend queries: the frontend loads data via API.
        return Inertia::render('Academics/Classes', [
            'classes' => [],
            'teachers' => [],
            'sections' => [],
            'classrooms' => [],
        ]);
    }
}
