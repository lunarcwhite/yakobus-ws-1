<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\PengajuanAnggaranTransfer;
use Illuminate\Auth\Access\HandlesAuthorization;

class PengajuanAnggaranTransferPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:PengajuanAnggaranTransfer');
    }

    public function view(AuthUser $authUser, PengajuanAnggaranTransfer $pengajuanAnggaranTransfer): bool
    {
        return $authUser->can('View:PengajuanAnggaranTransfer');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:PengajuanAnggaranTransfer');
    }

    public function update(AuthUser $authUser, PengajuanAnggaranTransfer $pengajuanAnggaranTransfer): bool
    {
        return $authUser->can('Update:PengajuanAnggaranTransfer');
    }

    public function delete(AuthUser $authUser, PengajuanAnggaranTransfer $pengajuanAnggaranTransfer): bool
    {
        return $authUser->can('Delete:PengajuanAnggaranTransfer');
    }

    public function restore(AuthUser $authUser, PengajuanAnggaranTransfer $pengajuanAnggaranTransfer): bool
    {
        return $authUser->can('Restore:PengajuanAnggaranTransfer');
    }

    public function forceDelete(AuthUser $authUser, PengajuanAnggaranTransfer $pengajuanAnggaranTransfer): bool
    {
        return $authUser->can('ForceDelete:PengajuanAnggaranTransfer');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:PengajuanAnggaranTransfer');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:PengajuanAnggaranTransfer');
    }

    public function replicate(AuthUser $authUser, PengajuanAnggaranTransfer $pengajuanAnggaranTransfer): bool
    {
        return $authUser->can('Replicate:PengajuanAnggaranTransfer');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:PengajuanAnggaranTransfer');
    }

}