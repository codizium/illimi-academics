<?php

namespace Illimi\Academics\Jobs;

use Illimi\Academics\Controllers\V1\AcademicAutomationSettingsController as Settings;
use Illimi\Academics\Models\AcademicTerm;
use Illimi\Academics\Notifications\AcademicTermEndingNotification;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class AcademicTermReminderJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(public int $daysAhead = 7) {}

    public function handle(): void
    {
        $targetDate = now()->addDays($this->daysAhead)->toDateString();

        AcademicTerm::query()
            ->where('status', 'active')
            ->whereDate('end_date', $targetDate)
            ->with(['academicYear', 'organization'])
            ->get()
            ->each(function (AcademicTerm $term) {
                $org = $term->organization;
                if (! $org) return;

                $configuredDays = Settings::reminderDaysForOrg($org);
                if (! in_array($this->daysAhead, $configuredDays, true)) {
                    return;
                }

                $cacheKey = "academic_term_reminder_{$term->id}_{$this->daysAhead}d_" . now()->toDateString();
                if (Cache::has($cacheKey)) return;

                $admins = $this->adminUsers($term->organization_id);
                if ($admins->isEmpty()) return;

                $admins->each(fn ($admin) => $admin->notify(
                    new AcademicTermEndingNotification($term, $this->daysAhead)
                ));

                Cache::put($cacheKey, true, now()->endOfDay());

                Log::info('Academic term ending reminder sent', [
                    'term_id'         => $term->id,
                    'name'            => $term->name,
                    'organization_id' => $term->organization_id,
                    'days_ahead'      => $this->daysAhead,
                ]);
            });
    }

    public function failed(\Throwable $e): void
    {
        Log::error('AcademicTermReminderJob failed', [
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
