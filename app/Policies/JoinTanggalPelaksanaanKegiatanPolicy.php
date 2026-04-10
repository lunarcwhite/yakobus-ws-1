<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\JoinTanggalPelaksanaanKegiatan;
use Illuminate\Auth\Access\HandlesAuthorization;

class JoinTanggalPelaksanaanKegiatanPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:JoinTanggalPelaksanaanKegiatan');
    }

    public function view(AuthUser $authUser, JoinTanggalPelaksanaanKegiatan $joinTanggalPelaksanaanKegiatan): bool
    {
        return $authUser->can('View:JoinTanggalPelaksanaanKegiatan');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:JoinTanggalPelaksanaanKegiatan');
    }

    public function update(AuthUser $authUser, JoinTanggalPelaksanaanKegiatan $joinTanggalPelaksanaanKegiatan): bool
    {
        return $authUser->can('Update:JoinTanggalPelaksanaanKegiatan');
    }

    public function delete(AuthUser $authUser, JoinTanggalPelaksanaanKegiatan $joinTanggalPelaksanaanKegiatan): bool
    {
        return $authUser->can('Delete:JoinTanggalPelaksanaanKegiatan');
    }

    public function restore(AuthUser $authUser, JoinTanggalPelaksanaanKegiatan $joinTanggalPelaksanaanKegiatan): bool
    {
        return $authUser->can('Restore:JoinTanggalPelaksanaanKegiatan');
    }

    public function forceDelete(AuthUser $authUser, JoinTanggalPelaksanaanKegiatan $joinTanggalPelaksanaanKegiatan): bool
    {
        return $authUser->can('ForceDelete:JoinTanggalPelaksanaanKegiatan');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:JoinTanggalPelaksanaanKegiatan');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:JoinTanggalPelaksanaanKegiatan');
    }

    public function replicate(AuthUser $authUser, JoinTanggalPelaksanaanKegiatan $joinTanggalPelaksanaanKegiatan): bool
    {
        return $authUser->can('Replicate:JoinTanggalPelaksanaanKegiatan');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:JoinTanggalPelaksanaanKegiatan');
    }

}