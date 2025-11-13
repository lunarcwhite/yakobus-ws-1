<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\SatuanVolume;
use Illuminate\Auth\Access\HandlesAuthorization;

class SatuanVolumePolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:SatuanVolume');
    }

    public function view(AuthUser $authUser, SatuanVolume $satuanVolume): bool
    {
        return $authUser->can('View:SatuanVolume');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:SatuanVolume');
    }

    public function update(AuthUser $authUser, SatuanVolume $satuanVolume): bool
    {
        return $authUser->can('Update:SatuanVolume');
    }

    public function delete(AuthUser $authUser, SatuanVolume $satuanVolume): bool
    {
        return $authUser->can('Delete:SatuanVolume');
    }

    public function restore(AuthUser $authUser, SatuanVolume $satuanVolume): bool
    {
        return $authUser->can('Restore:SatuanVolume');
    }

    public function forceDelete(AuthUser $authUser, SatuanVolume $satuanVolume): bool
    {
        return $authUser->can('ForceDelete:SatuanVolume');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:SatuanVolume');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:SatuanVolume');
    }

    public function replicate(AuthUser $authUser, SatuanVolume $satuanVolume): bool
    {
        return $authUser->can('Replicate:SatuanVolume');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:SatuanVolume');
    }

}