<?php

namespace App\Utils\ProgramKerja;

use Illuminate\Database\Eloquent\Builder;
use App\Models\ProgramKerja;
use App\Models\Organization;
use App\Utils\Database\QueryUtils;
use Illuminate\Support\Collection;

class ProgramKerjaStat
{
    public static function getProkerPerUnit(array $filters = []): Collection
    {
        $user = auth()->user();

        return Organization::whereNotIn('nama_organization', ['Executive Director', 'FO'])
            ->withCount(['programKerja' => function ($q) use ($filters, $user) {
                // Terapkan filter status jika ada
                if (isset($filters['status_approval'])) {
                    $q->where('status_approval', $filters['status_approval']);
                }

                // Jika bukan admin, pastikan hanya menghitung milik sendiri atau undangan
                if (!$user->hasRole(['PLH', 'SUPER_ADMIN'])) {
                    $q->where('id_organization', $user->id_organization);
                }
            }])
            ->get()
            ->map(fn($org) => [
                'name'  => $org->nama_organization,
                'count' => $org->program_kerja_count,
            ])
            ->sortByDesc('count')
            ->values();
    }

    public static function getProgramKerjaStats(array $filters = []): Builder
    {
        $user = auth()->user();
        $programKerja = ProgramKerja::query();
        $query = QueryUtils::applyAccessControl($programKerja);

        if (!empty($filters['organization_id'])) {
            $query->where('id_organization', $filters['organization_id']);
        } else if (!$user->hasRole(['PLH', 'SUPER_ADMIN', 'PIC'])) {
            $query->where('id_organization', $user->id_organization);
        }

        if (isset($filters['status_approval'])) {
            if (is_array($filters['status_approval'])) {
                $query->whereIn('status_approval', $filters['status_approval']);
            } else {
                $query->where('status_approval', $filters['status_approval']);
            }
        }

        return $query;
    }

    public static function getTrendData(Builder $query, int $days = 7): array
    {
        $data = $query->clone()
            ->where('created_at', '>=', now()->subDays($days))
            ->selectRaw('DATE(created_at) as date, count(*) as count')
            ->groupBy('date')
            ->pluck('count', 'date')
            ->toArray();

        $trend = [];
        for ($i = $days - 1; $i >= 0; $i--) {
            $date = now()->subDays($i)->format('Y-m-d');
            $trend[] = $data[$date] ?? 0;
        }

        return $trend;
    }
}
