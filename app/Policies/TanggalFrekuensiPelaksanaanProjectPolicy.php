<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\TanggalFrekuensiPelaksanaanProject;
use Illuminate\Auth\Access\HandlesAuthorization;

class TanggalFrekuensiPelaksanaanProjectPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:TanggalFrekuensiPelaksanaanProject');
    }

    public function view(AuthUser $authUser, TanggalFrekuensiPelaksanaanProject $tanggalFrekuensiPelaksanaanProject): bool
    {
        return $authUser->can('View:TanggalFrekuensiPelaksanaanProject');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:TanggalFrekuensiPelaksanaanProject');
    }

    public function update(AuthUser $authUser, TanggalFrekuensiPelaksanaanProject $tanggalFrekuensiPelaksanaanProject): bool
    {
        if (in_array($tanggalFrekuensiPelaksanaanProject->status_perencanaan, [
            \App\Enums\StatusPerencanaan::SUBMITTED,
            \App\Enums\StatusPerencanaan::APPROVED
        ])) {
            return false;
        }

        return $authUser->can('Update:TanggalFrekuensiPelaksanaanProject');
    }

    public function delete(AuthUser $authUser, TanggalFrekuensiPelaksanaanProject $tanggalFrekuensiPelaksanaanProject): bool
    {
        return $authUser->can('Delete:TanggalFrekuensiPelaksanaanProject');
    }

    public function restore(AuthUser $authUser, TanggalFrekuensiPelaksanaanProject $tanggalFrekuensiPelaksanaanProject): bool
    {
        return $authUser->can('Restore:TanggalFrekuensiPelaksanaanProject');
    }

    public function forceDelete(AuthUser $authUser, TanggalFrekuensiPelaksanaanProject $tanggalFrekuensiPelaksanaanProject): bool
    {
        return $authUser->can('ForceDelete:TanggalFrekuensiPelaksanaanProject');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:TanggalFrekuensiPelaksanaanProject');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:TanggalFrekuensiPelaksanaanProject');
    }

    public function replicate(AuthUser $authUser, TanggalFrekuensiPelaksanaanProject $tanggalFrekuensiPelaksanaanProject): bool
    {
        return $authUser->can('Replicate:TanggalFrekuensiPelaksanaanProject');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:TanggalFrekuensiPelaksanaanProject');
    }

}