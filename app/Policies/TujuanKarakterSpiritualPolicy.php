<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\TujuanKarakterSpiritual;
use Illuminate\Auth\Access\HandlesAuthorization;

class TujuanKarakterSpiritualPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:TujuanKarakterSpiritual');
    }

    public function view(AuthUser $authUser, TujuanKarakterSpiritual $tujuanKarakterSpiritual): bool
    {
        return $authUser->can('View:TujuanKarakterSpiritual');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:TujuanKarakterSpiritual');
    }

    public function update(AuthUser $authUser, TujuanKarakterSpiritual $tujuanKarakterSpiritual): bool
    {
        return $authUser->can('Update:TujuanKarakterSpiritual');
    }

    public function delete(AuthUser $authUser, TujuanKarakterSpiritual $tujuanKarakterSpiritual): bool
    {
        return $authUser->can('Delete:TujuanKarakterSpiritual');
    }

    public function restore(AuthUser $authUser, TujuanKarakterSpiritual $tujuanKarakterSpiritual): bool
    {
        return $authUser->can('Restore:TujuanKarakterSpiritual');
    }

    public function forceDelete(AuthUser $authUser, TujuanKarakterSpiritual $tujuanKarakterSpiritual): bool
    {
        return $authUser->can('ForceDelete:TujuanKarakterSpiritual');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:TujuanKarakterSpiritual');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:TujuanKarakterSpiritual');
    }

    public function replicate(AuthUser $authUser, TujuanKarakterSpiritual $tujuanKarakterSpiritual): bool
    {
        return $authUser->can('Replicate:TujuanKarakterSpiritual');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:TujuanKarakterSpiritual');
    }

}