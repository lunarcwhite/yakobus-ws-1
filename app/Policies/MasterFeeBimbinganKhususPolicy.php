<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\MasterFeeBimbinganKhusus;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;

class MasterFeeBimbinganKhususPolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:MasterFeeBimbinganKhusus');
    }

    public function view(AuthUser $authUser, MasterFeeBimbinganKhusus $masterFeeBimbinganKhusus): bool
    {
        return $authUser->can('View:MasterFeeBimbinganKhusus');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:MasterFeeBimbinganKhusus');
    }

    public function update(AuthUser $authUser, MasterFeeBimbinganKhusus $masterFeeBimbinganKhusus): bool
    {
        return $authUser->can('Update:MasterFeeBimbinganKhusus');
    }

    public function delete(AuthUser $authUser, MasterFeeBimbinganKhusus $masterFeeBimbinganKhusus): bool
    {
        return $authUser->can('Delete:MasterFeeBimbinganKhusus');
    }

    public function restore(AuthUser $authUser, MasterFeeBimbinganKhusus $masterFeeBimbinganKhusus): bool
    {
        return $authUser->can('Restore:MasterFeeBimbinganKhusus');
    }

    public function forceDelete(AuthUser $authUser, MasterFeeBimbinganKhusus $masterFeeBimbinganKhusus): bool
    {
        return $authUser->can('ForceDelete:MasterFeeBimbinganKhusus');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:MasterFeeBimbinganKhusus');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:MasterFeeBimbinganKhusus');
    }

    public function replicate(AuthUser $authUser, MasterFeeBimbinganKhusus $masterFeeBimbinganKhusus): bool
    {
        return $authUser->can('Replicate:MasterFeeBimbinganKhusus');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:MasterFeeBimbinganKhusus');
    }
}
