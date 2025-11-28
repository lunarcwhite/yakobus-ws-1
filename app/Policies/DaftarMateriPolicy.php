<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\DaftarMateri;
use Illuminate\Auth\Access\HandlesAuthorization;

class DaftarMateriPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:DaftarMateri');
    }

    public function view(AuthUser $authUser, DaftarMateri $daftarMateri): bool
    {
        return $authUser->can('View:DaftarMateri');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:DaftarMateri');
    }

    public function update(AuthUser $authUser, DaftarMateri $daftarMateri): bool
    {
        return $authUser->can('Update:DaftarMateri');
    }

    public function delete(AuthUser $authUser, DaftarMateri $daftarMateri): bool
    {
        return $authUser->can('Delete:DaftarMateri');
    }

    public function restore(AuthUser $authUser, DaftarMateri $daftarMateri): bool
    {
        return $authUser->can('Restore:DaftarMateri');
    }

    public function forceDelete(AuthUser $authUser, DaftarMateri $daftarMateri): bool
    {
        return $authUser->can('ForceDelete:DaftarMateri');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:DaftarMateri');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:DaftarMateri');
    }

    public function replicate(AuthUser $authUser, DaftarMateri $daftarMateri): bool
    {
        return $authUser->can('Replicate:DaftarMateri');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:DaftarMateri');
    }

}