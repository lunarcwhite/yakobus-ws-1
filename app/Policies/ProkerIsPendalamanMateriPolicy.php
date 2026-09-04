<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\ProkerIsPendalamanMateri;
use Illuminate\Auth\Access\HandlesAuthorization;

class ProkerIsPendalamanMateriPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:ProkerIsPendalamanMateri');
    }

    public function view(AuthUser $authUser, ProkerIsPendalamanMateri $prokerIsPendalamanMateri): bool
    {
        return $authUser->can('View:ProkerIsPendalamanMateri');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:ProkerIsPendalamanMateri');
    }

    public function update(AuthUser $authUser, ProkerIsPendalamanMateri $prokerIsPendalamanMateri): bool
    {
        return $authUser->can('Update:ProkerIsPendalamanMateri');
    }

    public function delete(AuthUser $authUser, ProkerIsPendalamanMateri $prokerIsPendalamanMateri): bool
    {
        return $authUser->can('Delete:ProkerIsPendalamanMateri');
    }

    public function restore(AuthUser $authUser, ProkerIsPendalamanMateri $prokerIsPendalamanMateri): bool
    {
        return $authUser->can('Restore:ProkerIsPendalamanMateri');
    }

    public function forceDelete(AuthUser $authUser, ProkerIsPendalamanMateri $prokerIsPendalamanMateri): bool
    {
        return $authUser->can('ForceDelete:ProkerIsPendalamanMateri');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:ProkerIsPendalamanMateri');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:ProkerIsPendalamanMateri');
    }

    public function replicate(AuthUser $authUser, ProkerIsPendalamanMateri $prokerIsPendalamanMateri): bool
    {
        return $authUser->can('Replicate:ProkerIsPendalamanMateri');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:ProkerIsPendalamanMateri');
    }
}
