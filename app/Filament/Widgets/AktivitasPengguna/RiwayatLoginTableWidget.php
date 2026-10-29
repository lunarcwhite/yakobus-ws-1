<?php

namespace App\Filament\Widgets\AktivitasPengguna;

use App\Models\Session;
use Carbon\Carbon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Filament\Widgets\TableWidget;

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

        $query = Session::query()
            ->with(['user.organizations', 'user.roles'])
            ->whereNotNull('user_id')
            ->when($orgId, fn ($q) => $q->whereHas('user.organizations', fn ($orgQuery) => $orgQuery->where('organization.id', $orgId)))
            ->when($roleId, fn ($q) => $q->whereHas('user.roles', fn ($roleQuery) => $roleQuery->whereKey($roleId)))
            ->orderByDesc('last_activity');

        // Use a model-backed query because Filament Table::query() requires Eloquent Builder.
        // Session payload is intentionally not selected or rendered: it contains sensitive tokens.
        $query->select([
            'sessions.id',
            'sessions.user_id',
            'sessions.ip_address',
            'sessions.user_agent',
            'sessions.last_activity',
        ]);

        return $table
            ->query($query)
            ->heading('Riwayat Sesi Pengguna')
            ->description('Data sesi semua pengguna — aktif maupun historis')
            ->columns([
                TextColumn::make('index')->label('No')->rowIndex(),
                TextColumn::make('user.name')->label('Nama')->searchable()->sortable()->weight('semibold'),
                TextColumn::make('user.email')->label('Email')->searchable(),
                TextColumn::make('user.organizations.nama_organization')
                    ->label('Unit/Organisasi')
                    ->badge()
                    ->placeholder('-'),
                TextColumn::make('user_roles')
                    ->label('Role')
                    ->getStateUsing(fn ($record) => $record->user?->getRoleNames()->join(', ') ?: '-'),
                TextColumn::make('ip_address')->label('IP Address')->placeholder('-'),
                TextColumn::make('last_activity')
                    ->label('Aktivitas Terakhir')
                    ->getStateUsing(fn ($record) => Carbon::createFromTimestamp((int) $record->last_activity)->translatedFormat('d M Y H:i'))
                    ->sortable(),
                TextColumn::make('user_agent')
                    ->label('Perangkat')
                    ->tooltip(fn ($state) => $state),
            ])
            ->tap(fn (Table $table) => \App\Filament\Tables\TableReadability::apply(
                $table,
                textColumns: ['user.name', 'user.email', 'user_roles', 'user_agent'],
                optionalColumns: ['ip_address', 'user_agent'],
            ))
            ->paginated([10, 25, 50])
            ->defaultPaginationPageOption(10)
            ->filters([]);
    }
}
