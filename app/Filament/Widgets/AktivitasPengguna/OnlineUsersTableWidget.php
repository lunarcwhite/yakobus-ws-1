<?php

namespace App\Filament\Widgets\AktivitasPengguna;

use App\Models\User;
use Carbon\Carbon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

class OnlineUsersTableWidget extends TableWidget
{
    use InteractsWithPageFilters;

    protected static bool $isLazy = false;

    protected ?string $pollingInterval = '30s';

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
        $cutoff = now()->subMinutes((int) config('session.lifetime', 120))->timestamp;

        $query = User::query()
            ->with(['organizations', 'roles', 'sessions' => function ($q) use ($cutoff) {
                $q->where('last_activity', '>=', $cutoff)->orderByDesc('last_activity');
            }])
            ->whereHas('sessions', function ($q) use ($cutoff) {
                $q->where('last_activity', '>=', $cutoff);
            })
            ->when($orgId, fn (Builder $q) => $q->whereHas('organizations', fn ($oq) => $oq->where('organization.id', $orgId)))
            ->when($roleId, fn (Builder $q) => $q->whereHas('roles', fn ($r) => $r->whereKey($roleId)));

        return $table
            ->query($query)
            ->heading('Pengguna Online Saat Ini')
            ->description('Pengguna dengan aktivitas dalam masa berlaku sesi')
            ->columns([
                TextColumn::make('index')->label('No')->rowIndex(),
                TextColumn::make('name')->label('Nama')->searchable()->sortable()->weight('semibold'),
                TextColumn::make('email')->label('Email')->searchable(),
                TextColumn::make('organizations.nama_organization')
                    ->label('Unit/Organisasi')
                    ->badge()
                    ->placeholder('-'),
                TextColumn::make('roles_names')
                    ->label('Role')
                    ->getStateUsing(fn ($record) => $record->getRoleNames()->join(', ') ?: '-'),
                TextColumn::make('latest_session')
                    ->label('IP Address')
                    ->getStateUsing(fn ($record) => $record->sessions->first()?->ip_address ?? '-'),
                TextColumn::make('last_active')
                    ->label('Aktivitas Terakhir')
                    ->getStateUsing(fn ($record) => optional($record->sessions->first())->last_activity
                        ? Carbon::createFromTimestamp((int) optional($record->sessions->first())->last_activity)->diffForHumans()
                        : '-'),
                TextColumn::make('session_count')
                    ->label('Sesi Aktif')
                    ->getStateUsing(fn ($record) => $record->sessions->count()),
            ])
            ->tap(fn (Table $table) => \App\Filament\Tables\TableReadability::apply(
                $table,
                textColumns: ['name', 'email', 'roles_names'],
                optionalColumns: ['latest_session'],
            ))
            ->paginated([10, 25, 50])
            ->defaultPaginationPageOption(10)
            ->filters([]);
    }
}
