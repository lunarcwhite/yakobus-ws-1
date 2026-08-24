<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\BuktiPengeluaran;
use Illuminate\Auth\Access\HandlesAuthorization;

class BuktiPengeluaranPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:BuktiPengeluaran');
    }

    public function view(AuthUser $authUser, BuktiPengeluaran $buktiPengeluaran): bool
    {
        return $authUser->can('View:BuktiPengeluaran');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:BuktiPengeluaran');
    }

    public function update(AuthUser $authUser, BuktiPengeluaran $buktiPengeluaran): bool
    {
        return $authUser->can('Update:BuktiPengeluaran');
    }

    public function delete(AuthUser $authUser, BuktiPengeluaran $buktiPengeluaran): bool
    {
        return $authUser->can('Delete:BuktiPengeluaran');
    }

    public function restore(AuthUser $authUser, BuktiPengeluaran $buktiPengeluaran): bool
    {
        return $authUser->can('Restore:BuktiPengeluaran');
    }

    public function forceDelete(AuthUser $authUser, BuktiPengeluaran $buktiPengeluaran): bool
    {
        return $authUser->can('ForceDelete:BuktiPengeluaran');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:BuktiPengeluaran');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:BuktiPengeluaran');
    }

    public function replicate(AuthUser $authUser, BuktiPengeluaran $buktiPengeluaran): bool
    {
        return $authUser->can('Replicate:BuktiPengeluaran');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:BuktiPengeluaran');
    }

}