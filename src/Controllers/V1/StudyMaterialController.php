<?php

namespace Illimi\Academics\Controllers\V1;

use Codizium\Core\Controllers\BaseController;
use Codizium\Core\Helpers\CoreJsonResponse;
use Codizium\Core\Traits\SecureResponse;
use Illimi\Academics\Resources\SchemeOfWorkResource;
use Illimi\Academics\Services\StudyMaterialService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class StudyMaterialController extends BaseController
{
    use SecureResponse;

    public function __construct(
        protected StudyMaterialService $service,
        protected CoreJsonResponse $response
    ) {}

    public function index(Request $request)
    {
        $user = auth()->user();

        $data = $request->validate([
            'class_id' => ['nullable', 'string'],
            'student_id' => ['nullable', 'string'],
            'academic_year_id' => ['nullable', 'string'],
            'academic_term_id' => ['nullable', 'string'],
            'subject_id' => ['nullable', 'string'],
            'syllabus_id' => ['nullable', 'string'],
            'teacher_id' => ['nullable', 'string'],
            'include_all' => ['nullable', Rule::in(['0', '1', 0, 1, true, false])],
        ]);

        $classId = $this->service->resolveClassIdForActor($user, $data);

        $schemes = $this->service->forStudentClass($classId, $user, $data);

        return $this->respondWithSecurity([
            'class_id' => $classId,
            'schemes' => SchemeOfWorkResource::collection($schemes),
        ], 'Study materials retrieved successfully.');
    }
}
