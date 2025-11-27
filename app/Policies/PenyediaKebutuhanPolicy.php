<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\PenyediaKebutuhan;
use Illuminate\Auth\Access\HandlesAuthorization;

class PenyediaKebutuhanPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:PenyediaKebutuhan');
    }

    public function view(AuthUser $authUser, PenyediaKebutuhan $penyediaKebutuhan): bool
    {
        return $authUser->can('View:PenyediaKebutuhan');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:PenyediaKebutuhan');
    }

    public function update(AuthUser $authUser, PenyediaKebutuhan $penyediaKebutuhan): bool
    {
        return $authUser->can('Update:PenyediaKebutuhan');
    }

    public function delete(AuthUser $authUser, PenyediaKebutuhan $penyediaKebutuhan): bool
    {
        return $authUser->can('Delete:PenyediaKebutuhan');
    }

    public function restore(AuthUser $authUser, PenyediaKebutuhan $penyediaKebutuhan): bool
    {
        return $authUser->can('Restore:PenyediaKebutuhan');
    }

    public function forceDelete(AuthUser $authUser, PenyediaKebutuhan $penyediaKebutuhan): bool
    {
        return $authUser->can('ForceDelete:PenyediaKebutuhan');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:PenyediaKebutuhan');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:PenyediaKebutuhan');
    }

    public function replicate(AuthUser $authUser, PenyediaKebutuhan $penyediaKebutuhan): bool
    {
        return $authUser->can('Replicate:PenyediaKebutuhan');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:PenyediaKebutuhan');
    }

}