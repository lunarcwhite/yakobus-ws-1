<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\ActivityLogSetting;
use Illuminate\Auth\Access\HandlesAuthorization;

class ActivityLogSettingPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:ActivityLogSetting');
    }

    public function view(AuthUser $authUser, ActivityLogSetting $activityLogSetting): bool
    {
        return $authUser->can('View:ActivityLogSetting');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:ActivityLogSetting');
    }

    public function update(AuthUser $authUser, ActivityLogSetting $activityLogSetting): bool
    {
        return $authUser->can('Update:ActivityLogSetting');
    }

    public function delete(AuthUser $authUser, ActivityLogSetting $activityLogSetting): bool
    {
        return $authUser->can('Delete:ActivityLogSetting');
    }

    public function restore(AuthUser $authUser, ActivityLogSetting $activityLogSetting): bool
    {
        return $authUser->can('Restore:ActivityLogSetting');
    }

    public function forceDelete(AuthUser $authUser, ActivityLogSetting $activityLogSetting): bool
    {
        return $authUser->can('ForceDelete:ActivityLogSetting');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:ActivityLogSetting');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:ActivityLogSetting');
    }

    public function replicate(AuthUser $authUser, ActivityLogSetting $activityLogSetting): bool
    {
        return $authUser->can('Replicate:ActivityLogSetting');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:ActivityLogSetting');
    }

}