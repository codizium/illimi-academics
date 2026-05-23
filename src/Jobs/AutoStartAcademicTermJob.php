<?php

namespace Illimi\Academics\Jobs;

use Illimi\Academics\Models\AcademicTerm;
use Illimi\Academics\Notifications\AcademicTermStartedNotification;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class AutoStartAcademicTermJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function handle(): void
    {
        AcademicTerm::query()
            ->whereIn('status', ['pending', 'upcoming', 'draft'])
            ->where('start_date', '<=', now())
            ->where('end_date', '>', now())
            ->with(['academicYear', 'organization'])
            ->get()
            ->each(function (AcademicTerm $term) {
                $org = $term->organization;

                if (! $org || ! (bool) $org->getArtifactValue('academic_automation_term_auto_start', false)) {
                    return;
                }

                $term->update(['status' => 'active']);

                Log::info('Academic term auto-started', [
                    'organization_id' => $term->organization_id,
                    'term_id'         => $term->id,
                    'name'            => $term->name,
                ]);

                $this->adminUsers($term->organization_id)
                    ->each(fn ($admin) => $admin->notify(new AcademicTermStartedNotification($term)));
            });
    }

    public function failed(\Throwable $e): void
    {
        Log::error('AutoStartAcademicTermJob failed', ['error' => $e->getMessage()]);
    }

    private function adminUsers(string $organizationId)
    {
        return \Codizium\Core\Models\User::query()
            ->where('organization_id', $organizationId)
            ->role(['admin', 'super-admin', 'principal'])
            ->get();
    }
}
