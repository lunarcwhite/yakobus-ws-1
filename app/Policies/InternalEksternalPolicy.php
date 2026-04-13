<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\InternalEksternal;
use Illuminate\Auth\Access\HandlesAuthorization;

class InternalEksternalPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:InternalEksternal');
    }

    public function view(AuthUser $authUser, InternalEksternal $internalEksternal): bool
    {
        return $authUser->can('View:InternalEksternal');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:InternalEksternal');
    }

    public function update(AuthUser $authUser, InternalEksternal $internalEksternal): bool
    {
        return $authUser->can('Update:InternalEksternal');
    }

    public function delete(AuthUser $authUser, InternalEksternal $internalEksternal): bool
    {
        return $authUser->can('Delete:InternalEksternal');
    }

    public function restore(AuthUser $authUser, InternalEksternal $internalEksternal): bool
    {
        return $authUser->can('Restore:InternalEksternal');
    }

    public function forceDelete(AuthUser $authUser, InternalEksternal $internalEksternal): bool
    {
        return $authUser->can('ForceDelete:InternalEksternal');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:InternalEksternal');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:InternalEksternal');
    }

    public function replicate(AuthUser $authUser, InternalEksternal $internalEksternal): bool
    {
        return $authUser->can('Replicate:InternalEksternal');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:InternalEksternal');
    }

}