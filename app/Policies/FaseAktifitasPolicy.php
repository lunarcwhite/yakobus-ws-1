<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\FaseAktifitas;
use Illuminate\Auth\Access\HandlesAuthorization;

class FaseAktifitasPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:FaseAktifitas');
    }

    public function view(AuthUser $authUser, FaseAktifitas $faseAktifitas): bool
    {
        return $authUser->can('View:FaseAktifitas');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:FaseAktifitas');
    }

    public function update(AuthUser $authUser, FaseAktifitas $faseAktifitas): bool
    {
        return $authUser->can('Update:FaseAktifitas');
    }

    public function delete(AuthUser $authUser, FaseAktifitas $faseAktifitas): bool
    {
        return $authUser->can('Delete:FaseAktifitas');
    }

    public function restore(AuthUser $authUser, FaseAktifitas $faseAktifitas): bool
    {
        return $authUser->can('Restore:FaseAktifitas');
    }

    public function forceDelete(AuthUser $authUser, FaseAktifitas $faseAktifitas): bool
    {
        return $authUser->can('ForceDelete:FaseAktifitas');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:FaseAktifitas');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:FaseAktifitas');
    }

    public function replicate(AuthUser $authUser, FaseAktifitas $faseAktifitas): bool
    {
        return $authUser->can('Replicate:FaseAktifitas');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:FaseAktifitas');
    }

}