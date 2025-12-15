<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\TanggalTerakhirApprovalPlh;
use Illuminate\Auth\Access\HandlesAuthorization;

class TanggalTerakhirApprovalPlhPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:TanggalTerakhirApprovalPlh');
    }

    public function view(AuthUser $authUser, TanggalTerakhirApprovalPlh $tanggalTerakhirApprovalPlh): bool
    {
        return $authUser->can('View:TanggalTerakhirApprovalPlh');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:TanggalTerakhirApprovalPlh');
    }

    public function update(AuthUser $authUser, TanggalTerakhirApprovalPlh $tanggalTerakhirApprovalPlh): bool
    {
        return $authUser->can('Update:TanggalTerakhirApprovalPlh');
    }

    public function delete(AuthUser $authUser, TanggalTerakhirApprovalPlh $tanggalTerakhirApprovalPlh): bool
    {
        return $authUser->can('Delete:TanggalTerakhirApprovalPlh');
    }

    public function restore(AuthUser $authUser, TanggalTerakhirApprovalPlh $tanggalTerakhirApprovalPlh): bool
    {
        return $authUser->can('Restore:TanggalTerakhirApprovalPlh');
    }

    public function forceDelete(AuthUser $authUser, TanggalTerakhirApprovalPlh $tanggalTerakhirApprovalPlh): bool
    {
        return $authUser->can('ForceDelete:TanggalTerakhirApprovalPlh');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:TanggalTerakhirApprovalPlh');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:TanggalTerakhirApprovalPlh');
    }

    public function replicate(AuthUser $authUser, TanggalTerakhirApprovalPlh $tanggalTerakhirApprovalPlh): bool
    {
        return $authUser->can('Replicate:TanggalTerakhirApprovalPlh');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:TanggalTerakhirApprovalPlh');
    }

}