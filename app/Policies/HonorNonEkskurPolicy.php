<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\HonorNonEkskur;
use Illuminate\Auth\Access\HandlesAuthorization;

class HonorNonEkskurPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:HonorNonEkskur');
    }

    public function view(AuthUser $authUser, HonorNonEkskur $honorNonEkskur): bool
    {
        return $authUser->can('View:HonorNonEkskur');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:HonorNonEkskur');
    }

    public function update(AuthUser $authUser, HonorNonEkskur $honorNonEkskur): bool
    {
        return $authUser->can('Update:HonorNonEkskur');
    }

    public function delete(AuthUser $authUser, HonorNonEkskur $honorNonEkskur): bool
    {
        return $authUser->can('Delete:HonorNonEkskur');
    }

    public function restore(AuthUser $authUser, HonorNonEkskur $honorNonEkskur): bool
    {
        return $authUser->can('Restore:HonorNonEkskur');
    }

    public function forceDelete(AuthUser $authUser, HonorNonEkskur $honorNonEkskur): bool
    {
        return $authUser->can('ForceDelete:HonorNonEkskur');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:HonorNonEkskur');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:HonorNonEkskur');
    }

    public function replicate(AuthUser $authUser, HonorNonEkskur $honorNonEkskur): bool
    {
        return $authUser->can('Replicate:HonorNonEkskur');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:HonorNonEkskur');
    }
}
