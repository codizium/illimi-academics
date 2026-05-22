<?php

namespace Illimi\Academics\Controllers\V1;

use Codizium\Core\Controllers\BaseController;
use Codizium\Core\Helpers\CoreJsonResponse;
use Codizium\Core\Traits\SecureResponse;
use Illimi\Academics\Requests\GenerateTranscriptRequest;
use Illimi\Academics\Resources\TranscriptResource;
use Illimi\Academics\Services\TranscriptService;
use Illuminate\Http\Request;
use Illimi\Students\Models\Student;

class TranscriptController extends BaseController
{
    use SecureResponse;

    public function __construct(
        protected TranscriptService $service,
        protected CoreJsonResponse $response
    ) {}

    /**
     * @OA\Get(
     *     path="/api/v1/academics/transcripts/{studentId}",
     *     summary="Get student transcript",
     *     tags={"Academics"},
     *
     *     @OA\Response(response=200, description="Transcript retrieved")
     * )
     */
    public function show(Request $request, string $studentId)
    {
        $user = auth()->user();
        if ($user?->hasRole('student')) {
            $ownStudentId = $this->resolveStudentIdForUser();
            if (! $ownStudentId || (string) $studentId !== (string) $ownStudentId) {
                return $this->respondErrorWithSecurity('Not allowed', 403);
            }
        }

        $academicSession = $request->query('academic_session');
        $term = $request->query('term');

        if (! $academicSession) {
            return $this->respondErrorWithSecurity('academic_session query parameter is required', 422);
        }

        $transcript = $this->service->getTranscript($studentId, $academicSession, $term);

        if (! $transcript) {
            return $this->respondErrorWithSecurity('Transcript not found', 404);
        }

        return $this->respondWithSecurity(new TranscriptResource($transcript), 'Transcript retrieved successfully');
    }

    /**
     * @OA\Post(
     *     path="/api/v1/academics/transcripts/{studentId}/generate",
     *     summary="Generate transcript",
     *     tags={"Academics"},
     *
     *     @OA\Response(response=201, description="Transcript generation started")
     * )
     */
    public function generate(GenerateTranscriptRequest $request, string $studentId)
    {
        if (! auth()->user()?->hasAnyRole(['admin', 'super-admin', 'principal'])) {
            return $this->respondErrorWithSecurity('Not allowed', 403);
        }

        $payload = $request->validated();

        $transcript = $this->service->generateTranscript($studentId, $payload['academic_session'], $payload['term'] ?? null);

        return $this->respondWithSecurity(new TranscriptResource($transcript), 'Transcript generated successfully', 201);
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
