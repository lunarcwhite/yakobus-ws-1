<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\ProkerIsEkskur;
use Illuminate\Auth\Access\HandlesAuthorization;

class ProkerIsEkskurPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:ProkerIsEkskur');
    }

    public function view(AuthUser $authUser, ProkerIsEkskur $prokerIsEkskur): bool
    {
        return $authUser->can('View:ProkerIsEkskur');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:ProkerIsEkskur');
    }

    public function update(AuthUser $authUser, ProkerIsEkskur $prokerIsEkskur): bool
    {
        return $authUser->can('Update:ProkerIsEkskur');
    }

    public function delete(AuthUser $authUser, ProkerIsEkskur $prokerIsEkskur): bool
    {
        return $authUser->can('Delete:ProkerIsEkskur');
    }

    public function restore(AuthUser $authUser, ProkerIsEkskur $prokerIsEkskur): bool
    {
        return $authUser->can('Restore:ProkerIsEkskur');
    }

    public function forceDelete(AuthUser $authUser, ProkerIsEkskur $prokerIsEkskur): bool
    {
        return $authUser->can('ForceDelete:ProkerIsEkskur');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:ProkerIsEkskur');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:ProkerIsEkskur');
    }

    public function replicate(AuthUser $authUser, ProkerIsEkskur $prokerIsEkskur): bool
    {
        return $authUser->can('Replicate:ProkerIsEkskur');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:ProkerIsEkskur');
    }

}