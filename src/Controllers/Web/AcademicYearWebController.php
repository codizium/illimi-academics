<?php

namespace Illimi\Academics\Controllers\Web;

use Illuminate\Http\Request;
use Inertia\Inertia;

class AcademicYearWebController extends AcademicsWebController
{
    public function index(Request $request)
    {
        $statuses = ['active', 'inactive', 'closed'];

        // Detach web UI from backend queries: the frontend loads data via API.
        return Inertia::render('Academics/AcademicYears', [
            'academicYears' => [],
            'statuses' => $statuses,
        ]);
    }

    public function store(Request $request)
    {
        abort(410, 'This endpoint is deprecated. Use the Academics API endpoints instead.');
    }
}
