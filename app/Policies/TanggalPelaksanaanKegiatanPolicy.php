<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\TanggalPelaksanaanKegiatan;
use Illuminate\Auth\Access\HandlesAuthorization;

class TanggalPelaksanaanKegiatanPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:TanggalPelaksanaanKegiatan');
    }

    public function view(AuthUser $authUser, TanggalPelaksanaanKegiatan $tanggalPelaksanaanKegiatan): bool
    {
        return $authUser->can('View:TanggalPelaksanaanKegiatan');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:TanggalPelaksanaanKegiatan');
    }

    public function update(AuthUser $authUser, TanggalPelaksanaanKegiatan $tanggalPelaksanaanKegiatan): bool
    {
        return $authUser->can('Update:TanggalPelaksanaanKegiatan');
    }

    public function delete(AuthUser $authUser, TanggalPelaksanaanKegiatan $tanggalPelaksanaanKegiatan): bool
    {
        return $authUser->can('Delete:TanggalPelaksanaanKegiatan');
    }

    public function restore(AuthUser $authUser, TanggalPelaksanaanKegiatan $tanggalPelaksanaanKegiatan): bool
    {
        return $authUser->can('Restore:TanggalPelaksanaanKegiatan');
    }

    public function forceDelete(AuthUser $authUser, TanggalPelaksanaanKegiatan $tanggalPelaksanaanKegiatan): bool
    {
        return $authUser->can('ForceDelete:TanggalPelaksanaanKegiatan');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:TanggalPelaksanaanKegiatan');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:TanggalPelaksanaanKegiatan');
    }

    public function replicate(AuthUser $authUser, TanggalPelaksanaanKegiatan $tanggalPelaksanaanKegiatan): bool
    {
        return $authUser->can('Replicate:TanggalPelaksanaanKegiatan');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:TanggalPelaksanaanKegiatan');
    }

}