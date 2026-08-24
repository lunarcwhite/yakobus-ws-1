<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\Defisit;
use Illuminate\Auth\Access\HandlesAuthorization;

class DefisitPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:Defisit');
    }

    public function view(AuthUser $authUser, Defisit $defisit): bool
    {
        return $authUser->can('View:Defisit');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:Defisit');
    }

    public function update(AuthUser $authUser, Defisit $defisit): bool
    {
        return $authUser->can('Update:Defisit');
    }

    public function delete(AuthUser $authUser, Defisit $defisit): bool
    {
        return $authUser->can('Delete:Defisit');
    }

    public function restore(AuthUser $authUser, Defisit $defisit): bool
    {
        return $authUser->can('Restore:Defisit');
    }

    public function forceDelete(AuthUser $authUser, Defisit $defisit): bool
    {
        return $authUser->can('ForceDelete:Defisit');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:Defisit');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:Defisit');
    }

    public function replicate(AuthUser $authUser, Defisit $defisit): bool
    {
        return $authUser->can('Replicate:Defisit');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:Defisit');
    }

}