<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\ProkerIsBinaPrestasi;
use Illuminate\Auth\Access\HandlesAuthorization;

class ProkerIsBinaPrestasiPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:ProkerIsBinaPrestasi');
    }

    public function view(AuthUser $authUser, ProkerIsBinaPrestasi $prokerIsBinaPrestasi): bool
    {
        return $authUser->can('View:ProkerIsBinaPrestasi');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:ProkerIsBinaPrestasi');
    }

    public function update(AuthUser $authUser, ProkerIsBinaPrestasi $prokerIsBinaPrestasi): bool
    {
        return $authUser->can('Update:ProkerIsBinaPrestasi');
    }

    public function delete(AuthUser $authUser, ProkerIsBinaPrestasi $prokerIsBinaPrestasi): bool
    {
        return $authUser->can('Delete:ProkerIsBinaPrestasi');
    }

    public function restore(AuthUser $authUser, ProkerIsBinaPrestasi $prokerIsBinaPrestasi): bool
    {
        return $authUser->can('Restore:ProkerIsBinaPrestasi');
    }

    public function forceDelete(AuthUser $authUser, ProkerIsBinaPrestasi $prokerIsBinaPrestasi): bool
    {
        return $authUser->can('ForceDelete:ProkerIsBinaPrestasi');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:ProkerIsBinaPrestasi');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:ProkerIsBinaPrestasi');
    }

    public function replicate(AuthUser $authUser, ProkerIsBinaPrestasi $prokerIsBinaPrestasi): bool
    {
        return $authUser->can('Replicate:ProkerIsBinaPrestasi');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:ProkerIsBinaPrestasi');
    }

}