<?php

namespace Illimi\Academics\Requests;

use Illimi\Academics\Requests\Concerns\ValidatesAcademicRelationships;
use Illuminate\Foundation\Http\FormRequest;

class BulkPromotionRequest extends FormRequest
{
    use ValidatesAcademicRelationships;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'from_class_id' => ['required', 'uuid', $this->scopedExists('illimi_classes')],
            'to_class_id' => ['required', 'uuid', $this->scopedExists('illimi_classes')],
            'academic_year_id' => ['nullable', 'uuid', $this->scopedExists('illimi_academic_years')],
            'student_ids' => ['nullable', 'array'],
            'student_ids.*' => ['uuid'],
        ];
    }
}

