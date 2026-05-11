<?php

namespace Illimi\Academics\Requests;

use Illimi\Academics\Requests\Concerns\ValidatesAcademicRelationships;
use Illuminate\Foundation\Http\FormRequest;

class GenerateSchemeOfWorkAiRequest extends FormRequest
{
    use ValidatesAcademicRelationships;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'syllabus_id' => ['required', 'uuid', $this->scopedExists('illimi_syllabi')],
            'academic_year_id' => ['required', 'uuid', $this->scopedExists('illimi_academic_years')],
            'academic_term_id' => ['required', 'uuid', $this->scopedExists('illimi_academic_terms')],
            'week_number' => ['required', 'integer', 'min:1', 'max:60'],
            'class_id' => ['nullable', 'uuid', $this->scopedExists('illimi_classes')],
            'teacher_id' => ['nullable', 'uuid', $this->scopedExists('illimi_staff')],
            'tone' => ['nullable', 'string', 'max:50'],
        ];
    }
}

