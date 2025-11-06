<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\Darci;
use Illuminate\Auth\Access\HandlesAuthorization;

class DarciPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:Darci');
    }

    public function view(AuthUser $authUser, Darci $darci): bool
    {
        return $authUser->can('View:Darci');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:Darci');
    }

    public function update(AuthUser $authUser, Darci $darci): bool
    {
        return $authUser->can('Update:Darci');
    }

    public function delete(AuthUser $authUser, Darci $darci): bool
    {
        return $authUser->can('Delete:Darci');
    }

    public function restore(AuthUser $authUser, Darci $darci): bool
    {
        return $authUser->can('Restore:Darci');
    }

    public function forceDelete(AuthUser $authUser, Darci $darci): bool
    {
        return $authUser->can('ForceDelete:Darci');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:Darci');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:Darci');
    }

    public function replicate(AuthUser $authUser, Darci $darci): bool
    {
        return $authUser->can('Replicate:Darci');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:Darci');
    }

}