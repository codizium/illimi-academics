<?php

namespace Illimi\Academics\Controllers\V1;

use Codizium\Core\Controllers\BaseController;
use Codizium\Core\Helpers\CoreJsonResponse;
use Codizium\Core\Traits\SecureResponse;
use Illimi\Academics\Exceptions\ResultAlreadyPublishedException;
use Illimi\Academics\Exceptions\ResultPublicationBlockedException;
use Illimi\Academics\Models\Result;
use Illimi\Academics\Requests\PublishResultsRequest;
use Illimi\Academics\Resources\ResultCollection;
use Illimi\Academics\Resources\ResultResource;
use Illimi\Academics\Services\ResultService;
use Illuminate\Http\Request;
use Illimi\Students\Models\Student;
use Illimi\Academics\Models\GradeScale;
use Illimi\Gradebook\Models\Report;
use Illimi\Gradebook\Models\Token as GradebookToken;
use Illimi\Gradebook\Services\TokenService;
use Illimi\Gradebook\Models\Token;
use Illuminate\Pagination\LengthAwarePaginator;

class ResultController extends BaseController
{
    use SecureResponse;

    public function __construct(
        protected ResultService $service,
        protected CoreJsonResponse $response
    ) {}

    /**
     * @OA\Get(
     *     path="/api/v1/academics/results",
     *     summary="List results",
     *     tags={"Academics"},
     *
     *     @OA\Response(response=200, description="Results retrieved")
     * )
     */
    public function index(Request $request)
    {
        $perPage = (int) $request->query('per_page', 15);
        $user = auth()->user();
        $studentIdFromUser = $this->resolveStudentIdForUser();

        $filters = array_filter([
            'student_id' => $user?->hasRole('student')
                ? $studentIdFromUser
                : $request->query('student_id'),
            'class_id' => $request->query('class_id'),
            'status' => $request->query('status'),
            'academic_session' => $request->query('academic_session'),
            'term' => $request->query('term'),
        ], fn ($value) => $value !== null && $value !== '');

        if ($user?->hasRole('student') && ! $studentIdFromUser) {
            return $this->respondErrorWithSecurity('Student profile not found', 403);
        }

        $results = $this->service->list($filters, $perPage);

        return $this->respondWithSecurity(new ResultCollection($results), 'Results retrieved successfully');
    }

    /**
     * @OA\Get(
     *     path="/api/v1/academics/results/{id}",
     *     summary="Show result",
     *     tags={"Academics"},
     *
     *     @OA\Response(response=200, description="Result retrieved")
     * )
     */
    public function show(string $id)
    {
        $result = $this->service->findById($id);

        if (! $result) {
            return $this->respondErrorWithSecurity('Result not found', 404);
        }

        $user = auth()->user();
        if ($user?->hasRole('student')) {
            $studentId = $this->resolveStudentIdForUser();
            if (! $studentId || (string) $result->student_id !== (string) $studentId) {
                return $this->respondErrorWithSecurity('Not allowed', 403);
            }
        }

        return $this->respondWithSecurity(new ResultResource($result), 'Result retrieved successfully');
    }

