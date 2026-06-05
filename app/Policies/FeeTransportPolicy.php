<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\FeeTransport;
use Illuminate\Auth\Access\HandlesAuthorization;

class FeeTransportPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:FeeTransport');
    }

    public function view(AuthUser $authUser, FeeTransport $feeTransport): bool
    {
        return $authUser->can('View:FeeTransport');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:FeeTransport');
    }

    public function update(AuthUser $authUser, FeeTransport $feeTransport): bool
    {
        return $authUser->can('Update:FeeTransport');
    }

    public function delete(AuthUser $authUser, FeeTransport $feeTransport): bool
    {
        return $authUser->can('Delete:FeeTransport');
    }

    public function restore(AuthUser $authUser, FeeTransport $feeTransport): bool
    {
        return $authUser->can('Restore:FeeTransport');
    }

    public function forceDelete(AuthUser $authUser, FeeTransport $feeTransport): bool
    {
        return $authUser->can('ForceDelete:FeeTransport');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:FeeTransport');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:FeeTransport');
    }

    public function replicate(AuthUser $authUser, FeeTransport $feeTransport): bool
    {
        return $authUser->can('Replicate:FeeTransport');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:FeeTransport');
    }

}