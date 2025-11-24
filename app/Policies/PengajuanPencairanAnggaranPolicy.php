<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\PengajuanPencairanAnggaran;
use Illuminate\Auth\Access\HandlesAuthorization;

class PengajuanPencairanAnggaranPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:PengajuanPencairanAnggaran');
    }

    public function view(AuthUser $authUser, PengajuanPencairanAnggaran $pengajuanPencairanAnggaran): bool
    {
        return $authUser->can('View:PengajuanPencairanAnggaran');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:PengajuanPencairanAnggaran');
    }

    public function update(AuthUser $authUser, PengajuanPencairanAnggaran $pengajuanPencairanAnggaran): bool
    {
        return $authUser->can('Update:PengajuanPencairanAnggaran');
    }

    public function delete(AuthUser $authUser, PengajuanPencairanAnggaran $pengajuanPencairanAnggaran): bool
    {
        return $authUser->can('Delete:PengajuanPencairanAnggaran');
    }

    public function restore(AuthUser $authUser, PengajuanPencairanAnggaran $pengajuanPencairanAnggaran): bool
    {
        return $authUser->can('Restore:PengajuanPencairanAnggaran');
    }

    public function forceDelete(AuthUser $authUser, PengajuanPencairanAnggaran $pengajuanPencairanAnggaran): bool
    {
        return $authUser->can('ForceDelete:PengajuanPencairanAnggaran');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:PengajuanPencairanAnggaran');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:PengajuanPencairanAnggaran');
    }

    public function replicate(AuthUser $authUser, PengajuanPencairanAnggaran $pengajuanPencairanAnggaran): bool
    {
        return $authUser->can('Replicate:PengajuanPencairanAnggaran');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:PengajuanPencairanAnggaran');
    }

}