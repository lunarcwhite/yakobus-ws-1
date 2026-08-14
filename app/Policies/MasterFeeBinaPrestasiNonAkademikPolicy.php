<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\MasterFeeBinaPrestasiNonAkademik;
use Illuminate\Auth\Access\HandlesAuthorization;

class MasterFeeBinaPrestasiNonAkademikPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:MasterFeeBinaPrestasiNonAkademik');
    }

    public function view(AuthUser $authUser, MasterFeeBinaPrestasiNonAkademik $masterFeeBinaPrestasiNonAkademik): bool
    {
        return $authUser->can('View:MasterFeeBinaPrestasiNonAkademik');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:MasterFeeBinaPrestasiNonAkademik');
    }

    public function update(AuthUser $authUser, MasterFeeBinaPrestasiNonAkademik $masterFeeBinaPrestasiNonAkademik): bool
    {
        return $authUser->can('Update:MasterFeeBinaPrestasiNonAkademik');
    }

    public function delete(AuthUser $authUser, MasterFeeBinaPrestasiNonAkademik $masterFeeBinaPrestasiNonAkademik): bool
    {
        return $authUser->can('Delete:MasterFeeBinaPrestasiNonAkademik');
    }

    public function restore(AuthUser $authUser, MasterFeeBinaPrestasiNonAkademik $masterFeeBinaPrestasiNonAkademik): bool
    {
        return $authUser->can('Restore:MasterFeeBinaPrestasiNonAkademik');
    }

    public function forceDelete(AuthUser $authUser, MasterFeeBinaPrestasiNonAkademik $masterFeeBinaPrestasiNonAkademik): bool
    {
        return $authUser->can('ForceDelete:MasterFeeBinaPrestasiNonAkademik');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:MasterFeeBinaPrestasiNonAkademik');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:MasterFeeBinaPrestasiNonAkademik');
    }

    public function replicate(AuthUser $authUser, MasterFeeBinaPrestasiNonAkademik $masterFeeBinaPrestasiNonAkademik): bool
    {
        return $authUser->can('Replicate:MasterFeeBinaPrestasiNonAkademik');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:MasterFeeBinaPrestasiNonAkademik');
    }

}