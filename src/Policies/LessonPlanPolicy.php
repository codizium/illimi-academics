<?php

namespace Illimi\Academics\Policies;

use Illimi\Academics\Models\LessonPlan;
use Illimi\Staff\Models\Staff;
use Illuminate\Auth\Access\HandlesAuthorization;

class LessonPlanPolicy
{
    use HandlesAuthorization;

    protected const STAFF_ROLES = ['admin', 'super-admin', 'organization-admin', 'principal', 'hod', 'teacher', 'staff'];

    public function viewAny($user): bool
    {
        return $user && method_exists($user, 'hasAnyRole') && $user->hasAnyRole(self::STAFF_ROLES);
    }

    public function view($user, LessonPlan $plan): bool
    {
        if (! $user) {
            return false;
        }

        if (method_exists($user, 'hasAnyRole') && $user->hasAnyRole(self::STAFF_ROLES)) {
            return true;
        }

        // Students can view published/approved lesson plans if exposed, but typically only staff view these.
        return $user->hasRole('student') && $plan->status === 'approved';
    }

    public function create($user): bool
    {
        return $user && method_exists($user, 'hasAnyRole')
            && $user->hasAnyRole(['admin', 'super-admin', 'organization-admin', 'principal', 'hod', 'teacher']);
    }

    public function update($user, LessonPlan $plan): bool
    {
        if (! $user || ! method_exists($user, 'hasAnyRole')) {
            return false;
        }

        if ($user->hasAnyRole(['admin', 'super-admin', 'organization-admin', 'principal', 'hod'])) {
            return true;
        }

        if ($user->hasRole('teacher')) {
            $staff = Staff::where('user_id', $user->id)->first();

            return $staff && $plan->teacher_id === $staff->id;
        }

        return false;
    }

    public function delete($user, LessonPlan $plan): bool
    {
        return $this->update($user, $plan);
    }
}
