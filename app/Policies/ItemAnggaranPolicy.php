<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\ItemAnggaran;
use Illuminate\Auth\Access\HandlesAuthorization;

class ItemAnggaranPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:ItemAnggaran');
    }

    public function view(AuthUser $authUser, ItemAnggaran $itemAnggaran): bool
    {
        return $authUser->can('View:ItemAnggaran');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:ItemAnggaran');
    }

    public function update(AuthUser $authUser, ItemAnggaran $itemAnggaran): bool
    {
        return $authUser->can('Update:ItemAnggaran');
    }

    public function delete(AuthUser $authUser, ItemAnggaran $itemAnggaran): bool
    {
        return $authUser->can('Delete:ItemAnggaran');
    }

    public function restore(AuthUser $authUser, ItemAnggaran $itemAnggaran): bool
    {
        return $authUser->can('Restore:ItemAnggaran');
    }

    public function forceDelete(AuthUser $authUser, ItemAnggaran $itemAnggaran): bool
    {
        return $authUser->can('ForceDelete:ItemAnggaran');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:ItemAnggaran');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:ItemAnggaran');
    }

    public function replicate(AuthUser $authUser, ItemAnggaran $itemAnggaran): bool
    {
        return $authUser->can('Replicate:ItemAnggaran');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:ItemAnggaran');
    }

}