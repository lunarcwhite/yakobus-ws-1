<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\ApprovalLpj;
use Illuminate\Auth\Access\HandlesAuthorization;

class ApprovalLpjPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:ApprovalLpj');
    }

    public function view(AuthUser $authUser, ApprovalLpj $approvalLpj): bool
    {
        return $authUser->can('View:ApprovalLpj');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:ApprovalLpj');
    }

    public function update(AuthUser $authUser, ApprovalLpj $approvalLpj): bool
    {
        return $authUser->can('Update:ApprovalLpj');
    }

    public function delete(AuthUser $authUser, ApprovalLpj $approvalLpj): bool
    {
        return $authUser->can('Delete:ApprovalLpj');
    }

    public function restore(AuthUser $authUser, ApprovalLpj $approvalLpj): bool
    {
        return $authUser->can('Restore:ApprovalLpj');
    }

    public function forceDelete(AuthUser $authUser, ApprovalLpj $approvalLpj): bool
    {
        return $authUser->can('ForceDelete:ApprovalLpj');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:ApprovalLpj');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:ApprovalLpj');
    }

    public function replicate(AuthUser $authUser, ApprovalLpj $approvalLpj): bool
    {
        return $authUser->can('Replicate:ApprovalLpj');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:ApprovalLpj');
    }

}