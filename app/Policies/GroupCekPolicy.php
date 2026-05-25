<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\GroupCek;
use Illuminate\Auth\Access\HandlesAuthorization;

class GroupCekPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:GroupCek');
    }

    public function view(AuthUser $authUser, GroupCek $groupCek): bool
    {
        return $authUser->can('View:GroupCek');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:GroupCek');
    }

    public function update(AuthUser $authUser, GroupCek $groupCek): bool
    {
        return $authUser->can('Update:GroupCek');
    }

    public function delete(AuthUser $authUser, GroupCek $groupCek): bool
    {
        return $authUser->can('Delete:GroupCek');
    }

    public function restore(AuthUser $authUser, GroupCek $groupCek): bool
    {
        return $authUser->can('Restore:GroupCek');
    }

    public function forceDelete(AuthUser $authUser, GroupCek $groupCek): bool
    {
        return $authUser->can('ForceDelete:GroupCek');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:GroupCek');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:GroupCek');
    }

    public function replicate(AuthUser $authUser, GroupCek $groupCek): bool
    {
        return $authUser->can('Replicate:GroupCek');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:GroupCek');
    }

}