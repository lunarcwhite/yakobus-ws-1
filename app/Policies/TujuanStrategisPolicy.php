<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\TujuanStrategis;
use Illuminate\Auth\Access\HandlesAuthorization;

class TujuanStrategisPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:TujuanStrategis');
    }

    public function view(AuthUser $authUser, TujuanStrategis $tujuanStrategis): bool
    {
        return $authUser->can('View:TujuanStrategis');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:TujuanStrategis');
    }

    public function update(AuthUser $authUser, TujuanStrategis $tujuanStrategis): bool
    {
        return $authUser->can('Update:TujuanStrategis');
    }

    public function delete(AuthUser $authUser, TujuanStrategis $tujuanStrategis): bool
    {
        return $authUser->can('Delete:TujuanStrategis');
    }

    public function restore(AuthUser $authUser, TujuanStrategis $tujuanStrategis): bool
    {
        return $authUser->can('Restore:TujuanStrategis');
    }

    public function forceDelete(AuthUser $authUser, TujuanStrategis $tujuanStrategis): bool
    {
        return $authUser->can('ForceDelete:TujuanStrategis');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:TujuanStrategis');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:TujuanStrategis');
    }

    public function replicate(AuthUser $authUser, TujuanStrategis $tujuanStrategis): bool
    {
        return $authUser->can('Replicate:TujuanStrategis');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:TujuanStrategis');
    }

}