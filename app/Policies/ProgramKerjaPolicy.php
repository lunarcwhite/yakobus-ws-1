<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\ProgramKerja;
use Illuminate\Auth\Access\HandlesAuthorization;

class ProgramKerjaPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:ProgramKerja');
    }

    public function view(AuthUser $authUser, ProgramKerja $programKerja): bool
    {
        return $authUser->can('View:ProgramKerja');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:ProgramKerja');
    }

    public function update(AuthUser $authUser, ProgramKerja $programKerja): bool
    {
        if (! $authUser->can('Update:ProgramKerja')) {
            return false;
        }

        if ($authUser->hasActiveRole(['SUPER_ADMIN', 'PLH'])) {
            return true;
        }

        if (in_array($programKerja->id_organization, $authUser->organizationIds())) {
            return true;
        }

        $employeeId = $authUser->employee?->id;
        if ($employeeId && $programKerja->aktor()->where('id_employee', $employeeId)->where(function ($q) {
            $picId = \App\Slug\PicProject::getId();
            if ($picId) {
                $q->where('id_peran', $picId);
            }
            $q->orWhereHas('peran', fn($pq) => $pq->where('peran', 'PIC Project'));
        })->exists()) {
            return true;
        }

        return false;
    }

    public function delete(AuthUser $authUser, ProgramKerja $programKerja): bool
    {
        if (! $authUser->can('Delete:ProgramKerja')) {
            return false;
        }

        if ($authUser->hasActiveRole(['SUPER_ADMIN', 'PLH'])) {
            return true;
        }

        return in_array($programKerja->id_organization, $authUser->organizationIds());
    }

    public function restore(AuthUser $authUser, ProgramKerja $programKerja): bool
    {
        return $authUser->can('Restore:ProgramKerja');
    }

    public function forceDelete(AuthUser $authUser, ProgramKerja $programKerja): bool
    {
        return $authUser->can('ForceDelete:ProgramKerja');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:ProgramKerja');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:ProgramKerja');
    }

    public function replicate(AuthUser $authUser, ProgramKerja $programKerja): bool
    {
        return $authUser->can('Replicate:ProgramKerja');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:ProgramKerja');
    }

}