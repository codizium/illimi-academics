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
        $period = $this->selectedAcademicPeriod();
        $selectedAcademicYearId = $period['selectedAcademicYearId'];
        $selectedAcademicTermId = $period['selectedAcademicTermId'];

        $academicYearName = $selectedAcademicYearId
            ? AcademicYear::query()->whereKey($selectedAcademicYearId)->value('name')
            : null;
        $academicTermName = $selectedAcademicTermId
            ? AcademicTerm::query()->whereKey($selectedAcademicTermId)->value('name')
            : null;

        return Inertia::render('Academics/Results', [
            'results' => [],
            'apiBase' => '/api/v1/academics',
            'selectedAcademicYearId' => $selectedAcademicYearId,
            'selectedAcademicTermId' => $selectedAcademicTermId,
            'selectedAcademicYearName' => $academicYearName,
            'selectedAcademicTermName' => $academicTermName,
        ]);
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
