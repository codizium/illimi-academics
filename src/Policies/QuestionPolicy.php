<?php

namespace Illimi\Academics\Policies;

use Illimi\Academics\Models\Question;
use Illuminate\Auth\Access\HandlesAuthorization;

class QuestionPolicy
{
    use HandlesAuthorization;

    protected const STAFF_ROLES = ['admin', 'super-admin', 'organization-admin', 'principal', 'hod', 'teacher', 'staff'];

    public function viewAny($user): bool
    {
        return $user && method_exists($user, 'hasAnyRole') && $user->hasAnyRole(self::STAFF_ROLES);
    }

    public function view($user, Question $question): bool
    {
        return $this->viewAny($user);
    }

    public function create($user): bool
    {
        return $user && method_exists($user, 'hasAnyRole')
            && $user->hasAnyRole(['teacher', 'principal', 'admin', 'hod', 'super-admin']);
    }

    public function update($user, Question $question): bool
    {
        return $this->create($user);
    }

    public function delete($user, Question $question): bool
    {
        return $this->create($user);
    }
}
