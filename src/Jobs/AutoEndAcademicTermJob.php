<?php

namespace Illimi\Academics\Jobs;

use Illimi\Academics\Models\AcademicTerm;
use Illimi\Academics\Notifications\AcademicTermAutoEndedNotification;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class AutoEndAcademicTermJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function handle(): void
    {
        AcademicTerm::query()
            ->where('status', 'active')
            ->where('end_date', '<', now())
            ->with(['academicYear', 'organization'])
            ->get()
            ->each(function (AcademicTerm $term) {
                $org = $term->organization;

                if (! $org || ! (bool) $org->getArtifactValue('academic_automation_term_auto_end', false)) {
                    return;
                }

                $term->update(['status' => 'ended']);

                Log::info('Academic term auto-ended', [
                    'organization_id' => $term->organization_id,
                    'term_id'         => $term->id,
                    'name'            => $term->name,
                ]);

                $this->adminUsers($term->organization_id)
                    ->each(fn ($admin) => $admin->notify(new AcademicTermAutoEndedNotification($term)));
            });
    }

    public function failed(\Throwable $e): void
    {
        Log::error('AutoEndAcademicTermJob failed', ['error' => $e->getMessage()]);
    }

    private function adminUsers(string $organizationId)
    {
        return \Codizium\Core\Models\User::query()
            ->where('organization_id', $organizationId)
            ->role(['admin', 'super-admin', 'principal'])
            ->get();
    }
}
