<?php

namespace Illimi\Academics\Services;

use Illimi\Academics\Models\AcademicClass;
use Illuminate\Pagination\LengthAwarePaginator;

class ClassService
{
    public function list(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $query = AcademicClass::query()
            ->with(['classTeacher', 'section', 'classroom'])
            ->withCount('students');

        if (! empty($filters['id'])) {
            $query->where('id', $filters['id']);
        }

        if (! empty($filters['name'])) {
            $query->where('name', $filters['name']);
        }

        if (! empty($filters['level'])) {
            $query->where('level', $filters['level']);
        }

        if (! empty($filters['section_id'])) {
            $query->where('section_id', $filters['section_id']);
        }

        if (! empty($filters['classroom_id'])) {
            $query->where('classroom_id', $filters['classroom_id']);
        }

        if (! empty($filters['class_teacher_id'])) {
            $query->where('class_teacher_id', $filters['class_teacher_id']);
        }

        return $query->latest()->paginate($perPage);
    }

    public function create(array $data): AcademicClass
    {
        return AcademicClass::create($data);
    }

    public function update(string $id, array $data): ?AcademicClass
    {
        $class = AcademicClass::find($id);

        if (! $class) {
            return null;
        }

        $class->update($data);

        return $this->findById($class->id);
    }

    public function findById(string $id): ?AcademicClass
    {
        return AcademicClass::query()
            ->with(['classTeacher', 'section', 'classroom'])
            ->withCount('students')
            ->find($id);
    }

    public function delete(string $id): bool
    {
        $class = AcademicClass::find($id);

        if (! $class) {
            return false;
        }

        return (bool) $class->delete();
    }
}
