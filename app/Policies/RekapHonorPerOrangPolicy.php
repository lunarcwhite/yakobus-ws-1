<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\RekapHonorPerOrang;
use Illuminate\Auth\Access\HandlesAuthorization;

class RekapHonorPerOrangPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:RekapHonorPerOrang');
    }

    public function view(AuthUser $authUser, RekapHonorPerOrang $rekapHonorPerOrang): bool
    {
        return $authUser->can('View:RekapHonorPerOrang');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:RekapHonorPerOrang');
    }

    public function update(AuthUser $authUser, RekapHonorPerOrang $rekapHonorPerOrang): bool
    {
        return $authUser->can('Update:RekapHonorPerOrang');
    }

    public function delete(AuthUser $authUser, RekapHonorPerOrang $rekapHonorPerOrang): bool
    {
        return $authUser->can('Delete:RekapHonorPerOrang');
    }

    public function restore(AuthUser $authUser, RekapHonorPerOrang $rekapHonorPerOrang): bool
    {
        return $authUser->can('Restore:RekapHonorPerOrang');
    }

    public function forceDelete(AuthUser $authUser, RekapHonorPerOrang $rekapHonorPerOrang): bool
    {
        return $authUser->can('ForceDelete:RekapHonorPerOrang');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:RekapHonorPerOrang');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:RekapHonorPerOrang');
    }

    public function replicate(AuthUser $authUser, RekapHonorPerOrang $rekapHonorPerOrang): bool
    {
        return $authUser->can('Replicate:RekapHonorPerOrang');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:RekapHonorPerOrang');
    }

}