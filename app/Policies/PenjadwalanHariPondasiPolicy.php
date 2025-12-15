<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\PenjadwalanHariPondasi;
use Illuminate\Auth\Access\HandlesAuthorization;

class PenjadwalanHariPondasiPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:PenjadwalanHariPondasi');
    }

    public function view(AuthUser $authUser, PenjadwalanHariPondasi $penjadwalanHariPondasi): bool
    {
        return $authUser->can('View:PenjadwalanHariPondasi');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:PenjadwalanHariPondasi');
    }

    public function update(AuthUser $authUser, PenjadwalanHariPondasi $penjadwalanHariPondasi): bool
    {
        return $authUser->can('Update:PenjadwalanHariPondasi');
    }

    public function delete(AuthUser $authUser, PenjadwalanHariPondasi $penjadwalanHariPondasi): bool
    {
        return $authUser->can('Delete:PenjadwalanHariPondasi');
    }

    public function restore(AuthUser $authUser, PenjadwalanHariPondasi $penjadwalanHariPondasi): bool
    {
        return $authUser->can('Restore:PenjadwalanHariPondasi');
    }

    public function forceDelete(AuthUser $authUser, PenjadwalanHariPondasi $penjadwalanHariPondasi): bool
    {
        return $authUser->can('ForceDelete:PenjadwalanHariPondasi');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:PenjadwalanHariPondasi');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:PenjadwalanHariPondasi');
    }

    public function replicate(AuthUser $authUser, PenjadwalanHariPondasi $penjadwalanHariPondasi): bool
    {
        return $authUser->can('Replicate:PenjadwalanHariPondasi');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:PenjadwalanHariPondasi');
    }

}