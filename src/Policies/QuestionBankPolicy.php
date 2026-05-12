<?php

namespace Illimi\Academics\Policies;

use Illimi\Academics\Models\QuestionBank;
use Illuminate\Auth\Access\HandlesAuthorization;

class QuestionBankPolicy
{
    use HandlesAuthorization;

    protected const STAFF_ROLES = ['admin', 'super-admin', 'organization-admin', 'principal', 'hod', 'teacher', 'staff'];

    public function viewAny($user): bool
    {
        return $user && method_exists($user, 'hasAnyRole') && $user->hasAnyRole(self::STAFF_ROLES);
    }

    public function view($user, QuestionBank $questionBank): bool
    {
        return $user && method_exists($user, 'hasAnyRole') && $user->hasAnyRole(self::STAFF_ROLES);
    }

    public function create($user): bool
    {
        return $user && method_exists($user, 'hasAnyRole')
            && $user->hasAnyRole(['teacher', 'principal', 'admin', 'hod', 'super-admin']);
    }

    public function update($user, QuestionBank $questionBank): bool
    {
        return $user && method_exists($user, 'hasAnyRole')
            && $user->hasAnyRole(['teacher', 'principal', 'admin', 'hod', 'super-admin']);
    }

    public function delete($user, QuestionBank $questionBank): bool
    {
        return $user && method_exists($user, 'hasAnyRole')
            && $user->hasAnyRole(['principal', 'admin', 'hod', 'super-admin']);
    }
}
