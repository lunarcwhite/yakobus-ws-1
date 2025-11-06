<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\KepalaUnit;
use Illuminate\Auth\Access\HandlesAuthorization;

class KepalaUnitPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:KepalaUnit');
    }

    public function view(AuthUser $authUser, KepalaUnit $kepalaUnit): bool
    {
        return $authUser->can('View:KepalaUnit');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:KepalaUnit');
    }

    public function update(AuthUser $authUser, KepalaUnit $kepalaUnit): bool
    {
        return $authUser->can('Update:KepalaUnit');
    }

    public function delete(AuthUser $authUser, KepalaUnit $kepalaUnit): bool
    {
        return $authUser->can('Delete:KepalaUnit');
    }

    public function restore(AuthUser $authUser, KepalaUnit $kepalaUnit): bool
    {
        return $authUser->can('Restore:KepalaUnit');
    }

    public function forceDelete(AuthUser $authUser, KepalaUnit $kepalaUnit): bool
    {
        return $authUser->can('ForceDelete:KepalaUnit');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:KepalaUnit');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:KepalaUnit');
    }

    public function replicate(AuthUser $authUser, KepalaUnit $kepalaUnit): bool
    {
        return $authUser->can('Replicate:KepalaUnit');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:KepalaUnit');
    }

}