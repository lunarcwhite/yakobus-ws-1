<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\KategoriAktor;
use Illuminate\Auth\Access\HandlesAuthorization;

class KategoriAktorPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:KategoriAktor');
    }

    public function view(AuthUser $authUser, KategoriAktor $kategoriAktor): bool
    {
        return $authUser->can('View:KategoriAktor');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:KategoriAktor');
    }

    public function update(AuthUser $authUser, KategoriAktor $kategoriAktor): bool
    {
        return $authUser->can('Update:KategoriAktor');
    }

    public function delete(AuthUser $authUser, KategoriAktor $kategoriAktor): bool
    {
        return $authUser->can('Delete:KategoriAktor');
    }

    public function restore(AuthUser $authUser, KategoriAktor $kategoriAktor): bool
    {
        return $authUser->can('Restore:KategoriAktor');
    }

    public function forceDelete(AuthUser $authUser, KategoriAktor $kategoriAktor): bool
    {
        return $authUser->can('ForceDelete:KategoriAktor');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:KategoriAktor');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:KategoriAktor');
    }

    public function replicate(AuthUser $authUser, KategoriAktor $kategoriAktor): bool
    {
        return $authUser->can('Replicate:KategoriAktor');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:KategoriAktor');
    }

}