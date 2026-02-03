<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\KategoriOutcome;
use Illuminate\Auth\Access\HandlesAuthorization;

class KategoriOutcomePolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:KategoriOutcome');
    }

    public function view(AuthUser $authUser, KategoriOutcome $kategoriOutcome): bool
    {
        return $authUser->can('View:KategoriOutcome');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:KategoriOutcome');
    }

    public function update(AuthUser $authUser, KategoriOutcome $kategoriOutcome): bool
    {
        return $authUser->can('Update:KategoriOutcome');
    }

    public function delete(AuthUser $authUser, KategoriOutcome $kategoriOutcome): bool
    {
        return $authUser->can('Delete:KategoriOutcome');
    }

    public function restore(AuthUser $authUser, KategoriOutcome $kategoriOutcome): bool
    {
        return $authUser->can('Restore:KategoriOutcome');
    }

    public function forceDelete(AuthUser $authUser, KategoriOutcome $kategoriOutcome): bool
    {
        return $authUser->can('ForceDelete:KategoriOutcome');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:KategoriOutcome');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:KategoriOutcome');
    }

    public function replicate(AuthUser $authUser, KategoriOutcome $kategoriOutcome): bool
    {
        return $authUser->can('Replicate:KategoriOutcome');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:KategoriOutcome');
    }

}