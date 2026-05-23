<?php

namespace Illimi\Academics\Jobs;

use Illimi\Academics\Models\AcademicYear;
use Illimi\Academics\Notifications\AcademicYearStartedNotification;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class AutoStartAcademicYearJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function handle(): void
    {
        AcademicYear::query()
            ->whereIn('status', ['pending', 'upcoming', 'draft'])
            ->where('start_date', '<=', now())
            ->where('end_date', '>', now())
            ->with('organization')
            ->get()
            ->each(function (AcademicYear $year) {
                $org = $year->organization;

                if (! $org || ! (bool) $org->getArtifactValue('academic_automation_year_auto_start', false)) {
                    return;
                }

                $year->update(['status' => 'active']);

                Log::info('Academic year auto-started', [
                    'organization_id' => $year->organization_id,
                    'year_id'         => $year->id,
                    'name'            => $year->name,
                ]);

                $this->adminUsers($year->organization_id)
                    ->each(fn ($admin) => $admin->notify(new AcademicYearStartedNotification($year)));
            });
    }

    public function failed(\Throwable $e): void
    {
        Log::error('AutoStartAcademicYearJob failed', ['error' => $e->getMessage()]);
    }

    private function adminUsers(string $organizationId)
    {
        return \Codizium\Core\Models\User::query()
            ->where('organization_id', $organizationId)
            ->role(['admin', 'super-admin', 'principal'])
            ->get();
    }
}
