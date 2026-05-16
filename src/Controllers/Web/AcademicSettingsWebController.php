<?php

namespace Illimi\Academics\Controllers\Web;

use Illuminate\Http\Request;
use Inertia\Inertia;

class AcademicSettingsWebController extends AcademicsWebController
{
    public function index(Request $request)
    {
        $activeTab = $request->query('tab', 'sessions');

        $statuses = ['active', 'inactive', 'closed'];

        return Inertia::render('Academics/AcademicSettings', [
            'activeTab' => $activeTab,
            // Detach web UI from backend queries: the frontend loads data via API.
            'academicYears' => [],
            'academicTerms' => [],
            'gradeScales' => [],
            'gradingTemplates' => [],
            'statuses' => $statuses,
            'subjects' => [],
            'classes' => [],
        ]);
    }
}
