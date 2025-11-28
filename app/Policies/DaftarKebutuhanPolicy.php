<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\DaftarKebutuhan;
use Illuminate\Auth\Access\HandlesAuthorization;

class DaftarKebutuhanPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:DaftarKebutuhan');
    }

    public function view(AuthUser $authUser, DaftarKebutuhan $daftarKebutuhan): bool
    {
        return $authUser->can('View:DaftarKebutuhan');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:DaftarKebutuhan');
    }

    public function update(AuthUser $authUser, DaftarKebutuhan $daftarKebutuhan): bool
    {
        return $authUser->can('Update:DaftarKebutuhan');
    }

    public function delete(AuthUser $authUser, DaftarKebutuhan $daftarKebutuhan): bool
    {
        return $authUser->can('Delete:DaftarKebutuhan');
    }

    public function restore(AuthUser $authUser, DaftarKebutuhan $daftarKebutuhan): bool
    {
        return $authUser->can('Restore:DaftarKebutuhan');
    }

    public function forceDelete(AuthUser $authUser, DaftarKebutuhan $daftarKebutuhan): bool
    {
        return $authUser->can('ForceDelete:DaftarKebutuhan');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:DaftarKebutuhan');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:DaftarKebutuhan');
    }

    public function replicate(AuthUser $authUser, DaftarKebutuhan $daftarKebutuhan): bool
    {
        return $authUser->can('Replicate:DaftarKebutuhan');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:DaftarKebutuhan');
    }

}