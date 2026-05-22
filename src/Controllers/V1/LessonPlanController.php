<?php

namespace Illimi\Academics\Controllers\V1;

use Codizium\Core\Controllers\BaseController;
use Codizium\Core\Helpers\CoreJsonResponse;
use Codizium\Core\Traits\SecureResponse;
use Illimi\Academics\Models\SchemeOfWork;
use Illimi\Academics\Models\LessonPlan;
use Illimi\Academics\Requests\StoreLessonPlanRequest;
use Illimi\Academics\Requests\UpdateLessonPlanRequest;
use Illimi\Academics\Resources\LessonPlanResource;
use Illimi\Academics\Services\LessonPlanService;
use Illimi\Staff\Models\Staff;
use Illuminate\Http\Request;

class LessonPlanController extends BaseController
{
    use SecureResponse;

    public function __construct(
        protected LessonPlanService $service,
        protected CoreJsonResponse $response
    ) {}

    public function index(Request $request)
    {
        $this->authorize('viewAny', LessonPlan::class);
        $perPage = (int) $request->query('per_page', 15);
        $filters = array_filter($request->only(['scheme_of_work_id', 'teacher_id', 'status']));

        $plans = $this->service->list($filters, $perPage);

        return $this->respondWithSecurity(LessonPlanResource::collection($plans), 'Lesson Plans retrieved successfully');
    }

    public function store(StoreLessonPlanRequest $request)
    {
        $this->authorize('create', LessonPlan::class);
        $data = $request->validated();

        // If teacher_id is not provided, try to default it
        if (empty($data['teacher_id'])) {
            $user = auth()->user();
            if ($user?->hasRole('teacher')) {
                $data['teacher_id'] = Staff::where('user_id', $user->id)->first()?->id;
            } else {
                // If admin, default to the scheme of work's teacher if available
                $scheme = SchemeOfWork::find($data['scheme_of_work_id']);
                $data['teacher_id'] = $scheme?->teacher_id;
            }
        }

        $plan = $this->service->create($data);

        return $this->respondWithSecurity(new LessonPlanResource($plan), 'Lesson Plan created successfully', 201);
    }

    public function show(string $id)
    {
        $plan = $this->service->findById($id);

        if (! $plan) {
            return $this->respondErrorWithSecurity('Lesson Plan not found', 404);
        }

        return $this->respondWithSecurity(new LessonPlanResource($plan), 'Lesson Plan retrieved successfully');
    }

    public function update(UpdateLessonPlanRequest $request, string $id)
    {
        $existing = $this->service->findById($id);
        if ($existing) {
            $this->authorize('update', $existing);
        }
        $plan = $this->service->update($id, $request->validated());

        if (! $plan) {
            return $this->respondErrorWithSecurity('Lesson Plan not found', 404);
        }

        return $this->respondWithSecurity(new LessonPlanResource($plan), 'Lesson Plan updated successfully');
    }

    public function destroy(string $id)
    {
        $existing = $this->service->findById($id);
        if ($existing) {
            $this->authorize('delete', $existing);
        }
        $deleted = $this->service->delete($id);

        if (! $deleted) {
            return $this->respondErrorWithSecurity('Lesson Plan not found', 404);
        }

        return $this->respondWithSecurity([], 'Lesson Plan deleted successfully');
    }
}
