<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\HonorEkskur;
use Illuminate\Auth\Access\HandlesAuthorization;

class HonorEkskurPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:HonorEkskur');
    }

    public function view(AuthUser $authUser, HonorEkskur $honorEkskur): bool
    {
        return $authUser->can('View:HonorEkskur');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:HonorEkskur');
    }

    public function update(AuthUser $authUser, HonorEkskur $honorEkskur): bool
    {
        return $authUser->can('Update:HonorEkskur');
    }

    public function delete(AuthUser $authUser, HonorEkskur $honorEkskur): bool
    {
        return $authUser->can('Delete:HonorEkskur');
    }

    public function restore(AuthUser $authUser, HonorEkskur $honorEkskur): bool
    {
        return $authUser->can('Restore:HonorEkskur');
    }

    public function forceDelete(AuthUser $authUser, HonorEkskur $honorEkskur): bool
    {
        return $authUser->can('ForceDelete:HonorEkskur');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:HonorEkskur');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:HonorEkskur');
    }

    public function replicate(AuthUser $authUser, HonorEkskur $honorEkskur): bool
    {
        return $authUser->can('Replicate:HonorEkskur');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:HonorEkskur');
    }

}