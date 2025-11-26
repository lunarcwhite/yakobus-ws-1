<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\PengajuanAnggaranDiambil;
use Illuminate\Auth\Access\HandlesAuthorization;

class PengajuanAnggaranDiambilPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:PengajuanAnggaranDiambil');
    }

    public function view(AuthUser $authUser, PengajuanAnggaranDiambil $pengajuanAnggaranDiambil): bool
    {
        return $authUser->can('View:PengajuanAnggaranDiambil');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:PengajuanAnggaranDiambil');
    }

    public function update(AuthUser $authUser, PengajuanAnggaranDiambil $pengajuanAnggaranDiambil): bool
    {
        return $authUser->can('Update:PengajuanAnggaranDiambil');
    }

    public function delete(AuthUser $authUser, PengajuanAnggaranDiambil $pengajuanAnggaranDiambil): bool
    {
        return $authUser->can('Delete:PengajuanAnggaranDiambil');
    }

    public function restore(AuthUser $authUser, PengajuanAnggaranDiambil $pengajuanAnggaranDiambil): bool
    {
        return $authUser->can('Restore:PengajuanAnggaranDiambil');
    }

    public function forceDelete(AuthUser $authUser, PengajuanAnggaranDiambil $pengajuanAnggaranDiambil): bool
    {
        return $authUser->can('ForceDelete:PengajuanAnggaranDiambil');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:PengajuanAnggaranDiambil');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:PengajuanAnggaranDiambil');
    }

    public function replicate(AuthUser $authUser, PengajuanAnggaranDiambil $pengajuanAnggaranDiambil): bool
    {
        return $authUser->can('Replicate:PengajuanAnggaranDiambil');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:PengajuanAnggaranDiambil');
    }

}