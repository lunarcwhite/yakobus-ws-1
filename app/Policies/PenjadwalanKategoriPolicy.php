<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\PenjadwalanKategori;
use Illuminate\Auth\Access\HandlesAuthorization;

class PenjadwalanKategoriPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:PenjadwalanKategori');
    }

    public function view(AuthUser $authUser, PenjadwalanKategori $penjadwalanKategori): bool
    {
        return $authUser->can('View:PenjadwalanKategori');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:PenjadwalanKategori');
    }

    public function update(AuthUser $authUser, PenjadwalanKategori $penjadwalanKategori): bool
    {
        return $authUser->can('Update:PenjadwalanKategori');
    }

    public function delete(AuthUser $authUser, PenjadwalanKategori $penjadwalanKategori): bool
    {
        return $authUser->can('Delete:PenjadwalanKategori');
    }

    public function restore(AuthUser $authUser, PenjadwalanKategori $penjadwalanKategori): bool
    {
        return $authUser->can('Restore:PenjadwalanKategori');
    }

    public function forceDelete(AuthUser $authUser, PenjadwalanKategori $penjadwalanKategori): bool
    {
        return $authUser->can('ForceDelete:PenjadwalanKategori');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:PenjadwalanKategori');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:PenjadwalanKategori');
    }

    public function replicate(AuthUser $authUser, PenjadwalanKategori $penjadwalanKategori): bool
    {
        return $authUser->can('Replicate:PenjadwalanKategori');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:PenjadwalanKategori');
    }

}