<?php

namespace Illimi\Academics\Policies;

use Illimi\Academics\Models\Subject;
use Illuminate\Auth\Access\HandlesAuthorization;

class SubjectPolicy
{
    use HandlesAuthorization;

    protected const STAFF_ROLES = ['admin', 'super-admin', 'organization-admin', 'principal', 'hod', 'teacher', 'staff'];

    public function viewAny($user): bool
    {
        return $user && method_exists($user, 'hasAnyRole') && $user->hasAnyRole(self::STAFF_ROLES);
    }

    public function view($user, Subject $subject): bool
    {
        if (!$user) {
            return false;
        }

        if (method_exists($user, 'hasAnyRole') && $user->hasAnyRole(self::STAFF_ROLES)) {
            return true;
        }

        // Students can view subjects they are enrolled in
        if ($user->hasRole('student')) {
            return $subject->classes()->where('id', $user->student?->class_id)->exists();
        }

        return false;
    }

    public function create($user): bool
    {
        return $user && method_exists($user, 'hasAnyRole')
            && $user->hasAnyRole(['admin', 'super-admin', 'organization-admin', 'principal']);
    }

    public function update($user, Subject $subject): bool
    {
        return $this->create($user);
    }

    public function delete($user, Subject $subject): bool
    {
        return $this->create($user);
    }
}
