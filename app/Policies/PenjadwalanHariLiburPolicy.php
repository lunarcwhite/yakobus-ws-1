<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\PenjadwalanHariLibur;
use Illuminate\Auth\Access\HandlesAuthorization;

class PenjadwalanHariLiburPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:PenjadwalanHariLibur');
    }

    public function view(AuthUser $authUser, PenjadwalanHariLibur $penjadwalanHariLibur): bool
    {
        return $authUser->can('View:PenjadwalanHariLibur');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:PenjadwalanHariLibur');
    }

    public function update(AuthUser $authUser, PenjadwalanHariLibur $penjadwalanHariLibur): bool
    {
        return $authUser->can('Update:PenjadwalanHariLibur');
    }

    public function delete(AuthUser $authUser, PenjadwalanHariLibur $penjadwalanHariLibur): bool
    {
        return $authUser->can('Delete:PenjadwalanHariLibur');
    }

    public function restore(AuthUser $authUser, PenjadwalanHariLibur $penjadwalanHariLibur): bool
    {
        return $authUser->can('Restore:PenjadwalanHariLibur');
    }

    public function forceDelete(AuthUser $authUser, PenjadwalanHariLibur $penjadwalanHariLibur): bool
    {
        return $authUser->can('ForceDelete:PenjadwalanHariLibur');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:PenjadwalanHariLibur');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:PenjadwalanHariLibur');
    }

    public function replicate(AuthUser $authUser, PenjadwalanHariLibur $penjadwalanHariLibur): bool
    {
        return $authUser->can('Replicate:PenjadwalanHariLibur');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:PenjadwalanHariLibur');
    }

}