<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\HonorBinaPrestasiNonAkademik;
use Illuminate\Auth\Access\HandlesAuthorization;

class HonorBinaPrestasiNonAkademikPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:HonorBinaPrestasiNonAkademik');
    }

    public function view(AuthUser $authUser, HonorBinaPrestasiNonAkademik $honorBinaPrestasiNonAkademik): bool
    {
        return $authUser->can('View:HonorBinaPrestasiNonAkademik');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:HonorBinaPrestasiNonAkademik');
    }

    public function update(AuthUser $authUser, HonorBinaPrestasiNonAkademik $honorBinaPrestasiNonAkademik): bool
    {
        return $authUser->can('Update:HonorBinaPrestasiNonAkademik');
    }

    public function delete(AuthUser $authUser, HonorBinaPrestasiNonAkademik $honorBinaPrestasiNonAkademik): bool
    {
        return $authUser->can('Delete:HonorBinaPrestasiNonAkademik');
    }

    public function restore(AuthUser $authUser, HonorBinaPrestasiNonAkademik $honorBinaPrestasiNonAkademik): bool
    {
        return $authUser->can('Restore:HonorBinaPrestasiNonAkademik');
    }

    public function forceDelete(AuthUser $authUser, HonorBinaPrestasiNonAkademik $honorBinaPrestasiNonAkademik): bool
    {
        return $authUser->can('ForceDelete:HonorBinaPrestasiNonAkademik');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:HonorBinaPrestasiNonAkademik');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:HonorBinaPrestasiNonAkademik');
    }

    public function replicate(AuthUser $authUser, HonorBinaPrestasiNonAkademik $honorBinaPrestasiNonAkademik): bool
    {
        return $authUser->can('Replicate:HonorBinaPrestasiNonAkademik');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:HonorBinaPrestasiNonAkademik');
    }

}