    public function reportsIndex(Request $request)
    {
        $user = auth()->user();
        if (! $user?->hasRole('student')) {
            return $this->respondErrorWithSecurity('Not allowed', 403);
        }

        $studentId = $this->resolveStudentIdForUser();
        if (! $studentId) {
            return $this->respondErrorWithSecurity('Student profile not found', 403);
        }

        $perPage = (int) $request->query('per_page', 15);
        $perPage = max(1, min(50, $perPage));

        $organizationId = optional(function_exists('organization') ? organization() : null)->id
            ?? $user?->organization_id;

        $academicYearId = $request->query('academic_year_id');
        $academicTermId = $request->query('academic_term_id');

        $reports = Report::query()
            ->when(
                $organizationId,
                fn ($q) => $q->where(fn ($scope) => $scope
                    ->where('organization_id', $organizationId)
                    ->orWhereNull('organization_id')
                )
            )
            ->where('student_id', $studentId)
            ->when($academicYearId, fn ($q) => $q->where('academic_year_id', $academicYearId))
            ->when($academicTermId, fn ($q) => $q->where('academic_term_id', $academicTermId))
            ->with(['student', 'academicClass.section', 'academicYear', 'academicTerm'])
            ->latest()
            ->paginate($perPage);

        $payload = $reports->getCollection()->map(function ($r) {
            $totalScore = data_get($r->payload, 'summary.total_score')
                ?? data_get($r->payload, 'summary.overall_total')
                ?? data_get($r->payload, 'total_score');

            $averageScore = data_get($r->payload, 'summary.average_score')
                ?? data_get($r->payload, 'summary.average')
                ?? data_get($r->payload, 'average_score');

            if ($averageScore === null) {
                $subjectCount = data_get($r->payload, 'summary.subject_count')
                    ?? count((array) data_get($r->payload, 'assessments', []));
                $subjectCount = (int) $subjectCount;
                $numericTotal = is_numeric($totalScore) ? (float) $totalScore : null;

                if ($numericTotal !== null && $subjectCount > 0) {
                    $averageScore = round($numericTotal / $subjectCount, 2);
                }
            }

            return [
                'id' => $r->id,
                'student' => $r->student ? ['full_name' => $r->student->full_name] : null,
                'academic_class' => $r->academicClass
                    ? ['name' => trim(($r->academicClass->name ?? '') . ' ' . ($r->academicClass->section?->name ?? ''))]
                    : null,
                'academic_session' => $r->academicYear?->name,
                'term' => $r->academicTerm?->name,
                'total_score' => $totalScore,
                'average_score' => $averageScore,
                'grade' => data_get($r->payload, 'summary.grade')
                    ?? data_get($r->payload, 'grade'),
                'grade_point' => data_get($r->payload, 'summary.grade_point'),
                'status' => 'published',
                'published_at' => $r->created_at?->toISOString(),
            ];
        })->values();

        $reports->setCollection($payload);

        return $this->respondWithSecurity($reports, 'Reports retrieved successfully');
    }

    public function publicationPreview(Request $request)
    {
        $request->validate([
            'class_id' => ['required', 'uuid'],
            'academic_year_id' => ['required', 'uuid'],
            'academic_term_id' => ['required', 'uuid'],
        ]);

        $preview = $this->service->publicationPreview(
            $request->query('class_id'),
            $request->query('academic_year_id'),
            $request->query('academic_term_id'),
            auth()->user()?->organization_id
        );

        return $this->respondWithSecurity($preview, 'Publication preview retrieved successfully');
    }

    public function publicationScopes(Request $request)
    {
        if (! auth()->user()?->hasAnyRole(['admin', 'super-admin', 'principal'])) {
            return $this->respondErrorWithSecurity('Not allowed', 403);
        }

        $payload = $request->validate([
            'academic_year_id' => ['nullable', 'uuid'],
            'academic_term_id' => ['nullable', 'uuid'],
        ]);

        $scopes = $this->service->publicationScopes(
            auth()->user()?->organization_id,
            $payload['academic_year_id'] ?? null,
            $payload['academic_term_id'] ?? null
        );

        return $this->respondWithSecurity($scopes->values(), 'Publication scopes retrieved successfully');
    }

    /**
     * @OA\Post(
     *     path="/api/v1/academics/results/publish",
     *     summary="Publish results",
     *     tags={"Academics"},
     *
     *     @OA\Response(response=200, description="Results published")
     * )
     */
    public function publish(PublishResultsRequest $request)
    {
        if (! auth()->user()?->hasAnyRole(['admin', 'super-admin', 'principal'])) {
            return $this->respondErrorWithSecurity('Not allowed', 403);
        }

        $publishedBy = auth()->id() ?? 'system';
        $payload = $request->validated();
        $resultIds = $payload['result_ids']
            ?? $this->service->resultIdsForScope(
                $payload['class_id'],
                $payload['academic_session'],
                $payload['term']
            );

        try {
            $count = $this->service->publish($resultIds, $publishedBy);
        } catch (ResultAlreadyPublishedException $exception) {
            return $this->respondErrorWithSecurity($exception->getMessage(), 409);
        } catch (ResultPublicationBlockedException $exception) {
            return $this->respondErrorWithSecurity($exception->getMessage(), 422);
        }

        return $this->respondWithSecurity(['published' => $count], 'Results published successfully');
    }

    public function unpublish(Request $request)
    {
        if (! auth()->user()?->hasAnyRole(['admin', 'super-admin', 'principal'])) {
            return $this->respondErrorWithSecurity('Not allowed', 403);
        }

        $payload = $request->validate([
            'result_ids' => ['required', 'array', 'min:1'],
            'result_ids.*' => ['required', 'uuid', 'exists:illimi_results,id'],
        ]);

        $count = $this->service->unpublish($payload['result_ids']);

        return $this->respondWithSecurity(['unpublished' => $count], 'Results unpublished successfully');
    }

