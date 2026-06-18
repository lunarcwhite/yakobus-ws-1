<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\MppTeacherAssignment;
use Illuminate\Auth\Access\HandlesAuthorization;

class MppTeacherAssignmentPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:MppTeacherAssignment');
    }

    public function view(AuthUser $authUser, MppTeacherAssignment $mppTeacherAssignment): bool
    {
        return $authUser->can('View:MppTeacherAssignment');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:MppTeacherAssignment');
    }

    public function update(AuthUser $authUser, MppTeacherAssignment $mppTeacherAssignment): bool
    {
        return $authUser->can('Update:MppTeacherAssignment');
    }

    public function delete(AuthUser $authUser, MppTeacherAssignment $mppTeacherAssignment): bool
    {
        return $authUser->can('Delete:MppTeacherAssignment');
    }

    public function restore(AuthUser $authUser, MppTeacherAssignment $mppTeacherAssignment): bool
    {
        return $authUser->can('Restore:MppTeacherAssignment');
    }

    public function forceDelete(AuthUser $authUser, MppTeacherAssignment $mppTeacherAssignment): bool
    {
        return $authUser->can('ForceDelete:MppTeacherAssignment');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:MppTeacherAssignment');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:MppTeacherAssignment');
    }

    public function replicate(AuthUser $authUser, MppTeacherAssignment $mppTeacherAssignment): bool
    {
        return $authUser->can('Replicate:MppTeacherAssignment');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:MppTeacherAssignment');
    }

}