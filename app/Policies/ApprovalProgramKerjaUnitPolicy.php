<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\ApprovalProgramKerjaUnit;
use Illuminate\Auth\Access\HandlesAuthorization;

class ApprovalProgramKerjaUnitPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:ApprovalProgramKerjaUnit');
    }

    public function view(AuthUser $authUser, ApprovalProgramKerjaUnit $approvalProgramKerjaUnit): bool
    {
        return $authUser->can('View:ApprovalProgramKerjaUnit');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:ApprovalProgramKerjaUnit');
    }

    public function update(AuthUser $authUser, ApprovalProgramKerjaUnit $approvalProgramKerjaUnit): bool
    {
        return $authUser->can('Update:ApprovalProgramKerjaUnit');
    }

    public function delete(AuthUser $authUser, ApprovalProgramKerjaUnit $approvalProgramKerjaUnit): bool
    {
        return $authUser->can('Delete:ApprovalProgramKerjaUnit');
    }

    public function restore(AuthUser $authUser, ApprovalProgramKerjaUnit $approvalProgramKerjaUnit): bool
    {
        return $authUser->can('Restore:ApprovalProgramKerjaUnit');
    }

    public function forceDelete(AuthUser $authUser, ApprovalProgramKerjaUnit $approvalProgramKerjaUnit): bool
    {
        return $authUser->can('ForceDelete:ApprovalProgramKerjaUnit');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:ApprovalProgramKerjaUnit');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:ApprovalProgramKerjaUnit');
    }

    public function replicate(AuthUser $authUser, ApprovalProgramKerjaUnit $approvalProgramKerjaUnit): bool
    {
        return $authUser->can('Replicate:ApprovalProgramKerjaUnit');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:ApprovalProgramKerjaUnit');
    }

}