<?php

namespace Illimi\Academics\Services;

use Codizium\Core\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;
use Illimi\Academics\Models\SchemeOfWork;

class StudyMaterialService
{
    public function forStudentClass(string $classId, User $actor, array $filters = []): Collection
    {
        $includeAll = (bool) ($filters['include_all'] ?? false);

        $schemeStatuses = $includeAll ? null : ['approved'];
        $planStatuses = $includeAll ? null : ['ready', 'completed'];

        $query = SchemeOfWork::query()
            ->with([
                'syllabus.subject',
                'academicYear',
                'academicTerm',
                'teacher',
                'classroom',
                'attachments',
                'lessonPlans' => function ($q) use ($planStatuses) {
                    $q->with(['teacher', 'attachments'])
                        ->when($planStatuses, fn ($qq) => $qq->whereIn('status', $planStatuses))
                        ->orderBy('date');
                },
            ])
            ->withCount('lessonPlans')
            ->where('class_id', $classId)
            ->when(!$includeAll && $schemeStatuses, fn ($q) => $q->whereIn('status', $schemeStatuses))
            ->when(!empty($filters['academic_year_id']), fn ($q) => $q->where('academic_year_id', $filters['academic_year_id']))
            ->when(!empty($filters['academic_term_id']), fn ($q) => $q->where('academic_term_id', $filters['academic_term_id']))
            ->when(!empty($filters['teacher_id']), fn ($q) => $q->where('teacher_id', $filters['teacher_id']))
            ->when(!empty($filters['syllabus_id']), fn ($q) => $q->where('syllabus_id', $filters['syllabus_id']))
            ->when(!empty($filters['subject_id']), fn ($q) => $q->whereHas('syllabus', fn ($s) => $s->where('subject_id', $filters['subject_id'])));

        return $query
            ->orderBy('academic_term_id')
            ->orderBy('week_number')
            ->get();
    }

    public function resolveClassIdForActor(User $actor, array $params = []): string
    {
        if ($actor->hasAnyRole(['student']) && class_exists(\Illimi\Students\Models\Student::class)) {
            $student = \Illimi\Students\Models\Student::query()
                ->where('user_id', $actor->id)
                ->first();
            if (!$student?->class_id) {
                throw ValidationException::withMessages(['class_id' => 'Student is not assigned to a class.']);
            }
            return (string) $student->class_id;
        }

        if ($actor->hasAnyRole(['parent']) && class_exists(\Illimi\Students\Models\Student::class)) {
            $studentId = (string) ($params['student_id'] ?? '');
            if ($studentId === '') {
                throw ValidationException::withMessages(['student_id' => 'student_id is required for parent study materials.']);
            }

            $student = \Illimi\Students\Models\Student::query()
                ->whereKey($studentId)
                ->whereHas('parents', fn ($q) => $q->where('users.id', $actor->id))
                ->first();

            if (!$student?->class_id) {
                throw ValidationException::withMessages(['student_id' => 'Student not found or not linked to this parent.']);
            }

            return (string) $student->class_id;
        }

        if ($actor->hasAnyRole(['admin', 'manager', 'principal', 'super-admin', 'teacher'])) {
            $classId = (string) ($params['class_id'] ?? '');
            if ($classId === '') {
                throw ValidationException::withMessages(['class_id' => 'class_id is required.']);
            }
            return $classId;
        }

        throw ValidationException::withMessages(['class_id' => 'You are not allowed to view study materials.']);
    }
}

