<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\ProgramKerjaInvestasi;
use Illuminate\Auth\Access\HandlesAuthorization;

class ProgramKerjaInvestasiPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:ProgramKerjaInvestasi');
    }

    public function view(AuthUser $authUser, ProgramKerjaInvestasi $programKerjaInvestasi): bool
    {
        return $authUser->can('View:ProgramKerjaInvestasi');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:ProgramKerjaInvestasi');
    }

    public function update(AuthUser $authUser, ProgramKerjaInvestasi $programKerjaInvestasi): bool
    {
        return $authUser->can('Update:ProgramKerjaInvestasi');
    }

    public function delete(AuthUser $authUser, ProgramKerjaInvestasi $programKerjaInvestasi): bool
    {
        return $authUser->can('Delete:ProgramKerjaInvestasi');
    }

    public function restore(AuthUser $authUser, ProgramKerjaInvestasi $programKerjaInvestasi): bool
    {
        return $authUser->can('Restore:ProgramKerjaInvestasi');
    }

    public function forceDelete(AuthUser $authUser, ProgramKerjaInvestasi $programKerjaInvestasi): bool
    {
        return $authUser->can('ForceDelete:ProgramKerjaInvestasi');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:ProgramKerjaInvestasi');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:ProgramKerjaInvestasi');
    }

    public function replicate(AuthUser $authUser, ProgramKerjaInvestasi $programKerjaInvestasi): bool
    {
        return $authUser->can('Replicate:ProgramKerjaInvestasi');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:ProgramKerjaInvestasi');
    }

}