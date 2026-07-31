<?php

namespace App\Filament\Widgets\AktivitasPengguna;

use App\Models\User;
use Carbon\Carbon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class RiwayatLoginTableWidget extends TableWidget
{
    use InteractsWithPageFilters;

    protected static bool $isLazy = true;

    protected string|int|array $columnSpan = 'full';

    protected string $view = 'filament.widgets.custom-table-widget';

    public function __get($property): mixed
    {
        if ($property === 'filters') {
            return $this->pageFilters ?? [];
        }

        if ($property === 'table') {
            return $this->getTable();
        }

        return parent::__get($property);
    }

    public function getTable(): Table
    {
        if (! isset($this->table)) {
            $this->table = $this->table($this->makeTable());
        }

        return $this->table;
    }

    public function table(Table $table): Table
    {
        $orgId = $this->filters['organization_id'] ?? null;
        $roleId = $this->filters['role_filter'] ?? null;

        $query = DB::table('sessions')
            ->join('users', 'users.id', '=', 'sessions.user_id')
            ->leftJoin('organization', 'organization.id', '=', 'users.id_organization')
            ->whereNotNull('sessions.user_id')
            ->when($orgId, fn ($q) => $q->where('users.id_organization', $orgId))
            ->when($roleId, function ($q) use ($roleId) {
                $q->join('model_has_roles', function ($join) use ($roleId) {
                    $join->on('model_has_roles.model_id', '=', 'users.id')
                        ->where('model_has_roles.model_type', User::class)
                        ->where('model_has_roles.role_id', $roleId);
                });
            })
            ->select([
                'sessions.id as session_id',
                'users.id as user_id',
                'users.name',
                'users.email',
                'organization.nama_organization',
                'sessions.ip_address',
                'sessions.user_agent',
                'sessions.last_activity',
            ])
            ->orderByDesc('sessions.last_activity');

        return $table
            ->query($query)
            ->heading('Riwayat Sesi Pengguna')
            ->description('Data sesi semua pengguna — aktif maupun historis')
            ->columns([
                TextColumn::make('index')->label('No')->rowIndex(),
                TextColumn::make('name')->label('Nama')->searchable()->sortable()->weight('semibold'),
                TextColumn::make('email')->label('Email')->searchable(),
                TextColumn::make('nama_organization')->label('Unit/Organisasi')->placeholder('-'),
                TextColumn::make('user_roles')
                    ->label('Role')
                    ->getStateUsing(fn ($record) => optional(User::find($record->user_id))->getRoleNames()->join(', ') ?: '-'),
                TextColumn::make('ip_address')->label('IP Address')->placeholder('-'),
                TextColumn::make('last_activity')
                    ->label('Aktivitas Terakhir')
                    ->getStateUsing(fn ($record) => Carbon::createFromTimestamp((int) $record->last_activity)->translatedFormat('d M Y H:i'))
                    ->sortable(),
                TextColumn::make('user_agent')
                    ->label('Perangkat')
                    ->limit(50)
                    ->tooltip(fn ($state) => $state),
            ])
            ->paginated([10, 25, 50])
            ->defaultPaginationPageOption(10)
            ->filters([]);
    }
}
