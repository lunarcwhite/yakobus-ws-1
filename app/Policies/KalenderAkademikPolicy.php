<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\KalenderAkademik;
use Illuminate\Auth\Access\HandlesAuthorization;

class KalenderAkademikPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:KalenderAkademik');
    }

    public function view(AuthUser $authUser, KalenderAkademik $kalenderAkademik): bool
    {
        return $authUser->can('View:KalenderAkademik');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:KalenderAkademik');
    }

    public function update(AuthUser $authUser, KalenderAkademik $kalenderAkademik): bool
    {
        return $authUser->can('Update:KalenderAkademik');
    }

    public function delete(AuthUser $authUser, KalenderAkademik $kalenderAkademik): bool
    {
        return $authUser->can('Delete:KalenderAkademik');
    }

    public function restore(AuthUser $authUser, KalenderAkademik $kalenderAkademik): bool
    {
        return $authUser->can('Restore:KalenderAkademik');
    }

    public function forceDelete(AuthUser $authUser, KalenderAkademik $kalenderAkademik): bool
    {
        return $authUser->can('ForceDelete:KalenderAkademik');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:KalenderAkademik');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:KalenderAkademik');
    }

    public function replicate(AuthUser $authUser, KalenderAkademik $kalenderAkademik): bool
    {
        return $authUser->can('Replicate:KalenderAkademik');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:KalenderAkademik');
    }

}