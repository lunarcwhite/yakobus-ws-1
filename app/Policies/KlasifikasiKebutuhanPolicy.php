<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\KlasifikasiKebutuhan;
use Illuminate\Auth\Access\HandlesAuthorization;

class KlasifikasiKebutuhanPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:KlasifikasiKebutuhan');
    }

    public function view(AuthUser $authUser, KlasifikasiKebutuhan $klasifikasiKebutuhan): bool
    {
        return $authUser->can('View:KlasifikasiKebutuhan');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:KlasifikasiKebutuhan');
    }

    public function update(AuthUser $authUser, KlasifikasiKebutuhan $klasifikasiKebutuhan): bool
    {
        return $authUser->can('Update:KlasifikasiKebutuhan');
    }

    public function delete(AuthUser $authUser, KlasifikasiKebutuhan $klasifikasiKebutuhan): bool
    {
        return $authUser->can('Delete:KlasifikasiKebutuhan');
    }

    public function restore(AuthUser $authUser, KlasifikasiKebutuhan $klasifikasiKebutuhan): bool
    {
        return $authUser->can('Restore:KlasifikasiKebutuhan');
    }

    public function forceDelete(AuthUser $authUser, KlasifikasiKebutuhan $klasifikasiKebutuhan): bool
    {
        return $authUser->can('ForceDelete:KlasifikasiKebutuhan');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:KlasifikasiKebutuhan');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:KlasifikasiKebutuhan');
    }

    public function replicate(AuthUser $authUser, KlasifikasiKebutuhan $klasifikasiKebutuhan): bool
    {
        return $authUser->can('Replicate:KlasifikasiKebutuhan');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:KlasifikasiKebutuhan');
    }

}