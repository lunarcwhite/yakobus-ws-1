<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\ApprovalProposal;
use Illuminate\Auth\Access\HandlesAuthorization;

class ApprovalProposalPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:ApprovalProposal');
    }

    public function view(AuthUser $authUser, ApprovalProposal $approvalProposal): bool
    {
        return $authUser->can('View:ApprovalProposal');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:ApprovalProposal');
    }

    public function update(AuthUser $authUser, ApprovalProposal $approvalProposal): bool
    {
        return $authUser->can('Update:ApprovalProposal');
    }

    public function delete(AuthUser $authUser, ApprovalProposal $approvalProposal): bool
    {
        return $authUser->can('Delete:ApprovalProposal');
    }

    public function restore(AuthUser $authUser, ApprovalProposal $approvalProposal): bool
    {
        return $authUser->can('Restore:ApprovalProposal');
    }

    public function forceDelete(AuthUser $authUser, ApprovalProposal $approvalProposal): bool
    {
        return $authUser->can('ForceDelete:ApprovalProposal');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:ApprovalProposal');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:ApprovalProposal');
    }

    public function replicate(AuthUser $authUser, ApprovalProposal $approvalProposal): bool
    {
        return $authUser->can('Replicate:ApprovalProposal');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:ApprovalProposal');
    }

}