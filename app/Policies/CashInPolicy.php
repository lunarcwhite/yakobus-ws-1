<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\CashIn;
use Illuminate\Auth\Access\HandlesAuthorization;

class CashInPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:CashIn');
    }

    public function view(AuthUser $authUser, CashIn $cashIn): bool
    {
        return $authUser->can('View:CashIn');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:CashIn');
    }

    public function update(AuthUser $authUser, CashIn $cashIn): bool
    {
        return $authUser->can('Update:CashIn');
    }

    public function delete(AuthUser $authUser, CashIn $cashIn): bool
    {
        return $authUser->can('Delete:CashIn');
    }

    public function restore(AuthUser $authUser, CashIn $cashIn): bool
    {
        return $authUser->can('Restore:CashIn');
    }

    public function forceDelete(AuthUser $authUser, CashIn $cashIn): bool
    {
        return $authUser->can('ForceDelete:CashIn');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:CashIn');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:CashIn');
    }

    public function replicate(AuthUser $authUser, CashIn $cashIn): bool
    {
        return $authUser->can('Replicate:CashIn');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:CashIn');
    }

}