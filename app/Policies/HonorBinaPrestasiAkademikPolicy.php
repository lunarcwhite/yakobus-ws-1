<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\HonorBinaPrestasiAkademik;
use Illuminate\Auth\Access\HandlesAuthorization;

class HonorBinaPrestasiAkademikPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:HonorBinaPrestasiAkademik');
    }

    public function view(AuthUser $authUser, HonorBinaPrestasiAkademik $honorBinaPrestasiAkademik): bool
    {
        return $authUser->can('View:HonorBinaPrestasiAkademik');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:HonorBinaPrestasiAkademik');
    }

    public function update(AuthUser $authUser, HonorBinaPrestasiAkademik $honorBinaPrestasiAkademik): bool
    {
        return $authUser->can('Update:HonorBinaPrestasiAkademik');
    }

    public function delete(AuthUser $authUser, HonorBinaPrestasiAkademik $honorBinaPrestasiAkademik): bool
    {
        return $authUser->can('Delete:HonorBinaPrestasiAkademik');
    }

    public function restore(AuthUser $authUser, HonorBinaPrestasiAkademik $honorBinaPrestasiAkademik): bool
    {
        return $authUser->can('Restore:HonorBinaPrestasiAkademik');
    }

    public function forceDelete(AuthUser $authUser, HonorBinaPrestasiAkademik $honorBinaPrestasiAkademik): bool
    {
        return $authUser->can('ForceDelete:HonorBinaPrestasiAkademik');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:HonorBinaPrestasiAkademik');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:HonorBinaPrestasiAkademik');
    }

    public function replicate(AuthUser $authUser, HonorBinaPrestasiAkademik $honorBinaPrestasiAkademik): bool
    {
        return $authUser->can('Replicate:HonorBinaPrestasiAkademik');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:HonorBinaPrestasiAkademik');
    }

}