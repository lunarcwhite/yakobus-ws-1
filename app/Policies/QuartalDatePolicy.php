<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\QuartalDate;
use Illuminate\Auth\Access\HandlesAuthorization;

class QuartalDatePolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:QuartalDate');
    }

    public function view(AuthUser $authUser, QuartalDate $quartalDate): bool
    {
        return $authUser->can('View:QuartalDate');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:QuartalDate');
    }

    public function update(AuthUser $authUser, QuartalDate $quartalDate): bool
    {
        return $authUser->can('Update:QuartalDate');
    }

    public function delete(AuthUser $authUser, QuartalDate $quartalDate): bool
    {
        return $authUser->can('Delete:QuartalDate');
    }

    public function restore(AuthUser $authUser, QuartalDate $quartalDate): bool
    {
        return $authUser->can('Restore:QuartalDate');
    }

    public function forceDelete(AuthUser $authUser, QuartalDate $quartalDate): bool
    {
        return $authUser->can('ForceDelete:QuartalDate');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:QuartalDate');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:QuartalDate');
    }

    public function replicate(AuthUser $authUser, QuartalDate $quartalDate): bool
    {
        return $authUser->can('Replicate:QuartalDate');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:QuartalDate');
    }

}