<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\BiWeeklyDates;
use Illuminate\Auth\Access\HandlesAuthorization;

class BiWeeklyDatesPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:BiWeeklyDates');
    }

    public function view(AuthUser $authUser, BiWeeklyDates $biWeeklyDates): bool
    {
        return $authUser->can('View:BiWeeklyDates');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:BiWeeklyDates');
    }

    public function update(AuthUser $authUser, BiWeeklyDates $biWeeklyDates): bool
    {
        return $authUser->can('Update:BiWeeklyDates');
    }

    public function delete(AuthUser $authUser, BiWeeklyDates $biWeeklyDates): bool
    {
        return $authUser->can('Delete:BiWeeklyDates');
    }

    public function restore(AuthUser $authUser, BiWeeklyDates $biWeeklyDates): bool
    {
        return $authUser->can('Restore:BiWeeklyDates');
    }

    public function forceDelete(AuthUser $authUser, BiWeeklyDates $biWeeklyDates): bool
    {
        return $authUser->can('ForceDelete:BiWeeklyDates');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:BiWeeklyDates');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:BiWeeklyDates');
    }

    public function replicate(AuthUser $authUser, BiWeeklyDates $biWeeklyDates): bool
    {
        return $authUser->can('Replicate:BiWeeklyDates');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:BiWeeklyDates');
    }

}