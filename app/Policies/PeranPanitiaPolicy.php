<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\PeranPanitia;
use Illuminate\Auth\Access\HandlesAuthorization;

class PeranPanitiaPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:PeranPanitia');
    }

    public function view(AuthUser $authUser, PeranPanitia $peranPanitia): bool
    {
        return $authUser->can('View:PeranPanitia');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:PeranPanitia');
    }

    public function update(AuthUser $authUser, PeranPanitia $peranPanitia): bool
    {
        return $authUser->can('Update:PeranPanitia');
    }

    public function delete(AuthUser $authUser, PeranPanitia $peranPanitia): bool
    {
        return $authUser->can('Delete:PeranPanitia');
    }

    public function restore(AuthUser $authUser, PeranPanitia $peranPanitia): bool
    {
        return $authUser->can('Restore:PeranPanitia');
    }

    public function forceDelete(AuthUser $authUser, PeranPanitia $peranPanitia): bool
    {
        return $authUser->can('ForceDelete:PeranPanitia');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:PeranPanitia');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:PeranPanitia');
    }

    public function replicate(AuthUser $authUser, PeranPanitia $peranPanitia): bool
    {
        return $authUser->can('Replicate:PeranPanitia');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:PeranPanitia');
    }

}