    public function slip(Request $request)
    {
        $payload = $request->validate([
            'token' => ['required', 'string', 'max:32'],
            'admission_number' => ['nullable', 'string', 'max:64'],
        ]);

        $user = auth()->user();
        $organizationId = optional(function_exists('organization') ? organization() : null)->id
            ?? $user?->organization_id;

        $resultSlip = $this->service->publicResultSlip(
            $payload['admission_number'] ?? null,
            $payload['token'],
            $organizationId
        );

        if (! $resultSlip) {
            return $this->respondErrorWithSecurity('Result not found for the provided token', 404);
        }

        if ($user?->hasRole('student')) {
            $studentId = Student::query()
                ->where('user_id', $user->id)
                ->when(
                    $organizationId,
                    fn ($q) => $q->where(fn ($scope) => $scope
                        ->where('organization_id', $organizationId)
                        ->orWhereNull('organization_id')
                    )
                )
                ->value('id');

            if (! $studentId || (string) ($resultSlip['student']['id'] ?? '') !== (string) $studentId) {
                return $this->respondErrorWithSecurity('Not allowed', 403);
            }
        }

        if ($user?->hasRole('parent')) {
            $childIds = Student::query()
                ->when(
                    $organizationId,
                    fn ($q) => $q->where(fn ($scope) => $scope
                        ->where('organization_id', $organizationId)
                        ->orWhereNull('organization_id')
                    )
                )
                ->whereHas('parents', fn ($q) => $q->where('user_id', $user->id))
                ->pluck('id')
                ->all();

            if (empty($childIds) || ! in_array((string) ($resultSlip['student']['id'] ?? ''), array_map('strval', $childIds), true)) {
                return $this->respondErrorWithSecurity('Not allowed', 403);
            }
        }

        $gradeScales = GradeScale::query()
            ->when($organizationId, fn ($query) => $query->where('organization_id', $organizationId))
            ->orderByDesc('max_score')
            ->orderByDesc('min_score')
            ->get(['id', 'name', 'code', 'description', 'min_score', 'max_score']);

        return $this->respondWithSecurity([
            'resultSlip' => $resultSlip,
            'gradeScales' => $gradeScales,
        ], 'Result slip retrieved successfully');
    }

