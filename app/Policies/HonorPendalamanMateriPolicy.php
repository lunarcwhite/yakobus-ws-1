<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\HonorPendalamanMateri;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;

class HonorPendalamanMateriPolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:HonorPendalamanMateri');
    }

    public function view(AuthUser $authUser, HonorPendalamanMateri $honorPendalamanMateri): bool
    {
        return $authUser->can('View:HonorPendalamanMateri');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:HonorPendalamanMateri');
    }

    public function update(AuthUser $authUser, HonorPendalamanMateri $honorPendalamanMateri): bool
    {
        return $authUser->can('Update:HonorPendalamanMateri');
    }

    public function delete(AuthUser $authUser, HonorPendalamanMateri $honorPendalamanMateri): bool
    {
        return $authUser->can('Delete:HonorPendalamanMateri');
    }

    public function restore(AuthUser $authUser, HonorPendalamanMateri $honorPendalamanMateri): bool
    {
        return $authUser->can('Restore:HonorPendalamanMateri');
    }

    public function forceDelete(AuthUser $authUser, HonorPendalamanMateri $honorPendalamanMateri): bool
    {
        return $authUser->can('ForceDelete:HonorPendalamanMateri');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:HonorPendalamanMateri');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:HonorPendalamanMateri');
    }

    public function replicate(AuthUser $authUser, HonorPendalamanMateri $honorPendalamanMateri): bool
    {
        return $authUser->can('Replicate:HonorPendalamanMateri');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:HonorPendalamanMateri');
    }
}
