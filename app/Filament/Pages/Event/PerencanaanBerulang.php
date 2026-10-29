<?php

namespace App\Filament\Pages\Event;

use App\Enums\StatusFrekuensi;
use App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\TanggalFrekuensiPelaksanaanProjectResource;
use App\Models\TanggalFrekuensiPelaksanaanProject;
use App\Utils\Database\QueryUtils;
use BackedEnum;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Actions\Action;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Grouping\Group;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class PerencanaanBerulang extends Page implements HasTable
{
    use HasPageShield;
    use InteractsWithTable;

    protected string $view = 'filament.pages.event.perencanaan-berulang';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::CalendarDays;

    protected static string|UnitEnum|null $navigationGroup = 'Perencanaan Project';

    protected static ?int $navigationSort = 91;

    protected static ?string $title = 'Perencanaan Berulang';

    protected function getHeaderActions(): array
    {
        return [
            \App\Utils\Help\ContextualHelpAction::forPage(static::class),
            ...parent::getHeaderActions(),
        ];
    }

    public static function shouldRegisterNavigation(): bool
    {
        return false;
    }

    public function table(Table $table): Table
    {
        $multiTanggalStatuses = [
            StatusFrekuensi::Bulanan,
            StatusFrekuensi::Bulan2,
            StatusFrekuensi::Kuartal,
        ];

        $query = TanggalFrekuensiPelaksanaanProject::query()
            ->whereHas('tanggalPelaksanaanKegiatan', function (Builder $q) use ($multiTanggalStatuses) {
                $q->whereIn('frekuensi', $multiTanggalStatuses);
            });

        QueryUtils::applyAccessControl($query, 'tanggalPelaksanaanKegiatan.programKerja');

        return $table
            ->query($query)
            ->recordTitleAttribute('tanggal_mulai')
            ->striped()
            ->groups([
                Group::make('tanggalPelaksanaanKegiatan.nama_kegiatan')
                    ->label('Nama Event')
                    ->collapsible(),
            ])
            ->defaultGroup('tanggalPelaksanaanKegiatan.nama_kegiatan')
            ->columns([
                TextColumn::make('tanggal_mulai')
                    ->date('d M Y')
                    ->sortable(),
                TextColumn::make('tanggal_selesai')
                    ->date('d M Y')
                    ->sortable(),
                TextColumn::make('jam_mulai')
                    ->time()
                    ->sortable(),
                TextColumn::make('jam_selesai')
                    ->time()
                    ->sortable(),
                TextColumn::make('status_perencanaan')
                    ->label('Status Perencanaan')
                    ->badge()
                    ->color(fn($state) => $state?->getColor() ?? 'gray')
                    ->formatStateUsing(fn($state) => $state?->getLabel() ?? 'Belum Diajukan')
                    ->sortable(),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->tap(fn (Table $table) => \App\Filament\Tables\TableReadability::apply(
                $table,
                textColumns: [],
            ))
            ->recordActions([
                Action::make('lihat_perencanaan')
                    ->button()
                    ->color('info')
                    ->label('Lihat perencanaan')
                    ->url(fn($record) => TanggalFrekuensiPelaksanaanProjectResource::getUrl('view', [
                        'record' => $record,
                    ])),
            ]);
    }
}
