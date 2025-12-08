<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\PenjadwalanAktivitas;
use Illuminate\Auth\Access\HandlesAuthorization;

class PenjadwalanAktivitasPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:PenjadwalanAktivitas');
    }

    public function view(AuthUser $authUser, PenjadwalanAktivitas $penjadwalanAktivitas): bool
    {
        return $authUser->can('View:PenjadwalanAktivitas');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:PenjadwalanAktivitas');
    }

    public function update(AuthUser $authUser, PenjadwalanAktivitas $penjadwalanAktivitas): bool
    {
        return $authUser->can('Update:PenjadwalanAktivitas');
    }

    public function delete(AuthUser $authUser, PenjadwalanAktivitas $penjadwalanAktivitas): bool
    {
        return $authUser->can('Delete:PenjadwalanAktivitas');
    }

    public function restore(AuthUser $authUser, PenjadwalanAktivitas $penjadwalanAktivitas): bool
    {
        return $authUser->can('Restore:PenjadwalanAktivitas');
    }

    public function forceDelete(AuthUser $authUser, PenjadwalanAktivitas $penjadwalanAktivitas): bool
    {
        return $authUser->can('ForceDelete:PenjadwalanAktivitas');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:PenjadwalanAktivitas');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:PenjadwalanAktivitas');
    }

    public function replicate(AuthUser $authUser, PenjadwalanAktivitas $penjadwalanAktivitas): bool
    {
        return $authUser->can('Replicate:PenjadwalanAktivitas');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:PenjadwalanAktivitas');
    }

}