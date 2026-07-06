<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\BuktiPenerimaan;
use Illuminate\Auth\Access\HandlesAuthorization;

class BuktiPenerimaanPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:BuktiPenerimaan');
    }

    public function view(AuthUser $authUser, BuktiPenerimaan $buktiPenerimaan): bool
    {
        return $authUser->can('View:BuktiPenerimaan');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:BuktiPenerimaan');
    }

    public function update(AuthUser $authUser, BuktiPenerimaan $buktiPenerimaan): bool
    {
        return $authUser->can('Update:BuktiPenerimaan');
    }

    public function delete(AuthUser $authUser, BuktiPenerimaan $buktiPenerimaan): bool
    {
        return $authUser->can('Delete:BuktiPenerimaan');
    }

    public function restore(AuthUser $authUser, BuktiPenerimaan $buktiPenerimaan): bool
    {
        return $authUser->can('Restore:BuktiPenerimaan');
    }

    public function forceDelete(AuthUser $authUser, BuktiPenerimaan $buktiPenerimaan): bool
    {
        return $authUser->can('ForceDelete:BuktiPenerimaan');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:BuktiPenerimaan');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:BuktiPenerimaan');
    }

    public function replicate(AuthUser $authUser, BuktiPenerimaan $buktiPenerimaan): bool
    {
        return $authUser->can('Replicate:BuktiPenerimaan');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:BuktiPenerimaan');
    }

}