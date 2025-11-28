<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\DaftarSDMBukanPanitia;
use Illuminate\Auth\Access\HandlesAuthorization;

class DaftarSDMBukanPanitiaPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:DaftarSDMBukanPanitia');
    }

    public function view(AuthUser $authUser, DaftarSDMBukanPanitia $daftarSDMBukanPanitia): bool
    {
        return $authUser->can('View:DaftarSDMBukanPanitia');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:DaftarSDMBukanPanitia');
    }

    public function update(AuthUser $authUser, DaftarSDMBukanPanitia $daftarSDMBukanPanitia): bool
    {
        return $authUser->can('Update:DaftarSDMBukanPanitia');
    }

    public function delete(AuthUser $authUser, DaftarSDMBukanPanitia $daftarSDMBukanPanitia): bool
    {
        return $authUser->can('Delete:DaftarSDMBukanPanitia');
    }

    public function restore(AuthUser $authUser, DaftarSDMBukanPanitia $daftarSDMBukanPanitia): bool
    {
        return $authUser->can('Restore:DaftarSDMBukanPanitia');
    }

    public function forceDelete(AuthUser $authUser, DaftarSDMBukanPanitia $daftarSDMBukanPanitia): bool
    {
        return $authUser->can('ForceDelete:DaftarSDMBukanPanitia');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:DaftarSDMBukanPanitia');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:DaftarSDMBukanPanitia');
    }

    public function replicate(AuthUser $authUser, DaftarSDMBukanPanitia $daftarSDMBukanPanitia): bool
    {
        return $authUser->can('Replicate:DaftarSDMBukanPanitia');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:DaftarSDMBukanPanitia');
    }

}