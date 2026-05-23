<?php

namespace Illimi\Academics\Jobs;

use Illimi\Academics\Controllers\V1\AcademicAutomationSettingsController as Settings;
use Illimi\Academics\Models\AcademicYear;
use Illimi\Academics\Notifications\AcademicYearAutoEndedNotification;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class AutoEndAcademicYearJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function handle(): void
    {
        AcademicYear::query()
            ->where('status', 'active')
            ->where('end_date', '<', now())
            ->with('organization')
            ->get()
            ->each(function (AcademicYear $year) {
                $org = $year->organization;

                // Respect the per-org opt-in setting
                if (! $org || ! (bool) $org->getArtifactValue('academic_automation_year_auto_end', false)) {
                    return;
                }

                $year->update(['status' => 'ended']);

                Log::info('Academic year auto-ended', [
                    'organization_id' => $year->organization_id,
                    'year_id'         => $year->id,
                    'name'            => $year->name,
                ]);

                $this->adminUsers($year->organization_id)
                    ->each(fn ($admin) => $admin->notify(new AcademicYearAutoEndedNotification($year)));
            });
    }

    public function failed(\Throwable $e): void
    {
        Log::error('AutoEndAcademicYearJob failed', ['error' => $e->getMessage()]);
    }

    private function adminUsers(string $organizationId)
    {
        return \Codizium\Core\Models\User::query()
            ->where('organization_id', $organizationId)
            ->role(['admin', 'super-admin', 'principal'])
            ->get();
    }
}
