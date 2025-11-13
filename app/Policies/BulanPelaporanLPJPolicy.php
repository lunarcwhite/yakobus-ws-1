<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\BulanPelaporanLPJ;
use Illuminate\Auth\Access\HandlesAuthorization;

class BulanPelaporanLPJPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:BulanPelaporanLPJ');
    }

    public function view(AuthUser $authUser, BulanPelaporanLPJ $bulanPelaporanLPJ): bool
    {
        return $authUser->can('View:BulanPelaporanLPJ');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:BulanPelaporanLPJ');
    }

    public function update(AuthUser $authUser, BulanPelaporanLPJ $bulanPelaporanLPJ): bool
    {
        return $authUser->can('Update:BulanPelaporanLPJ');
    }

    public function delete(AuthUser $authUser, BulanPelaporanLPJ $bulanPelaporanLPJ): bool
    {
        return $authUser->can('Delete:BulanPelaporanLPJ');
    }

    public function restore(AuthUser $authUser, BulanPelaporanLPJ $bulanPelaporanLPJ): bool
    {
        return $authUser->can('Restore:BulanPelaporanLPJ');
    }

    public function forceDelete(AuthUser $authUser, BulanPelaporanLPJ $bulanPelaporanLPJ): bool
    {
        return $authUser->can('ForceDelete:BulanPelaporanLPJ');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:BulanPelaporanLPJ');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:BulanPelaporanLPJ');
    }

    public function replicate(AuthUser $authUser, BulanPelaporanLPJ $bulanPelaporanLPJ): bool
    {
        return $authUser->can('Replicate:BulanPelaporanLPJ');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:BulanPelaporanLPJ');
    }

}