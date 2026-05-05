<?php

namespace Illimi\Academics\Policies;

use Illimi\Academics\Models\Syllabus;
use Illuminate\Auth\Access\HandlesAuthorization;

class SyllabusPolicy
{
    use HandlesAuthorization;

    protected const STAFF_ROLES = ['admin', 'super-admin', 'organization-admin', 'principal', 'hod', 'teacher', 'staff'];

    public function viewAny($user): bool
    {
        return $user && method_exists($user, 'hasAnyRole') && $user->hasAnyRole(self::STAFF_ROLES);
    }

    public function view($user, Syllabus $syllabus): bool
    {
        if (!$user) {
            return false;
        }
        
        if (method_exists($user, 'hasAnyRole') && $user->hasAnyRole(self::STAFF_ROLES)) {
            return true;
        }
        
        // Students can only view published syllabi
        if ($user->hasRole('student')) {
            return (bool) $syllabus->is_published;
        }
        
        return false;
    }

    public function create($user): bool
    {
        return $user && method_exists($user, 'hasAnyRole')
            && $user->hasAnyRole(['admin', 'super-admin', 'organization-admin', 'principal', 'hod']);
    }

    public function update($user, Syllabus $syllabus): bool
    {
        return $this->create($user);
    }

    public function delete($user, Syllabus $syllabus): bool
    {
        return $this->create($user);
    }
}