    public function reportSlip(string $reportId, Request $request)
    {
        $payload = $request->validate([
            'token' => ['required', 'string', 'max:32'],
        ]);

        $user = auth()->user();
        $organizationId = optional(function_exists('organization') ? organization() : null)->id
            ?? $user?->organization_id;

        $report = Report::query()
            ->when(
                $organizationId,
                fn ($q) => $q->where(fn ($scope) => $scope
                    ->where('organization_id', $organizationId)
                    ->orWhereNull('organization_id')
                )
            )
            ->with(['student', 'academicClass.section', 'academicYear', 'academicTerm'])
            ->find($reportId);

        if (! $report) {
            return $this->respondErrorWithSecurity('Report not found', 404);
        }

        // Ownership: student/parent must only access their own report
        if ($user?->hasRole('student')) {
            $studentId = Student::query()
                ->where('user_id', $user->id)
                ->when(
                    $organizationId,
                    fn ($q) => $q->where(fn ($scope) => $scope
                        ->where('organization_id', $organizationId)
                        ->orWhereNull('organization_id')
                    )
                )
                ->value('id');

            if (! $studentId || (string) $report->student_id !== (string) $studentId) {
                return $this->respondErrorWithSecurity('Not allowed', 403);
            }
        }

        if ($user?->hasRole('parent')) {
            $childIds = Student::query()
                ->when(
                    $organizationId,
                    fn ($q) => $q->where(fn ($scope) => $scope
                        ->where('organization_id', $organizationId)
                        ->orWhereNull('organization_id')
                    )
                )
                ->whereHas('parents', fn ($q) => $q->where('user_id', $user->id))
                ->pluck('id')
                ->all();

            if (empty($childIds) || ! in_array((string) $report->student_id, array_map('strval', $childIds), true)) {
                return $this->respondErrorWithSecurity('Not allowed', 403);
            }
        }

        $normalizedToken = strtoupper(trim((string) $payload['token']));
        if ($normalizedToken === '' || strtoupper(trim((string) $report->code)) !== $normalizedToken) {
            return $this->respondErrorWithSecurity('Invalid token for this report', 403);
        }

        $token = GradebookToken::query()
            ->when(
                $organizationId,
                fn ($q) => $q->where(fn ($scope) => $scope
                    ->where('organization_id', $organizationId)
                    ->orWhereNull('organization_id')
                )
            )
            ->where('student_id', $report->student_id)
            ->where('academic_class_id', $report->academic_class_id)
            ->where('academic_year_id', $report->academic_year_id)
            ->where('academic_term_id', $report->academic_term_id)
            ->where('code', $report->code)
            ->first();

        if (! $token || ! $token->is_active) {
            return $this->respondErrorWithSecurity('Token is not active for this report', 403);
        }

        // Mark token as used once validated for this report scope.
        app(TokenService::class)->markAsUsed($token);

        $gradeScales = GradeScale::query()
            ->when($organizationId, fn ($query) => $query->where('organization_id', $organizationId))
            ->orderByDesc('max_score')
            ->orderByDesc('min_score')
            ->get(['id', 'name', 'code', 'description', 'min_score', 'max_score']);

        // Prefer the stored report payload (it is the canonical report card data).
        // Fall back to generating a slip from published results when payload is missing,
        // and enrich legacy payloads that predate ranking metadata.
        $reportCardPayload = is_array($report->payload) && ! empty($report->payload)
            ? $report->payload
            : null;
        $fallbackSlip = null;

        if (! $reportCardPayload) {
            $resultSlip = $this->service->reportResultSlip($report, $organizationId)
                ?? $this->service->publicResultSlip(null, $normalizedToken, $organizationId);

            if (! $resultSlip) {
                return $this->respondErrorWithSecurity('Result not found for the provided token', 404);
            }

            $reportCardPayload = $this->normalizeSlipForReportCard($resultSlip);
        } elseif ($this->reportCardPayloadNeedsRanking($reportCardPayload)) {
            $fallbackSlip = $this->service->reportResultSlip($report, $organizationId)
                ?? $this->service->publicResultSlip(null, $normalizedToken, $organizationId);

            if ($fallbackSlip) {
                $reportCardPayload = $this->mergeReportCardPayload(
                    $reportCardPayload,
                    $this->normalizeSlipForReportCard($fallbackSlip)
                );
            }
        }

        return $this->respondWithSecurity([
            'report' => [
                'id' => $report->id,
                'payload' => $reportCardPayload,
                'student' => $report->student ? [
                    'id' => $report->student->id,
                    'first_name' => $report->student->first_name,
                    'last_name' => $report->student->last_name,
                    'full_name' => $report->student->full_name,
                    'admission_number' => $report->student->admission_number,
                ] : null,
                'academic_class' => $report->academicClass ? [
                    'id' => $report->academicClass->id,
                    'name' => trim(($report->academicClass->name ?? '').' '.($report->academicClass->section?->name ?? '')),
                ] : null,
                'academic_year' => $report->academicYear ? ['id' => $report->academicYear->id, 'name' => $report->academicYear->name] : null,
                'academic_term' => $report->academicTerm ? ['id' => $report->academicTerm->id, 'name' => $report->academicTerm->name] : null,
            ],
            'gradeScales' => $gradeScales,
        ], 'Report slip retrieved successfully');
    }

    public function tokens(Request $request)
    {
        $user = auth()->user();
        if (! $user?->hasRole('student')) {
            return $this->respondErrorWithSecurity('Not allowed', 403);
        }

        $perPage = (int) $request->query('per_page', 50);
        if ($perPage < 1) {
            $perPage = 50;
        } elseif ($perPage > 100) {
            $perPage = 100;
        }

        $organizationId = optional(function_exists('organization') ? organization() : null)->id
            ?? $user->organization_id;

        $studentId = Student::query()
            ->when(
                $organizationId,
                fn ($q) => $q->where(fn ($scope) => $scope
                    ->where('organization_id', $organizationId)
                    ->orWhereNull('organization_id')
                )
            )
            ->where('user_id', $user->id)
            ->value('id');

        if (! $studentId) {
            return $this->respondWithSecurity([], 'No tokens found');
        }

        $tokens = Token::query()
            ->with(['academicClass.section', 'academicYear', 'academicTerm'])
            ->when(
                $organizationId,
                fn ($q) => $q->where(fn ($scope) => $scope
                    ->where('organization_id', $organizationId)
                    ->orWhereNull('organization_id')
                )
            )
            ->where('student_id', $studentId)
            ->orderByDesc('assigned_at')
            ->orderByDesc('created_at')
            ->paginate($perPage);

        $payload = $tokens->through(fn (Token $token) => [
            'id' => $token->id,
            'code' => $token->code,
            'is_active' => (bool) $token->is_active,
            'assigned_at' => $token->assigned_at?->toISOString(),
            'last_used_at' => $token->last_used_at?->toISOString(),
            'academic_class' => $token->academicClass
                ? [
                    'id' => $token->academicClass->id,
                    'name' => trim(($token->academicClass->name ?? '').' '.($token->academicClass->section?->name ?? '')),
                ]
                : null,
            'academic_year' => $token->academicYear ? ['id' => $token->academicYear->id, 'name' => $token->academicYear->name] : null,
            'academic_term' => $token->academicTerm ? ['id' => $token->academicTerm->id, 'name' => $token->academicTerm->name] : null,
        ]);

        return $this->respondWithSecurity($payload, 'Tokens retrieved successfully');
    }

