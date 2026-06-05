<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\BranchKelas;
use Illuminate\Auth\Access\HandlesAuthorization;

class BranchKelasPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:BranchKelas');
    }

    public function view(AuthUser $authUser, BranchKelas $branchKelas): bool
    {
        return $authUser->can('View:BranchKelas');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:BranchKelas');
    }

    public function update(AuthUser $authUser, BranchKelas $branchKelas): bool
    {
        return $authUser->can('Update:BranchKelas');
    }

    public function delete(AuthUser $authUser, BranchKelas $branchKelas): bool
    {
        return $authUser->can('Delete:BranchKelas');
    }

    public function restore(AuthUser $authUser, BranchKelas $branchKelas): bool
    {
        return $authUser->can('Restore:BranchKelas');
    }

    public function forceDelete(AuthUser $authUser, BranchKelas $branchKelas): bool
    {
        return $authUser->can('ForceDelete:BranchKelas');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:BranchKelas');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:BranchKelas');
    }

    public function replicate(AuthUser $authUser, BranchKelas $branchKelas): bool
    {
        return $authUser->can('Replicate:BranchKelas');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:BranchKelas');
    }

}