<?php

namespace Illimi\Academics\Controllers\Web;

use Illimi\Academics\Enums\QuestionTypeEnum;
use Illimi\Academics\Models\Question;
use Illimi\Academics\Models\QuestionBank;
use Illimi\Academics\Models\Subject;

class QuestionWebController extends AcademicsWebController
{
    public function index()
    {
        // The old Blade screen was retired; this feature now lives elsewhere in the portal.
        return redirect()->to(\Illuminate\Support\Facades\Route::has('cbt.admin.question-banks.index') ? route('cbt.admin.question-banks.index') : route('academics.dashboard'));
    }

    public function create()
    {
        // The old Blade screen was retired; this feature now lives elsewhere in the portal.
        return redirect()->to(\Illuminate\Support\Facades\Route::has('cbt.admin.question-banks.index') ? route('cbt.admin.question-banks.index') : route('academics.dashboard'));
    }
}
