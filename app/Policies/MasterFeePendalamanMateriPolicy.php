<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\MasterFeePendalamanMateri;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;

class MasterFeePendalamanMateriPolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:MasterFeePendalamanMateri');
    }

    public function view(AuthUser $authUser, MasterFeePendalamanMateri $masterFeePendalamanMateri): bool
    {
        return $authUser->can('View:MasterFeePendalamanMateri');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:MasterFeePendalamanMateri');
    }

    public function update(AuthUser $authUser, MasterFeePendalamanMateri $masterFeePendalamanMateri): bool
    {
        return $authUser->can('Update:MasterFeePendalamanMateri');
    }

    public function delete(AuthUser $authUser, MasterFeePendalamanMateri $masterFeePendalamanMateri): bool
    {
        return $authUser->can('Delete:MasterFeePendalamanMateri');
    }

    public function restore(AuthUser $authUser, MasterFeePendalamanMateri $masterFeePendalamanMateri): bool
    {
        return $authUser->can('Restore:MasterFeePendalamanMateri');
    }

    public function forceDelete(AuthUser $authUser, MasterFeePendalamanMateri $masterFeePendalamanMateri): bool
    {
        return $authUser->can('ForceDelete:MasterFeePendalamanMateri');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:MasterFeePendalamanMateri');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:MasterFeePendalamanMateri');
    }

    public function replicate(AuthUser $authUser, MasterFeePendalamanMateri $masterFeePendalamanMateri): bool
    {
        return $authUser->can('Replicate:MasterFeePendalamanMateri');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:MasterFeePendalamanMateri');
    }
}
