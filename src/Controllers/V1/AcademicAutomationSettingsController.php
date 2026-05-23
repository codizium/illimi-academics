<?php

namespace Illimi\Academics\Controllers\V1;

use Codizium\Core\Controllers\BaseController;
use Codizium\Core\Helpers\CoreJsonResponse;
use Codizium\Core\Traits\SecureResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AcademicAutomationSettingsController extends BaseController
{
    use SecureResponse;

    // Artifact key prefix — all automation settings share this namespace
    private const P = 'academic_automation_';

    private const DEFAULTS = [
        'year_auto_end'       => false,
        'year_auto_start'     => false,
        'term_auto_end'       => false,
        'term_auto_start'     => false,
        'year_format'         => '{start}/{end}',        // e.g. 2026/2027
        'term_naming_style'   => 'ordinal',              // ordinal|numeric|semester|quarter|custom
        'term_custom_names'   => 'First Term,Second Term,Third Term',
        'terms_per_year'      => 3,
        'reminder_days'       => '14,7,3,1',             // CSV of days before end_date
    ];

    public function __construct(protected CoreJsonResponse $response) {}

    public function show(Request $request): JsonResponse
    {
        $org = function_exists('organization') ? organization() : null;

        if (! $org) {
            return $this->respondErrorWithSecurity('Organization context not found.', 400);
        }

        return response()->json(['data' => $this->readSettings($org)]);
    }

    public function update(Request $request): JsonResponse
    {
        $org = function_exists('organization') ? organization() : null;

        if (! $org) {
            return $this->respondErrorWithSecurity('Organization context not found.', 400);
        }

        $validated = $request->validate([
            'year_auto_end'     => ['sometimes', 'boolean'],
            'year_auto_start'   => ['sometimes', 'boolean'],
            'term_auto_end'     => ['sometimes', 'boolean'],
            'term_auto_start'   => ['sometimes', 'boolean'],
            'year_format'       => ['sometimes', 'string', 'max:100'],
            'term_naming_style' => ['sometimes', 'string', 'in:ordinal,numeric,semester,quarter,custom'],
            'term_custom_names' => ['sometimes', 'string', 'max:500'],
            'terms_per_year'    => ['sometimes', 'integer', 'min:1', 'max:6'],
            'reminder_days'     => ['sometimes', 'string', 'max:50'],
        ]);

        $typeMap = [
            'year_auto_end'     => 'boolean',
            'year_auto_start'   => 'boolean',
            'term_auto_end'     => 'boolean',
            'term_auto_start'   => 'boolean',
            'year_format'       => 'string',
            'term_naming_style' => 'string',
            'term_custom_names' => 'string',
            'terms_per_year'    => 'integer',
            'reminder_days'     => 'string',
        ];

        foreach ($validated as $key => $value) {
            $org->setArtifactValue(
                self::P . $key,
                $value,
                null,
                $typeMap[$key] ?? 'string',
            );
        }

        return response()->json(['data' => $this->readSettings($org)]);
    }

    // ── Helpers ───────────────────────────────────────────────────────────────

    private function readSettings($org): array
    {
        return [
            'year_auto_end'     => (bool)   $org->getArtifactValue(self::P . 'year_auto_end',     self::DEFAULTS['year_auto_end']),
            'year_auto_start'   => (bool)   $org->getArtifactValue(self::P . 'year_auto_start',   self::DEFAULTS['year_auto_start']),
            'term_auto_end'     => (bool)   $org->getArtifactValue(self::P . 'term_auto_end',     self::DEFAULTS['term_auto_end']),
            'term_auto_start'   => (bool)   $org->getArtifactValue(self::P . 'term_auto_start',   self::DEFAULTS['term_auto_start']),
            'year_format'       => (string) $org->getArtifactValue(self::P . 'year_format',       self::DEFAULTS['year_format']),
            'term_naming_style' => (string) $org->getArtifactValue(self::P . 'term_naming_style', self::DEFAULTS['term_naming_style']),
            'term_custom_names' => (string) $org->getArtifactValue(self::P . 'term_custom_names', self::DEFAULTS['term_custom_names']),
            'terms_per_year'    => (int)    $org->getArtifactValue(self::P . 'terms_per_year',    self::DEFAULTS['terms_per_year']),
            'reminder_days'     => (string) $org->getArtifactValue(self::P . 'reminder_days',     self::DEFAULTS['reminder_days']),
        ];
    }

    // ── Static helpers used by Jobs ───────────────────────────────────────────

    /**
     * Resolve the display name for an academic year given the org's format setting.
     * Tokens: {start} = start year, {end} = end year.
     * Example format "{start}/{end}" + start_date 2026 → "2026/2027"
     */
    public static function formatYearName(\DateTime|\Carbon\Carbon $startDate, \DateTime|\Carbon\Carbon $endDate, string $format): string
    {
        return str_replace(
            ['{start}', '{end}'],
            [$startDate->format('Y'), $endDate->format('Y')],
            $format
        );
    }

    /**
     * Return term names for a given style and count.
     */
    public static function termNames(string $style, int $count, string $customNames = ''): array
    {
        return match ($style) {
            'ordinal'  => array_slice(['First Term', 'Second Term', 'Third Term', 'Fourth Term', 'Fifth Term', 'Sixth Term'], 0, $count),
            'numeric'  => array_map(fn ($n) => "Term {$n}", range(1, $count)),
            'semester' => array_map(fn ($n) => "Semester {$n}", range(1, $count)),
            'quarter'  => array_map(fn ($n) => "Quarter {$n}", range(1, $count)),
            'custom'   => array_slice(
                array_map('trim', array_filter(explode(',', $customNames))),
                0, $count
            ),
            default    => array_map(fn ($n) => "Term {$n}", range(1, $count)),
        };
    }

    /**
     * Return the reminder days array for an org (parsed from the artifact CSV).
     */
    public static function reminderDaysForOrg($org): array
    {
        $raw = (string) $org->getArtifactValue(self::P . 'reminder_days', self::DEFAULTS['reminder_days']);
        return array_filter(
            array_map('intval', array_map('trim', explode(',', $raw)))
        );
    }
}
