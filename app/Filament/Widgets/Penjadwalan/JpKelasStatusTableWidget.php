<?php

namespace App\Filament\Widgets\Penjadwalan;

use App\Models\Kelas;
use App\Models\Organization;
use App\Utils\Penjadwalan\JpCalculator;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Filament\Widgets\Concerns\InteractsWithPageFilters;

class JpKelasStatusTableWidget extends TableWidget
{
    use HasPageShield;
    use InteractsWithPageFilters;

    protected static ?string $chartId = 'JpKelasStatusTableWidget';

    protected static ?int $sort = 2;
    protected int | string | array $columnSpan = 'full';
    protected static ?string $heading = 'Pantauan Status JP';

    protected string $view = 'filament.widgets.custom-table-widget';

    public function getTable(): Table
    {
        if (! isset($this->table)) {
            $this->table = $this->table($this->makeTable());
        }

        return $this->table;
    }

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

    public function table(Table $table): Table
    {
        $user = auth()->user();

        $query = Kelas::query()->orderBy('nama_kelas');

        $orgId = $this->filters['id_organization'] ?? $this->filters['organization_id'] ?? null;

        if ($orgId) {
            $query->where('id_organization', $orgId);
        } elseif (!$user->hasAnyRole(['PLH', 'SUPER_ADMIN'])) {
            $query->whereIn('id_organization', $user->organizationIds());
        }

        return $table
            ->query($query)
            ->columns([
                Tables\Columns\TextColumn::make('nama_kelas')
                    ->label('Nama Kelas')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),

                // Computed Column: Menghitung Hari Efektif
                Tables\Columns\TextColumn::make('hari_efektif')
                    ->label('Hari Efektif')
                    ->alignCenter()
                    ->state(function (Kelas $record) {
                        return app(JpCalculator::class)->calcHariEfektifSekolah($record->id) . ' Hari';
                    }),

                // Computed Column: Menghitung Supply per kelas
                Tables\Columns\TextColumn::make('jp_supply')
                    ->label('Jam Pelajaran Tersedia (Supply)')
                    ->state(function (Kelas $record) {
                        return round(app(JpCalculator::class)->hitungJpSupplyPerKelas($record->id), 1) . ' JP';
                    })
                    ->alignCenter()

                    ->badge()
                    ->color('success')
                    ->tooltip('Total modal jam pelajaran (JP) efektif yang tersedia untuk Kegiatan Belajar Mengajar (KBM).'),

                // Computed Column: Menghitung Demand per kelas
                Tables\Columns\TextColumn::make('jp_demand')
                    ->label('Jam Pelajaran Dibutuhkan (Demand)')
                    ->state(function (Kelas $record) {
                        return round(app(JpCalculator::class)->hitungJpDemandPerKelas($record->id), 1) . ' JP';
                    })
                    ->alignCenter()

                    ->badge()
                    ->color(
                        fn($state, $record) =>
                        floatval($state) > app(JpCalculator::class)->hitungJpSupplyPerKelas($record->id) ? 'danger' : 'primary'
                    )
                    ->tooltip('Total jam pelajaran (JP) yang dibutuhkan (termasuk penambahan JP akibat adanya irisan jadwal dengan acara/kegiatan lain).'),

                // Icon Column: Indikator peringatan bentrok jadwal minggu ini
                // Tables\Columns\IconColumn::make('status_gangguan')
                //     ->label('Bentrokan Jadwal Non-KBM (Minggu Ini)')
                //     ->state(function (Kelas $record) {
                //         $weekStart = now()->startOfWeek();
                //         $weekEnd = now()->endOfWeek();
                //         // Mengembalikan boolean (true = ada gangguan, false = aman)
                //         return app(JpCalculator::class)->adaGangguanPembelajaranPerMinggu($record->id, $weekStart, $weekEnd);
                //     })
                //     ->alignCenter()

                //     ->boolean()
                //     ->trueIcon('heroicon-o-exclamation-triangle')
                //     ->falseIcon('heroicon-o-check-circle')
                //     ->trueColor('danger')
                //     ->falseColor('success')
                //     ->tooltip(fn($state) => $state
                //         ? 'Ada bentrokan antara Jam Belajar Utama (KBM) dengan Kegiatan Penunjang: P2 (Ujian, Retret, Outbound), P3 (Event Sekolah), atau P4 (Sosialisasi) yang menyita jam belajar efektif siswa.'
                //         : 'Jadwal aman. Tidak ada bentrokan antara program penunjang dengan jam pelajaran utama (KBM).'),
            ])
            ->tap(fn (Table $table) => \App\Filament\Tables\TableReadability::apply(
                $table,
                textColumns: ['nama_kelas'],
            ))
            ->filters([])
            ->paginated([5, 10, 25])
            ->defaultPaginationPageOption(5);
    }
}
