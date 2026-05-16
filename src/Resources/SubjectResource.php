<?php

namespace Illimi\Academics\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SubjectResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $teachers = $this->whenLoaded('teachers', fn () => $this->teachers->map(fn ($teacher) => [
            'id' => $teacher->id,
            'full_name' => $teacher->full_name ?? trim(($teacher->first_name ?? '').' '.($teacher->last_name ?? '')),
        ])->values());

        $classes = $this->whenLoaded('classes', fn () => $this->classes->map(fn ($class) => [
            'id' => $class->id,
            'name' => $class->name,
        ])->values());

        return [
            'id' => $this->id,
            'name' => $this->name,
            'code' => $this->code,
            'description' => $this->description,
            'is_compulsory' => $this->is_compulsory,
            'credit_units' => $this->credit_units,
            // Backwards-compatible rich relations (used by Inertia pages).
            'teachers' => $teachers,
            'classes' => $classes,
            'current_syllabus' => $this->whenLoaded('currentSyllabus', fn () => $this->currentSyllabus ? [
                'id' => $this->currentSyllabus->id,
                'title' => $this->currentSyllabus->title,
                'version' => $this->currentSyllabus->version ?? null,
            ] : null),

            // Convenience fields for clients that only need IDs/names.
            'teacher_ids' => $teachers ? $teachers->pluck('id')->values()->all() : null,
            'teacher_names' => $teachers ? $teachers->pluck('full_name')->values()->all() : null,
            'class_ids' => $classes ? $classes->pluck('id')->values()->all() : null,
            'class_names' => $classes ? $classes->pluck('name')->values()->all() : null,
            'current_syllabus_id' => $this->whenLoaded('currentSyllabus', fn () => $this->currentSyllabus?->id),
            'current_syllabus_title' => $this->whenLoaded('currentSyllabus', fn () => $this->currentSyllabus?->title),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
