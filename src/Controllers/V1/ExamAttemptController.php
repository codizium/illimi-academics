<?php

namespace Illimi\Academics\Controllers\V1;

use Codizium\Core\Controllers\BaseController;
use Codizium\Core\Helpers\CoreJsonResponse;
use Codizium\Core\Traits\SecureResponse;
use Illimi\Academics\Resources\ExamAttemptResource;
use Illimi\Academics\Services\ExamService;
use Illuminate\Http\Request;
use Illimi\Students\Models\Student;

class ExamAttemptController extends BaseController
{
    use SecureResponse;

    public function __construct(
        protected ExamService $service,
        protected CoreJsonResponse $response
    ) {}

    /**
     * @OA\Get(
     *     path="/api/v1/academics/exam-attempts",
     *     summary="List exam attempts",
     *     tags={"Academics"},
     *
     *     @OA\Response(response=200, description="Exam attempts retrieved")
     * )
     */
    public function index(Request $request)
    {
        $perPage = (int) $request->query('per_page', 15);
        $user = auth()->user();
        $studentIdFromUser = $this->resolveStudentIdForUser();

        $filters = array_filter([
            'exam_id' => $request->query('exam_id'),
            'student_id' => $user?->hasRole('student')
                ? $studentIdFromUser
                : $request->query('student_id'),
            'status' => $request->query('status'),
        ], fn ($value) => $value !== null && $value !== '');

        if ($user?->hasRole('student') && ! $studentIdFromUser) {
            return $this->respondErrorWithSecurity('Student profile not found', 403);
        }

        $attempts = $this->service->listAttempts($filters, $perPage);

        return $this->respondWithSecurity(ExamAttemptResource::collection($attempts), 'Exam attempts retrieved successfully');
    }

    protected function resolveStudentIdForUser(): ?string
    {
        $user = auth()->user();
        if (! $user) {
            return null;
        }

        return Student::query()
            ->where('organization_id', $user->organization_id)
            ->where('user_id', $user->id)
            ->value('id');
    }
}
