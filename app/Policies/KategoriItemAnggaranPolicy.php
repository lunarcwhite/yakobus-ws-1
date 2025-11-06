<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\KategoriItemAnggaran;
use Illuminate\Auth\Access\HandlesAuthorization;

class KategoriItemAnggaranPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:KategoriItemAnggaran');
    }

    public function view(AuthUser $authUser, KategoriItemAnggaran $kategoriItemAnggaran): bool
    {
        return $authUser->can('View:KategoriItemAnggaran');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:KategoriItemAnggaran');
    }

    public function update(AuthUser $authUser, KategoriItemAnggaran $kategoriItemAnggaran): bool
    {
        return $authUser->can('Update:KategoriItemAnggaran');
    }

    public function delete(AuthUser $authUser, KategoriItemAnggaran $kategoriItemAnggaran): bool
    {
        return $authUser->can('Delete:KategoriItemAnggaran');
    }

    public function restore(AuthUser $authUser, KategoriItemAnggaran $kategoriItemAnggaran): bool
    {
        return $authUser->can('Restore:KategoriItemAnggaran');
    }

    public function forceDelete(AuthUser $authUser, KategoriItemAnggaran $kategoriItemAnggaran): bool
    {
        return $authUser->can('ForceDelete:KategoriItemAnggaran');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:KategoriItemAnggaran');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:KategoriItemAnggaran');
    }

    public function replicate(AuthUser $authUser, KategoriItemAnggaran $kategoriItemAnggaran): bool
    {
        return $authUser->can('Replicate:KategoriItemAnggaran');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:KategoriItemAnggaran');
    }

}