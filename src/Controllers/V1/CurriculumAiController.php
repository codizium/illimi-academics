<?php

namespace Illimi\Academics\Controllers\V1;

use Codizium\Core\Controllers\BaseController;
use Codizium\Core\Helpers\CoreJsonResponse;
use Illimi\Academics\Requests\GenerateLessonPlanAiRequest;
use Illimi\Academics\Requests\GenerateSchemeOfWorkAiRequest;
use Illimi\Academics\Requests\GenerateSyllabusAiRequest;
use Illimi\Academics\Services\CurriculumAIGenerationService;
use Illimi\Academics\Models\Syllabus;
use Illimi\Academics\Models\SchemeOfWork;
use Illimi\Academics\Models\LessonPlan;

class CurriculumAiController extends BaseController
{
    public function __construct(
        protected CurriculumAIGenerationService $service,
        protected CoreJsonResponse $response
    ) {
    }

    public function generateSyllabus(GenerateSyllabusAiRequest $request)
    {
        $this->authorize('create', Syllabus::class);
        $draft = $this->service->generateSyllabusDraft($request->validated());

        return $this->response->success($draft, 'Syllabus draft generated successfully');
    }

    public function generateSchemeOfWork(GenerateSchemeOfWorkAiRequest $request)
    {
        $this->authorize('create', SchemeOfWork::class);
        $draft = $this->service->generateSchemeOfWorkDraft($request->validated());

        return $this->response->success($draft, 'Scheme of work draft generated successfully');
    }

    public function generateLessonPlan(GenerateLessonPlanAiRequest $request)
    {
        $this->authorize('create', LessonPlan::class);
        $draft = $this->service->generateLessonPlanDraft($request->validated());

        return $this->response->success($draft, 'Lesson plan draft generated successfully');
    }
}

