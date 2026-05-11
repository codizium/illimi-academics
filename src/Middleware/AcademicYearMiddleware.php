<?php

namespace Illimi\Academics\Middleware;

use Closure;
use Codizium\Core\Models\Organization;
use Illimi\Academics\Models\AcademicTerm;
use Illimi\Academics\Models\AcademicYear;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\View;

class AcademicYearMiddleware
{
    /**
     * Only enforce an active academic year on routes that truly depend on it.
     * Pages like `/home`, academic year setup, or term setup should remain accessible.
     */
    protected array $scopedRoutePatterns = [
        'academics.gradebook.*',
        'academics.results.*',
        'academics.exams.*',
        'academics.appeals.*',
        'academics.transcripts.*',
        'v1.academics.gradebook.*',
        'v1.academics.results.*',
        'v1.academics.exams.*',
        'v1.academics.exam_attempts.*',
        'v1.academics.appeals.*',
        'v1.academics.transcripts.*',
    ];

    public function __construct(private Organization $organization) {}

    public function handle(Request $request, Closure $next)
    {
        // if (!$request->routeIs($this->scopedRoutePatterns)) {
        //     return $next($request);
        // }

        // dd($request->route()->getName(), $this->scopedRoutePatterns);

        $mainHost = parse_url(config('app.url'), PHP_URL_HOST);
        $currentHost = $request->getHost();

        // Bypass for main SaaS domain since it doesn't have an organization or academic years
        if ($currentHost === $mainHost) {
            return $next($request);
        }

        $orgID = $this->organization?->id ?? null;
        if (! $orgID) {
            abort(401, 'Unauthorized request');
        }

        if (! user()) {
            return $next($request);
        }

        $requestedAcademicYearId = $request->query('academic_year_id') ?: $request->input('academic_year_id');
        $requestedAcademicTermId = $request->query('academic_term_id') ?: $request->input('academic_term_id');

        $AcadYear = null;

        if ($requestedAcademicYearId) {
            $AcadYear = AcademicYear::query()
                ->where('organization_id', $orgID)
                ->whereKey($requestedAcademicYearId)
                ->first();
        }

        if (! $AcadYear) {
            $AcadYear = Session::get('academic_year');

            if ($AcadYear instanceof AcademicYear) {
                // Ensure session year still belongs to this org.
                if ((string) $AcadYear->organization_id !== (string) $orgID) {
                    $AcadYear = null;
                }
            } else {
                $AcadYear = null;
            }
        }

        if (! $AcadYear) {
            $AcadYear = AcademicYear::query()
                ->where('organization_id', $orgID)
                ->where('status', 'active')
                ->orderByDesc('start_date')
                ->first();
        }

        if (! $AcadYear) {
            // abort(404, 'No active academic year found');

        } elseif ($AcadYear) {
            app()->instance(AcademicYear::class, $AcadYear);
            $request->merge(['academic_year_id' => $AcadYear->id]);
            Session::put('academic_year', $AcadYear);

            $term = null;

            if ($requestedAcademicTermId) {
                $term = AcademicTerm::query()
                    ->where('organization_id', $orgID)
                    ->where('academic_year_id', $AcadYear->id)
                    ->whereKey($requestedAcademicTermId)
                    ->first();
            }

            if (! $term) {
                $term = Session::get('academic_term');

                if ($term instanceof AcademicTerm) {
                    // Ensure session term still belongs to this org + year.
                    if (
                        (string) $term->organization_id !== (string) $orgID ||
                        (string) $term->academic_year_id !== (string) $AcadYear->id
                    ) {
                        $term = null;
                    }
                } else {
                    $term = null;
                }
            }

            if (! $term) {
                $term = AcademicTerm::query()
                    ->where('organization_id', $orgID)
                    ->where('academic_year_id', $AcadYear->id)
                    ->where('status', 'active')
                    ->orderByDesc('start_date')
                    ->first();
            }

            if ($term) {
                app()->instance(AcademicTerm::class, $term);
                $request->merge(['academic_term_id' => $term->id]);
                Session::put('academic_term', $term);
            }

            View::share('academic_year', $AcadYear);
            View::share('academic_term', $term);
        }

        View::share('years', AcademicYear::query()->where('organization_id', $orgID)->orderByDesc('start_date')->get());
        View::share('terms', AcademicTerm::query()
            ->where('organization_id', $orgID)
            ->when($AcadYear?->id, fn ($query) => $query->where('academic_year_id', $AcadYear->id))
            ->orderBy('start_date')
            ->get());

        return $next($request);
    }
}
