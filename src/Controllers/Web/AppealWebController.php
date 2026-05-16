<?php

namespace Illimi\Academics\Controllers\Web;

use Inertia\Inertia;

class AppealWebController extends AcademicsWebController
{
    public function index()
    {
        $statuses = ['submitted', 'under_review', 'resolved', 'rejected'];

        // Detach web UI from backend queries: the frontend loads data via API.
        return Inertia::render('Academics/Appeals', [
            'appeals' => [],
            'results' => [],
            'students' => [],
            'statuses' => $statuses,
        ]);
    }

    public function create()
    {
        // Detach web UI from backend queries: the frontend loads data via API.
        return Inertia::render('Academics/AppealAdd', [
            'results' => [],
            'students' => [],
        ]);
    }
}
