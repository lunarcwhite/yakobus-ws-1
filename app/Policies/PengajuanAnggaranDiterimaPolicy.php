<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\PengajuanAnggaranDiterima;
use Illuminate\Auth\Access\HandlesAuthorization;

class PengajuanAnggaranDiterimaPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:PengajuanAnggaranDiterima');
    }

    public function view(AuthUser $authUser, PengajuanAnggaranDiterima $pengajuanAnggaranDiterima): bool
    {
        return $authUser->can('View:PengajuanAnggaranDiterima');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:PengajuanAnggaranDiterima');
    }

    public function update(AuthUser $authUser, PengajuanAnggaranDiterima $pengajuanAnggaranDiterima): bool
    {
        return $authUser->can('Update:PengajuanAnggaranDiterima');
    }

    public function delete(AuthUser $authUser, PengajuanAnggaranDiterima $pengajuanAnggaranDiterima): bool
    {
        return $authUser->can('Delete:PengajuanAnggaranDiterima');
    }

    public function restore(AuthUser $authUser, PengajuanAnggaranDiterima $pengajuanAnggaranDiterima): bool
    {
        return $authUser->can('Restore:PengajuanAnggaranDiterima');
    }

    public function forceDelete(AuthUser $authUser, PengajuanAnggaranDiterima $pengajuanAnggaranDiterima): bool
    {
        return $authUser->can('ForceDelete:PengajuanAnggaranDiterima');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:PengajuanAnggaranDiterima');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:PengajuanAnggaranDiterima');
    }

    public function replicate(AuthUser $authUser, PengajuanAnggaranDiterima $pengajuanAnggaranDiterima): bool
    {
        return $authUser->can('Replicate:PengajuanAnggaranDiterima');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:PengajuanAnggaranDiterima');
    }

}