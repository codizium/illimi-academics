<?php

namespace Illimi\Academics\Controllers\Web;

use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illimi\Academics\Models\AcademicClass;
use Illimi\Academics\Models\AcademicTerm;
use Illimi\Academics\Models\AcademicYear;
use Illimi\Academics\Models\GradeScale;
use Illimi\Academics\Models\Result;
use Illimi\Academics\Enums\ResultStatusEnum;
use Illimi\Academics\Services\ResultService;
use Illimi\Gradebook\Models\Report;
use Illimi\Gradebook\Models\Token;
use Illuminate\Http\Request;
use Illimi\Students\Models\Student;
use Inertia\Inertia;

class ResultWebController extends AcademicsWebController
{
    public function __construct(
        protected ResultService $resultService
    ) {}

    public function index()
    {
        $user = auth()->user();
        $organizationId = $this->organizationId() ?? $user?->organization_id;
        $period = $this->selectedAcademicPeriod();
        $selectedAcademicYearId = $period['selectedAcademicYearId'];
        $selectedAcademicTermId = $period['selectedAcademicTermId'];

        // Students see their Gradebook Report cards
        if ($user?->hasRole('student')) {
            $studentRecord = Student::query()
                ->where('user_id', $user->id)
                ->first();

            if (! $studentRecord) {
                return Inertia::render('Academics/Results', ['results' => []]);
            }

            $reports = Report::query()
                ->when(
                    $organizationId,
                    fn ($q) => $q->where(fn ($scope) => $scope
                        ->where('organization_id', $organizationId)
                        ->orWhereNull('organization_id')
                    )
                )
                ->where('student_id', $studentRecord->id)
                ->when($selectedAcademicYearId, fn ($q) => $q->where('academic_year_id', $selectedAcademicYearId))
                ->when($selectedAcademicTermId, fn ($q) => $q->where('academic_term_id', $selectedAcademicTermId))
                ->with(['student', 'academicClass.section', 'academicYear', 'academicTerm'])
                ->latest()
                ->get()
                ->map(function ($r) {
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
                        'id'               => $r->id,
                        'student'          => $r->student ? ['full_name' => $r->student->full_name] : null,
                        'academic_class'   => $r->academicClass
                            ? ['name' => trim(($r->academicClass->name ?? '') . ' ' . ($r->academicClass->section?->name ?? ''))]
                            : null,
                        'academic_session' => $r->academicYear?->name,
                        'term'             => $r->academicTerm?->name,
                        'total_score'      => $totalScore,
                        'average_score'    => $averageScore,
                        'grade'            => data_get($r->payload, 'summary.grade')
                            ?? data_get($r->payload, 'grade'),
                        'grade_point'      => data_get($r->payload, 'summary.grade_point'),
                        'status'           => 'published',
                        'published_at'     => $r->created_at?->toISOString(),
                    ];
                })
                ->values();

            return Inertia::render('Academics/Results', ['results' => $reports]);
        }

        // Admins / staff see academic Result records
        $query = $this->queryFor(Result::class)
            ->with(['student', 'academicClass', 'academicYear', 'academicTerm'])
            ->when($selectedAcademicYearId, fn ($q) => $q->where('academic_year_id', $selectedAcademicYearId))
            ->when($selectedAcademicTermId, fn ($q) => $q->where('academic_term_id', $selectedAcademicTermId))
            ->latest();

        $results = $query
            ->paginate(50)
            ->withQueryString()
            ->through(fn ($r) => [
                'id'               => $r->id,
                'student'          => $r->student ? ['full_name' => $r->student->full_name] : null,
                'academic_class'   => $r->academicClass ? ['name' => $r->academicClass->name] : null,
                'academic_session' => $r->academicYear?->name,
                'term'             => $r->academicTerm?->name,
                'total_score'      => $r->total_score,
                'grade'            => $r->grade,
                'grade_point'      => $r->grade_point,
                'status'           => $r->status instanceof \BackedEnum ? $r->status->value : $r->status,
                'published_at'     => $r->published_at?->toISOString(),
            ]);

        return Inertia::render('Academics/Results', compact('results', 'selectedAcademicYearId', 'selectedAcademicTermId'));
    }

    public function tokens()
    {
        $user = auth()->user();
        abort_unless($user?->hasRole('student'), 403);
        return Inertia::render('Academics/ResultTokens', [
            'tokens' => [],
        ]);
    }

    public function publish(Request $request)
    {
        $period = $this->selectedAcademicPeriod();

        return Inertia::render('Academics/ResultsPublish', [
            'classes' => [],
            'academicYears' => [],
            'academicTerms' => [],
            'selectedAcademicYearId' => $period['selectedAcademicYearId'] ?? null,
            'selectedAcademicTermId' => $period['selectedAcademicTermId'] ?? null,
            'classSummaries' => [],
        ]);
    }

    public function manage(Request $request)
    {
        return Inertia::render('Academics/ResultsManage', [
            'class' => null,
            'academic_year' => null,
            'academic_term' => null,
            'summary' => null,
            'students' => [],
        ]);
    }

    public function check(Request $request)
    {
        return Inertia::render('Academics/ResultCheck', [
            'admissionNumber' => trim((string) $request->query('admission_number', '')),
            'token' => strtoupper(trim((string) $request->query('token', ''))),
            'organization' => function_exists('organization') ? organization() : null,
        ]);
    }

    public function showCheck(Request $request)
    {
        $admissionNumber = trim((string) $request->query('admission_number', ''));
        $token = strtoupper(trim((string) $request->query('token', '')));
        $resultSlip = null;
        $qrSvg = null;
        $gradeScales = $this->queryFor(GradeScale::class)
            ->orderByDesc('max_score')
            ->orderByDesc('min_score')
            ->get(['id', 'name', 'code', 'description', 'min_score', 'max_score']);

        if ($token !== '') {
            $resultSlip = $this->resultService->publicResultSlip($admissionNumber, $token, $this->organizationId());
        }

        if ($resultSlip) {
            $verificationText = implode(' | ', array_filter([
                $resultSlip['student']['admission_number'] ?? null,
                $resultSlip['student']['full_name'] ?? null,
                $resultSlip['academic_year']['name'] ?? null,
                $resultSlip['academic_term']['name'] ?? null,
                $resultSlip['published_result']['token'] ?? null,
            ]));

            $renderer = new ImageRenderer(
                new RendererStyle(120),
                new SvgImageBackEnd
            );

            $qrSvg = (new Writer($renderer))->writeString($verificationText);
        }

        return Inertia::render('Academics/ResultDisplay', [
            'admissionNumber' => $admissionNumber,
            'token' => $token,
            'resultSlip' => $resultSlip,
            'organization' => function_exists('organization') ? organization() : null,
            'qrSvg' => $qrSvg,
            'gradeScales' => $gradeScales,
        ]);
    }
}
