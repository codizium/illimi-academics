<?php

namespace Illimi\Academics\Policies;

use Illimi\Academics\Models\SchemeOfWork;
use Illimi\Staff\Models\Staff;
use Illuminate\Auth\Access\HandlesAuthorization;

class SchemeOfWorkPolicy
{
    use HandlesAuthorization;

    protected const STAFF_ROLES = ['admin', 'super-admin', 'organization-admin', 'principal', 'hod', 'teacher', 'staff'];

    public function viewAny($user): bool
    {
        return $user && method_exists($user, 'hasAnyRole') && $user->hasAnyRole(self::STAFF_ROLES);
    }

    public function view($user, SchemeOfWork $scheme): bool
    {
        if (! $user) {
            return false;
        }

        if (method_exists($user, 'hasAnyRole') && $user->hasAnyRole(self::STAFF_ROLES)) {
            return true;
        }

        // Students can only view
        return $user->hasRole('student');
    }

    public function create($user): bool
    {
        return $user && method_exists($user, 'hasAnyRole')
            && $user->hasAnyRole(['admin', 'super-admin', 'organization-admin', 'principal', 'hod', 'teacher']);
    }

    public function update($user, SchemeOfWork $scheme): bool
    {
        // Teachers can update their own scheme of work, admins can update any.
        if (! $user || ! method_exists($user, 'hasAnyRole')) {
            return false;
        }

        if ($user->hasAnyRole(['admin', 'super-admin', 'organization-admin', 'principal', 'hod'])) {
            return true;
        }

        if ($user->hasRole('teacher')) {
            $staff = Staff::where('user_id', $user->id)->first();

            return $staff && $scheme->teacher_id === $staff->id;
        }

        return false;
    }

    public function delete($user, SchemeOfWork $scheme): bool
    {
        return $this->update($user, $scheme);
    }
}
