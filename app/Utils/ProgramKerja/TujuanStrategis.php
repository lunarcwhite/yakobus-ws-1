<?php

namespace App\Utils\ProgramKerja;

use Illuminate\Database\Eloquent\Builder;
use App\Models\TujuanStrategis as TujuanStrategisModel;

class TujuanStrategis
{
    public static function getTujuanStrategisStats(): Builder
    {
        $user = auth()->user();
        $isPrivileged = $user->hasRole(['PLH', 'SUPER_ADMIN']);

        return TujuanStrategisModel::query()
            ->withCount(['programKerja' => function ($query) use ($user, $isPrivileged) {
                if (!$isPrivileged) {
                    $query->whereIn('id_organization', $user->organizationIds());
                }
            }])
            ->when($isPrivileged, function ($query) {
                $query->with(['programKerja.organization' => function ($q) {
                    $q->select('id', 'nama_organization');
                }]);
            });
    }

    public static function getCountTujuanWithPrograms(): int
    {
        $user = auth()->user();
        $isPrivileged = $user->hasRole(['PLH', 'SUPER_ADMIN']);

        return TujuanStrategisModel::query()
            ->whereHas('programKerja', function ($query) use ($user, $isPrivileged) {
                if (! $isPrivileged) {
                    $query->whereIn('id_organization', $user->organizationIds());
                }
            })->count();
    }
}
