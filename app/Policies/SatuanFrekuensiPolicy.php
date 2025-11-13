<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\SatuanFrekuensi;
use Illuminate\Auth\Access\HandlesAuthorization;

class SatuanFrekuensiPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:SatuanFrekuensi');
    }

    public function view(AuthUser $authUser, SatuanFrekuensi $satuanFrekuensi): bool
    {
        return $authUser->can('View:SatuanFrekuensi');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:SatuanFrekuensi');
    }

    public function update(AuthUser $authUser, SatuanFrekuensi $satuanFrekuensi): bool
    {
        return $authUser->can('Update:SatuanFrekuensi');
    }

    public function delete(AuthUser $authUser, SatuanFrekuensi $satuanFrekuensi): bool
    {
        return $authUser->can('Delete:SatuanFrekuensi');
    }

    public function restore(AuthUser $authUser, SatuanFrekuensi $satuanFrekuensi): bool
    {
        return $authUser->can('Restore:SatuanFrekuensi');
    }

    public function forceDelete(AuthUser $authUser, SatuanFrekuensi $satuanFrekuensi): bool
    {
        return $authUser->can('ForceDelete:SatuanFrekuensi');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:SatuanFrekuensi');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:SatuanFrekuensi');
    }

    public function replicate(AuthUser $authUser, SatuanFrekuensi $satuanFrekuensi): bool
    {
        return $authUser->can('Replicate:SatuanFrekuensi');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:SatuanFrekuensi');
    }

}