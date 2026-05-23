<?php

namespace Illimi\Academics\Jobs;

use Illimi\Academics\Controllers\V1\AcademicAutomationSettingsController as Settings;
use Illimi\Academics\Models\AcademicYear;
use Illimi\Academics\Notifications\AcademicYearEndingNotification;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class AcademicYearReminderJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(public int $daysAhead = 7) {}

    public function handle(): void
    {
        $targetDate = now()->addDays($this->daysAhead)->toDateString();

        AcademicYear::query()
            ->where('status', 'active')
            ->whereDate('end_date', $targetDate)
            ->with('organization')
            ->get()
            ->each(function (AcademicYear $year) {
                $org = $year->organization;
                if (! $org) return;

                // Only send if this org has configured this day as a reminder day
                $configuredDays = Settings::reminderDaysForOrg($org);
                if (! in_array($this->daysAhead, $configuredDays, true)) {
                    return;
                }

                $cacheKey = "academic_year_reminder_{$year->id}_{$this->daysAhead}d_" . now()->toDateString();
                if (Cache::has($cacheKey)) return;

                $admins = $this->adminUsers($year->organization_id);
                if ($admins->isEmpty()) return;

                $admins->each(fn ($admin) => $admin->notify(
                    new AcademicYearEndingNotification($year, $this->daysAhead)
                ));

                Cache::put($cacheKey, true, now()->endOfDay());

                Log::info('Academic year ending reminder sent', [
                    'year_id'         => $year->id,
                    'name'            => $year->name,
                    'organization_id' => $year->organization_id,
                    'days_ahead'      => $this->daysAhead,
                ]);
            });
    }

    public function failed(\Throwable $e): void
    {
        Log::error('AcademicYearReminderJob failed', [
            'days_ahead' => $this->daysAhead,
            'error'      => $e->getMessage(),
        ]);
    }

    private function adminUsers(string $organizationId)
    {
        return \Codizium\Core\Models\User::query()
            ->where('organization_id', $organizationId)
            ->role(['admin', 'super-admin', 'principal'])
            ->get();
    }
}
