<?php

namespace App\Filament\Widgets\AktivitasPengguna;

use App\Models\User;
use App\Utils\Cache\CacheStd;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Schemas\Components\Group;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\DB;

class StatsOverviewAktivitasPengguna extends BaseWidget
{
    use HasPageShield;
    use InteractsWithPageFilters;

    protected static bool $isLazy = true;

    protected ?string $pollingInterval = null;

    public function __get($property): mixed
    {
        if ($property === 'filters') {
            return $this->pageFilters ?? [];
        }

        return parent::__get($property);
    }

    protected function getStats(): array
    {
        $orgId = $this->filters['organization_id'] ?? null;
        $roleId = $this->filters['role_filter'] ?? null;
        $cacheKey = CacheStd::key('aktivitas_pengguna_stats', auth()->id(), $orgId ?? 'all', $roleId ?? 'all');

        [$totalUsers, $onlineNow, $activeToday, $activeWeek] = CacheStd::remember($cacheKey, function () use ($orgId, $roleId) {
            $users = User::query();
            $this->applyUserFilters($users, $orgId, $roleId);
            $totalUsers = $users->count();

            $sessionCount = function (int $cutoff) use ($orgId, $roleId): int {
                $query = DB::table('sessions')
                    ->join('users', 'users.id', '=', 'sessions.user_id')
                    ->whereNotNull('sessions.user_id')
                    ->where('sessions.last_activity', '>=', $cutoff);

                if ($orgId) {
                    $query->join('user_organization', 'user_organization.id_user', '=', 'users.id')
                        ->where('user_organization.id_organization', $orgId);
                }
                if ($roleId) {
                    $query->join('model_has_roles', function ($join) use ($roleId) {
                        $join->on('model_has_roles.model_id', '=', 'users.id')
                            ->where('model_has_roles.model_type', User::class)
                            ->where('model_has_roles.role_id', $roleId);
                    });
                }

                return (int) $query->distinct()->count('sessions.user_id');
            };

            return [
                $totalUsers,
                $sessionCount(now()->subMinutes((int) config('session.lifetime', 120))->timestamp),
                $sessionCount(now()->startOfDay()->timestamp),
                $sessionCount(now()->subDays(7)->timestamp),
            ];
        }, 3);

        return [
            Group::make([
                Stat::make('Total Pengguna', $totalUsers)
                    ->color('primary')
                    ->description('Total user terdaftar')
                    ->descriptionIcon('heroicon-m-users'),
                Stat::make('Online Saat Ini', $onlineNow)
                    ->color('success')
                    ->description('Aktif dalam masa sesi')
                    ->descriptionIcon('heroicon-m-bolt'),
                Stat::make('Aktif Hari Ini', $activeToday)
                    ->color('info')
                    ->description('Memiliki sesi aktif hari ini')
                    ->descriptionIcon('heroicon-m-calendar-days'),
                Stat::make('Aktif 7 Hari', $activeWeek)
                    ->color('warning')
                    ->description('Memiliki sesi aktif 7 hari terakhir')
                    ->descriptionIcon('heroicon-m-clock'),
            ])->columns(4)->columnSpanFull(),
        ];
    }

    private function applyUserFilters($query, $orgId, $roleId): void
    {
        $query->when($orgId, fn ($q) => $q->whereHas('organizations', fn ($oq) => $oq->where('organization.id', $orgId)));
        $query->when($roleId, fn ($q) => $q->whereHas('roles', fn ($roleQuery) => $roleQuery->whereKey($roleId)));
    }
}
