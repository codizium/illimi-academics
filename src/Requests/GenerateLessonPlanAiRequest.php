<?php

namespace Illimi\Academics\Requests;

use Illimi\Academics\Requests\Concerns\ValidatesAcademicRelationships;
use Illuminate\Foundation\Http\FormRequest;

class GenerateLessonPlanAiRequest extends FormRequest
{
    use ValidatesAcademicRelationships;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'scheme_of_work_id' => ['required', 'uuid', $this->scopedExists('illimi_schemes_of_work')],
            'date' => ['required', 'date'],
            'duration_minutes' => ['nullable', 'integer', 'min:10', 'max:240'],
            'tone' => ['nullable', 'string', 'max:50'],
        ];
    }
}

