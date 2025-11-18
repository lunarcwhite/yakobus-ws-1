<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\PengajuanHonor;
use Illuminate\Auth\Access\HandlesAuthorization;

class PengajuanHonorPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:PengajuanHonor');
    }

    public function view(AuthUser $authUser, PengajuanHonor $pengajuanHonor): bool
    {
        return $authUser->can('View:PengajuanHonor');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:PengajuanHonor');
    }

    public function update(AuthUser $authUser, PengajuanHonor $pengajuanHonor): bool
    {
        return $authUser->can('Update:PengajuanHonor');
    }

    public function delete(AuthUser $authUser, PengajuanHonor $pengajuanHonor): bool
    {
        return $authUser->can('Delete:PengajuanHonor');
    }

    public function restore(AuthUser $authUser, PengajuanHonor $pengajuanHonor): bool
    {
        return $authUser->can('Restore:PengajuanHonor');
    }

    public function forceDelete(AuthUser $authUser, PengajuanHonor $pengajuanHonor): bool
    {
        return $authUser->can('ForceDelete:PengajuanHonor');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:PengajuanHonor');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:PengajuanHonor');
    }

    public function replicate(AuthUser $authUser, PengajuanHonor $pengajuanHonor): bool
    {
        return $authUser->can('Replicate:PengajuanHonor');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:PengajuanHonor');
    }

}