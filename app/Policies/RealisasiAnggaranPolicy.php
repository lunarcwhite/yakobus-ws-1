<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\RealisasiAnggaran;
use Illuminate\Auth\Access\HandlesAuthorization;

class RealisasiAnggaranPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:RealisasiAnggaran');
    }

    public function view(AuthUser $authUser, RealisasiAnggaran $realisasiAnggaran): bool
    {
        return $authUser->can('View:RealisasiAnggaran');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:RealisasiAnggaran');
    }

    public function update(AuthUser $authUser, RealisasiAnggaran $realisasiAnggaran): bool
    {
        return $authUser->can('Update:RealisasiAnggaran');
    }

    public function delete(AuthUser $authUser, RealisasiAnggaran $realisasiAnggaran): bool
    {
        return $authUser->can('Delete:RealisasiAnggaran');
    }

    public function restore(AuthUser $authUser, RealisasiAnggaran $realisasiAnggaran): bool
    {
        return $authUser->can('Restore:RealisasiAnggaran');
    }

    public function forceDelete(AuthUser $authUser, RealisasiAnggaran $realisasiAnggaran): bool
    {
        return $authUser->can('ForceDelete:RealisasiAnggaran');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:RealisasiAnggaran');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:RealisasiAnggaran');
    }

    public function replicate(AuthUser $authUser, RealisasiAnggaran $realisasiAnggaran): bool
    {
        return $authUser->can('Replicate:RealisasiAnggaran');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:RealisasiAnggaran');
    }

}