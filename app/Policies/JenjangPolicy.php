<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\Jenjang;
use Illuminate\Auth\Access\HandlesAuthorization;

class JenjangPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:Jenjang');
    }

    public function view(AuthUser $authUser, Jenjang $jenjang): bool
    {
        return $authUser->can('View:Jenjang');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:Jenjang');
    }

    public function update(AuthUser $authUser, Jenjang $jenjang): bool
    {
        return $authUser->can('Update:Jenjang');
    }

    public function delete(AuthUser $authUser, Jenjang $jenjang): bool
    {
        return $authUser->can('Delete:Jenjang');
    }

    public function restore(AuthUser $authUser, Jenjang $jenjang): bool
    {
        return $authUser->can('Restore:Jenjang');
    }

    public function forceDelete(AuthUser $authUser, Jenjang $jenjang): bool
    {
        return $authUser->can('ForceDelete:Jenjang');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:Jenjang');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:Jenjang');
    }

    public function replicate(AuthUser $authUser, Jenjang $jenjang): bool
    {
        return $authUser->can('Replicate:Jenjang');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:Jenjang');
    }

}