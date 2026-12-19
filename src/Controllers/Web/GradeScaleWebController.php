<?php

namespace Illimi\Academics\Controllers\Web;

use Illimi\Academics\Models\GradeScale;

class GradeScaleWebController extends AcademicsWebController
{
    public function index()
    {
        // The old Blade screen was retired; this feature now lives elsewhere in the portal.
        return redirect()->to(route('academics.settings', ['tab' => 'scales']));
    }
}
