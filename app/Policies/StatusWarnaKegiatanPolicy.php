<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\StatusWarnaKegiatan;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;

class StatusWarnaKegiatanPolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->hasRole('SUPER_ADMIN') || $authUser->can('ViewAny:StatusWarnaKegiatan');
    }

    public function view(AuthUser $authUser, StatusWarnaKegiatan $statusWarnaKegiatan): bool
    {
        return $authUser->hasRole('SUPER_ADMIN') || $authUser->can('View:StatusWarnaKegiatan');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->hasRole('SUPER_ADMIN') || $authUser->can('Create:StatusWarnaKegiatan');
    }

    public function update(AuthUser $authUser, StatusWarnaKegiatan $statusWarnaKegiatan): bool
    {
        return $authUser->hasRole('SUPER_ADMIN') || $authUser->can('Update:StatusWarnaKegiatan');
    }

    public function delete(AuthUser $authUser, StatusWarnaKegiatan $statusWarnaKegiatan): bool
    {
        return $authUser->hasRole('SUPER_ADMIN') || $authUser->can('Delete:StatusWarnaKegiatan');
    }

    public function restore(AuthUser $authUser, StatusWarnaKegiatan $statusWarnaKegiatan): bool
    {
        return $authUser->hasRole('SUPER_ADMIN') || $authUser->can('Restore:StatusWarnaKegiatan');
    }

    public function forceDelete(AuthUser $authUser, StatusWarnaKegiatan $statusWarnaKegiatan): bool
    {
        return $authUser->hasRole('SUPER_ADMIN') || $authUser->can('ForceDelete:StatusWarnaKegiatan');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->hasRole('SUPER_ADMIN') || $authUser->can('ForceDeleteAny:StatusWarnaKegiatan');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->hasRole('SUPER_ADMIN') || $authUser->can('RestoreAny:StatusWarnaKegiatan');
    }

    public function replicate(AuthUser $authUser, StatusWarnaKegiatan $statusWarnaKegiatan): bool
    {
        return $authUser->hasRole('SUPER_ADMIN') || $authUser->can('Replicate:StatusWarnaKegiatan');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->hasRole('SUPER_ADMIN') || $authUser->can('Reorder:StatusWarnaKegiatan');
    }
}
