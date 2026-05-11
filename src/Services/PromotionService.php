<?php

namespace Illimi\Academics\Services;

use Illimi\Academics\Models\AcademicYear;
use Illimi\Students\Models\Student;
use Illuminate\Support\Facades\DB;

class PromotionService
{
    public function bulkPromote(array $data): array
    {
        $fromClassId = $data['from_class_id'];
        $toClassId = $data['to_class_id'];
        $studentIds = collect($data['student_ids'] ?? [])->filter()->values();

        $yearName = null;
        if (! empty($data['academic_year_id'])) {
            $yearName = AcademicYear::query()->whereKey($data['academic_year_id'])->value('name');
        }

        return DB::transaction(function () use ($fromClassId, $toClassId, $studentIds, $yearName) {
            $query = Student::query()
                ->where('class_id', $fromClassId);

            if ($studentIds->isNotEmpty()) {
                $query->whereIn('id', $studentIds->all());
            }

            $payload = [
                'class_id' => $toClassId,
            ];

            if ($yearName) {
                $payload['academic_year'] = $yearName;
            }

            $updated = $query->update($payload);

            return [
                'updated_count' => (int) $updated,
            ];
        });
    }
}

