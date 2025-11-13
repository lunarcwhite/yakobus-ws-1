<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\SatuanKuantitas;
use Illuminate\Auth\Access\HandlesAuthorization;

class SatuanKuantitasPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:SatuanKuantitas');
    }

    public function view(AuthUser $authUser, SatuanKuantitas $satuanKuantitas): bool
    {
        return $authUser->can('View:SatuanKuantitas');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:SatuanKuantitas');
    }

    public function update(AuthUser $authUser, SatuanKuantitas $satuanKuantitas): bool
    {
        return $authUser->can('Update:SatuanKuantitas');
    }

    public function delete(AuthUser $authUser, SatuanKuantitas $satuanKuantitas): bool
    {
        return $authUser->can('Delete:SatuanKuantitas');
    }

    public function restore(AuthUser $authUser, SatuanKuantitas $satuanKuantitas): bool
    {
        return $authUser->can('Restore:SatuanKuantitas');
    }

    public function forceDelete(AuthUser $authUser, SatuanKuantitas $satuanKuantitas): bool
    {
        return $authUser->can('ForceDelete:SatuanKuantitas');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:SatuanKuantitas');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:SatuanKuantitas');
    }

    public function replicate(AuthUser $authUser, SatuanKuantitas $satuanKuantitas): bool
    {
        return $authUser->can('Replicate:SatuanKuantitas');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:SatuanKuantitas');
    }

}