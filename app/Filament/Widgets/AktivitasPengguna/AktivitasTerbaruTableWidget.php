<?php

namespace App\Filament\Widgets\AktivitasPengguna;

use App\Models\User;
use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Filament\Widgets\TableWidget;
use Spatie\Activitylog\Models\Activity;

class AktivitasTerbaruTableWidget extends TableWidget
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
        $timeRange = $this->filters['time_range'] ?? 'today';

        $query = Activity::query()
            ->where('causer_type', User::class)
            ->whereNotNull('causer_id')
            ->with([
                'causer' => function (\Illuminate\Database\Eloquent\Relations\MorphTo $morphTo) {
                    $morphTo->morphWith([
                        User::class => ['organizations', 'roles'],
                    ]);
                },
            ])
            ->when($timeRange === 'today', fn ($q) => $q->where('created_at', '>=', now()->startOfDay()))
            ->when($timeRange === 'week', fn ($q) => $q->where('created_at', '>=', now()->subDays(7)))
            ->when($timeRange === 'month', fn ($q) => $q->where('created_at', '>=', now()->subDays(30)))
            ->when($orgId, fn ($q) => $q->whereHasMorph('causer', [User::class], fn ($causer) => $causer->whereHas('organizations', fn ($oq) => $oq->where('organization.id', $orgId))))
            ->when($roleId, fn ($q) => $q->whereHasMorph('causer', [User::class], fn ($roles) => $roles->whereHas('roles', fn ($rq) => $rq->whereKey($roleId))))
            ->latest('created_at');

        return $table
            ->query($query)
            ->heading('Aktivitas Pengguna Terbaru')
            ->description('Aktivitas yang dilakukan pengguna berdasarkan activity log')
            ->columns([
                TextColumn::make('index')->label('No')->rowIndex(),
                TextColumn::make('created_at')->label('Waktu')->dateTime('d M Y H:i')->sortable(),
                TextColumn::make('causer.name')->label('Pengguna')->searchable()->placeholder('-'),
                TextColumn::make('causer_unit')
                    ->label('Unit')
                    ->badge()
                    ->getStateUsing(fn ($record) => $record->causer instanceof User ? ($record->causer->organizations->pluck('nama_organization')->all() ?: ($record->causer->unitName() ? [$record->causer->unitName()] : ['-'])) : '-'),
                TextColumn::make('causer_roles')
                    ->label('Role')
                    ->getStateUsing(fn ($record) => $record->causer?->getRoleNames()->join(', ') ?: '-'),
                TextColumn::make('log_name')->label('Kategori')->badge()->color('gray')->placeholder('-'),
                TextColumn::make('description')->label('Deskripsi')->wrap()->searchable(),
                TextColumn::make('subject_info')
                    ->label('Subjek')
                    ->getStateUsing(function ($record) {
                        if (! $record->subject_type || ! $record->subject_id) {
                            return '-';
                        }

                        return class_basename($record->subject_type).' #'.$record->subject_id;
                    }),
            ])
            ->tap(fn (Table $table) => \App\Filament\Tables\TableReadability::apply(
                $table,
                textColumns: ['causer.name', 'causer_roles', 'description', 'subject_info'],
                optionalColumns: ['causer_roles', 'subject_info'],
            ))
            ->actions([
                Action::make('detail')
                    ->label('Detail')
                    ->icon(Heroicon::Eye)
                    ->color('gray')
                    ->modalWidth('4xl')
                    ->modalHeading(fn ($record) => $record->description ?? 'Detail Aktivitas')
                    ->modalDescription(fn ($record) => ($record->created_at?->translatedFormat('d F Y H:i:s') ?? '') . ' • Oleh: ' . ($record->causer?->name ?? 'System'))
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Tutup')
                    ->modalContent(fn ($record) => view('filament.widgets.activity-log-detail-modal', [
                        'record' => $record,
                        'properties' => $record->properties ?? [],
                    ])),
            ])
            ->paginated([10, 25, 50])
            ->defaultPaginationPageOption(10)
            ->filters([]);
    }
}
