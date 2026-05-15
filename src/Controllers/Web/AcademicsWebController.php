<?php

namespace Illimi\Academics\Controllers\Web;

use Illimi\Staff\Models\Staff;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illimi\Academics\Models\AcademicTerm;
use Illimi\Academics\Models\AcademicYear;

abstract class AcademicsWebController
{
    protected function organizationId(): ?string
    {
        return optional(function_exists('organization') ? organization() : null)->id
            ?? auth()->user()?->organization_id;
    }

    protected function queryFor(string $modelClass): Builder
    {
        $query = $modelClass::query();

        if (method_exists($modelClass, 'scopeTeacher')) {
            $query->teacher();
        } elseif (method_exists($modelClass, 'scopeStudent')) {
            $query->student();
        } elseif (method_exists($modelClass, 'scopeParent')) {
            $query->parent();
        }

        return $query->when(
            $this->organizationId(),
            fn (Builder $query, string $organizationId) => $query->where('organization_id', $organizationId)
        );
    }

    protected function findForEdit(Request $request, string $modelClass, array $with = []): ?Model
    {
        $id = $request->query('id');

        if (! $id) {
            return null;
        }

        return $this->queryFor($modelClass)->with($with)->find($id);
    }

    protected function isAdmin(): bool
    {
        return auth()->user()?->hasRole('admin') || auth()->user()?->hasRole('super-admin') || auth()->user()?->hasRole('organization-admin');
    }

    protected function isTeacher(): bool
    {
        return auth()->user()?->hasRole('teacher');
    }

    protected function staffId(): ?string
    {
        return Staff::where('user_id', auth()->id())->first()?->id;
    }

    protected function selectedAcademicYearId(): ?string
    {
        return request('academic_year_id')
            ?: session('academic_context.academic_year_id');
    }

    protected function selectedAcademicTermId(): ?string
    {
        return request('academic_term_id')
            ?: session('academic_context.academic_term_id');
    }

    protected function selectedAcademicPeriod(): array
    {
        $academicYears = $this->queryFor(AcademicYear::class)
            ->orderByDesc('start_date')
            ->orderBy('name')
            ->get(['id', 'name', 'status']);

        $academicTerms = $this->queryFor(AcademicTerm::class)
            ->orderBy('start_date')
            ->orderBy('name')
            ->get(['id', 'name', 'status', 'academic_year_id']);

        $selectedAcademicYearId = $this->selectedAcademicYearId()
            ?: $academicYears->firstWhere('status', 'active')?->id
            ?: $academicYears->first()?->id;

        $termsForYear = $academicTerms
            ->filter(fn (AcademicTerm $term) => ! $selectedAcademicYearId || $term->academic_year_id === $selectedAcademicYearId)
            ->values();

        $selectedAcademicTermId = $this->selectedAcademicTermId()
            ?: $termsForYear->firstWhere('status', 'active')?->id
            ?: $termsForYear->first()?->id;

        if ($selectedAcademicTermId && ! $termsForYear->contains(fn (AcademicTerm $term) => $term->id === $selectedAcademicTermId)) {
            $selectedAcademicTermId = $termsForYear->firstWhere('status', 'active')?->id ?: $termsForYear->first()?->id;
        }

        return [
            'academicYears' => $academicYears,
            'academicTerms' => $academicTerms,
            'termsForYear' => $termsForYear,
            'selectedAcademicYearId' => $selectedAcademicYearId,
            'selectedAcademicTermId' => $selectedAcademicTermId,
        ];
    }
}