    protected function normalizeSlipForReportCard(array $slip): array
    {
        $assessments = is_array($slip['assessments'] ?? null) ? $slip['assessments'] : [];
        $componentMap = [];
        foreach ($assessments as $assessment) {
            foreach (($assessment['components'] ?? []) as $component) {
                $key = trim((string) ($component['code'] ?? $component['label'] ?? ''));
                if ($key === '' || isset($componentMap[$key])) {
                    continue;
                }
                $label = ($component['code'] ?? null)
                    ? sprintf('%s (%s)', $component['code'], $component['label'] ?? $component['code'])
                    : ($component['label'] ?? $key);
                $componentMap[$key] = ['id' => $key, 'label' => $label];
            }
        }

        $template = ['items' => array_values($componentMap)];
        $mappedAssessments = array_map(function ($assessment) {
            $scores = [];
            foreach (($assessment['components'] ?? []) as $component) {
                $key = trim((string) ($component['code'] ?? $component['label'] ?? ''));
                if ($key === '') {
                    continue;
                }
                $scores[$key] = (float) ($component['score'] ?? 0);
            }

            return [
                'subject' => ['name' => $assessment['subject_name'] ?? $assessment['subject']['name'] ?? 'Subject'],
                'scores' => $scores,
                'total_score' => (float) ($assessment['total_score'] ?? 0),
                'grade' => $assessment['grade'] ?? null,
                'remark' => $assessment['remark'] ?? null,
            ];
        }, $assessments);

        $ratings = [
            'effective' => array_map(
                fn ($r) => ['label' => $r['label'] ?? null, 'grade' => $r['rating'] ?? $r['value'] ?? '—'],
                $slip['student_ratings']['effective_assessment'] ?? []
            ),
            'psychomotor' => array_map(
                fn ($r) => ['label' => $r['label'] ?? null, 'grade' => $r['rating'] ?? $r['value'] ?? '—'],
                $slip['student_ratings']['psychomotor_assessment'] ?? []
            ),
        ];

        return array_merge($slip, [
            'template' => $template,
            'assessments' => $mappedAssessments,
            'ratings' => $ratings,
        ]);
    }

    protected function reportCardPayloadNeedsRanking(array $payload): bool
    {
        $summary = is_array($payload['summary'] ?? null) ? $payload['summary'] : [];

        $position = $summary['position']
            ?? $summary['position_in_class']
            ?? $summary['class_position']
            ?? $summary['rank']
            ?? null;

        $classSize = $summary['out_of']
            ?? $summary['class_size']
            ?? $summary['pupil_count']
            ?? $summary['total_students']
            ?? null;

        return $position === null || $position === '' || $classSize === null || $classSize === '';
    }

    protected function mergeReportCardPayload(array $payload, array $fallback): array
    {
        $payloadSummary = is_array($payload['summary'] ?? null) ? $payload['summary'] : [];
        $fallbackSummary = is_array($fallback['summary'] ?? null) ? $fallback['summary'] : [];

        $payload['summary'] = array_merge($fallbackSummary, $payloadSummary);

        if (empty($payload['ratings']) && ! empty($fallback['ratings'])) {
            $payload['ratings'] = $fallback['ratings'];
        }

        if (empty($payload['student_ratings']) && ! empty($fallback['student_ratings'])) {
            $payload['student_ratings'] = $fallback['student_ratings'];
        }

        if (empty($payload['template']) && ! empty($fallback['template'])) {
            $payload['template'] = $fallback['template'];
        }

        if (empty($payload['class']) && ! empty($fallback['class'])) {
            $payload['class'] = $fallback['class'];
        }

        return $payload;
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
