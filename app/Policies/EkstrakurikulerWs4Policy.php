<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\EkstrakurikulerWs4;
use Illuminate\Auth\Access\HandlesAuthorization;

class EkstrakurikulerWs4Policy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:EkstrakurikulerWs4');
    }

    public function view(AuthUser $authUser, EkstrakurikulerWs4 $ekstrakurikulerWs4): bool
    {
        return $authUser->can('View:EkstrakurikulerWs4');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:EkstrakurikulerWs4');
    }

    public function update(AuthUser $authUser, EkstrakurikulerWs4 $ekstrakurikulerWs4): bool
    {
        return $authUser->can('Update:EkstrakurikulerWs4');
    }

    public function delete(AuthUser $authUser, EkstrakurikulerWs4 $ekstrakurikulerWs4): bool
    {
        return $authUser->can('Delete:EkstrakurikulerWs4');
    }

    public function restore(AuthUser $authUser, EkstrakurikulerWs4 $ekstrakurikulerWs4): bool
    {
        return $authUser->can('Restore:EkstrakurikulerWs4');
    }

    public function forceDelete(AuthUser $authUser, EkstrakurikulerWs4 $ekstrakurikulerWs4): bool
    {
        return $authUser->can('ForceDelete:EkstrakurikulerWs4');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:EkstrakurikulerWs4');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:EkstrakurikulerWs4');
    }

    public function replicate(AuthUser $authUser, EkstrakurikulerWs4 $ekstrakurikulerWs4): bool
    {
        return $authUser->can('Replicate:EkstrakurikulerWs4');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:EkstrakurikulerWs4');
    }

}