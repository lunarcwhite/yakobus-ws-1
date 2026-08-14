<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\MasterFeeBinaPrestasiAkademik;
use Illuminate\Auth\Access\HandlesAuthorization;

class MasterFeeBinaPrestasiAkademikPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:MasterFeeBinaPrestasiAkademik');
    }

    public function view(AuthUser $authUser, MasterFeeBinaPrestasiAkademik $masterFeeBinaPrestasiAkademik): bool
    {
        return $authUser->can('View:MasterFeeBinaPrestasiAkademik');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:MasterFeeBinaPrestasiAkademik');
    }

    public function update(AuthUser $authUser, MasterFeeBinaPrestasiAkademik $masterFeeBinaPrestasiAkademik): bool
    {
        return $authUser->can('Update:MasterFeeBinaPrestasiAkademik');
    }

    public function delete(AuthUser $authUser, MasterFeeBinaPrestasiAkademik $masterFeeBinaPrestasiAkademik): bool
    {
        return $authUser->can('Delete:MasterFeeBinaPrestasiAkademik');
    }

    public function restore(AuthUser $authUser, MasterFeeBinaPrestasiAkademik $masterFeeBinaPrestasiAkademik): bool
    {
        return $authUser->can('Restore:MasterFeeBinaPrestasiAkademik');
    }

    public function forceDelete(AuthUser $authUser, MasterFeeBinaPrestasiAkademik $masterFeeBinaPrestasiAkademik): bool
    {
        return $authUser->can('ForceDelete:MasterFeeBinaPrestasiAkademik');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:MasterFeeBinaPrestasiAkademik');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:MasterFeeBinaPrestasiAkademik');
    }

    public function replicate(AuthUser $authUser, MasterFeeBinaPrestasiAkademik $masterFeeBinaPrestasiAkademik): bool
    {
        return $authUser->can('Replicate:MasterFeeBinaPrestasiAkademik');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:MasterFeeBinaPrestasiAkademik');
    }

}