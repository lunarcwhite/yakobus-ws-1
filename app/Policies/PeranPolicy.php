<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\Peran;
use Illuminate\Auth\Access\HandlesAuthorization;

class PeranPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:Peran');
    }

    public function view(AuthUser $authUser, Peran $peran): bool
    {
        return $authUser->can('View:Peran');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:Peran');
    }

    public function update(AuthUser $authUser, Peran $peran): bool
    {
        return $authUser->can('Update:Peran');
    }

    public function delete(AuthUser $authUser, Peran $peran): bool
    {
        return $authUser->can('Delete:Peran');
    }

    public function restore(AuthUser $authUser, Peran $peran): bool
    {
        return $authUser->can('Restore:Peran');
    }

    public function forceDelete(AuthUser $authUser, Peran $peran): bool
    {
        return $authUser->can('ForceDelete:Peran');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:Peran');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:Peran');
    }

    public function replicate(AuthUser $authUser, Peran $peran): bool
    {
        return $authUser->can('Replicate:Peran');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:Peran');
    }

}