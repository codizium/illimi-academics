<?php

namespace Illimi\Academics\Controllers\V1;

use Codizium\Core\Controllers\BaseController;
use Codizium\Core\Helpers\CoreJsonResponse;
use Illimi\Academics\Requests\GenerateLessonPlanAiRequest;
use Illimi\Academics\Requests\GenerateSchemeOfWorkAiRequest;
use Illimi\Academics\Requests\GenerateSyllabusAiRequest;
use Illimi\Academics\Services\CurriculumAIGenerationService;

class CurriculumAiController extends BaseController
{
    public function __construct(
        protected CurriculumAIGenerationService $service,
        protected CoreJsonResponse $response
    ) {
    }

    public function generateSyllabus(GenerateSyllabusAiRequest $request)
    {
        $draft = $this->service->generateSyllabusDraft($request->validated());

        return $this->response->success($draft, 'Syllabus draft generated successfully');
    }

    public function generateSchemeOfWork(GenerateSchemeOfWorkAiRequest $request)
    {
        $draft = $this->service->generateSchemeOfWorkDraft($request->validated());

        return $this->response->success($draft, 'Scheme of work draft generated successfully');
    }

    public function generateLessonPlan(GenerateLessonPlanAiRequest $request)
    {
        $draft = $this->service->generateLessonPlanDraft($request->validated());

        return $this->response->success($draft, 'Lesson plan draft generated successfully');
    }
}

