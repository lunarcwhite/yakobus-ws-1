<?php

namespace App\Filament\Widgets\Penjadwalan;

use App\Models\Kelas;
use App\Models\Organization;
use App\Utils\Penjadwalan\JpCalculator;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Carbon\Carbon;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Filament\Widgets\Concerns\InteractsWithPageFilters;

class JpMingguanTableWidget extends TableWidget
{
    use HasPageShield;
    use InteractsWithPageFilters;

    protected static ?string $chartId = 'JpMingguanTableWidget';

    protected static ?int $sort = 2;
    protected static ?string $heading = 'Monitoring JP & Jadwal Beririsan (Minggu Ini)';
    protected int | string | array $columnSpan = 'full';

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

    private function getWeeklyRange(Kelas $record): array
    {
        $targetDate = Carbon::now();

        // Ambil tanggal target dari filter jika ada
        $filterTanggal = $this->tableFilters['tanggal_target']['tanggal'] ?? null;
        $pilihanMinggu = $this->tableFilters['pilihan_minggu']['value'] ?? null;

        if (!empty($filterTanggal)) {
            $targetDate = Carbon::parse($filterTanggal);
        } elseif ($pilihanMinggu !== null && $pilihanMinggu !== '') {
            $targetDate = Carbon::now()->addWeeks((int) $pilihanMinggu);
        }

        $calendar = app(\App\Utils\Penjadwalan\AcademicCalendar::class);
        [$minDate, $maxDate] = $calendar->getYearRange($record->id);

        if ($minDate && $maxDate) {
            $min = Carbon::parse($minDate)->startOfDay();
            $max = Carbon::parse($maxDate)->endOfDay();

            if ($targetDate->lt($min)) {
                $targetDate = $min->copy();
            } elseif ($targetDate->gt($max)) {
                $targetDate = $max->copy();
            }
        }

        return [
            $targetDate->copy()->startOfWeek(),
            $targetDate->copy()->endOfWeek(),
        ];
    }

    public function table(Table $table): Table
    {
        $user = auth()->user();

        $query = Kelas::query();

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

                // Kolom Rentang Tanggal
                Tables\Columns\TextColumn::make('rentang_tanggal')
                    ->label('Rentang Tanggal')
                    ->state(function (Kelas $record) {
                        [$weekStart, $weekEnd] = $this->getWeeklyRange($record);
                        return $weekStart->translatedFormat('d M') . ' - ' . $weekEnd->translatedFormat('d M Y');
                    })
                    ->alignCenter()
                    ->color('gray')
                    ->icon('heroicon-m-calendar')
                    ->tooltip('Rentang tanggal minggu efektif yang sedang dipantau saat ini.'),

                // Kolom Peringatan Bentrok
                Tables\Columns\TextColumn::make('status_gangguan')
                    ->label('Jadwal Beririsan Non-KBM')
                    ->state(function (Kelas $record) {
                        $jpService = app(JpCalculator::class);
                        [$weekStart, $weekEnd] = $this->getWeeklyRange($record);

                        $adaGangguan = $jpService->adaGangguanPembelajaranPerMinggu(
                            $record->id,
                            $weekStart,
                            $weekEnd
                        );

                        return $adaGangguan ? 'Jadwal Beririsan' : 'Aman';
                    })
                    ->badge()
                    ->alignCenter()
                    ->color(fn(string $state): string => match ($state) {
                        'Aman' => 'success',
                        'Jadwal Beririsan' => 'danger',
                    })
                    ->icon(fn(string $state): string => match ($state) {
                        'Aman' => 'heroicon-m-check-badge',
                        'Jadwal Beririsan' => 'heroicon-m-x-circle',
                    })
                    ->tooltip(function (Kelas $record, string $state) {
                        if ($state === 'Aman') {
                            return 'Jadwal aman. Tidak ada irisan jadwal antara program penunjang dengan jam pelajaran utama (KBM).';
                        }
                        
                        $jpService = app(JpCalculator::class);
                        [$weekStart, $weekEnd] = $this->getWeeklyRange($record);
                        $bentrokList = $jpService->getGangguanPembelajaranPerMinggu($record->id, $weekStart, $weekEnd);
                        
                        if (!empty($bentrokList)) {
                            return 'Jadwal beririsan terdeteksi dengan kegiatan: ' . implode(', ', $bentrokList);
                        }
                        
                        return 'Ada irisan jadwal antara Jam Belajar Utama (KBM) dengan Kegiatan Penunjang: P2 (Ujian, Retret, Outbound), P3 (Event/Lomba Sekolah), atau P4 (Sosialisasi/Pertemuan) yang menyita jam belajar efektif.';
                    }),

                // Kolom Supply Mingguan
                Tables\Columns\TextColumn::make('supply_mingguan')
                    ->label('Jam Pelajaran Tersedia (Supply)')
                    ->state(function (Kelas $record) {
                        $jpService = app(JpCalculator::class);
                        [$weekStart, $weekEnd] = $this->getWeeklyRange($record);

                        $supply = $jpService->hitungJpSupplyPerKelasPerMinggu($record->id, $weekStart, $weekEnd);
                        return round($supply, 1) . ' JP';
                    })
                    ->alignCenter()
                    ->color('primary')
                    ->tooltip('Total jam pelajaran (JP) efektif yang tersedia untuk Kegiatan Belajar Mengajar (KBM) pada minggu ini.'),

                // Kolom Demand Mingguan
                Tables\Columns\TextColumn::make('demand_mingguan')
                    ->label('Jam Pelajaran Dibutuhkan (Demand)')
                    ->state(function (Kelas $record) {
                        $jpService = app(JpCalculator::class);
                        [$weekStart, $weekEnd] = $this->getWeeklyRange($record);

                        $demand = $jpService->hitungJpDemandPerKelasPerMinggu($record->id, $weekStart, $weekEnd);
                        return round($demand, 1) . ' JP';
                    })
                    ->alignCenter()
                    ->color('warning')
                    ->tooltip('Total jam pelajaran (JP) yang dibutuhkan minggu ini (bertambah jika ada jam KBM yang terpotong/beririsan dengan kegiatan lain).'),

                // Kolom Status Kecukupan JP (Selisih)
                Tables\Columns\TextColumn::make('status_kecukupan')
                    ->label('Status Kecukupan JP')
                    ->state(function (Kelas $record) {
                        $jpService = app(JpCalculator::class);
                        [$weekStart, $weekEnd] = $this->getWeeklyRange($record);

                        $supply = $jpService->hitungJpSupplyPerKelasPerMinggu($record->id, $weekStart, $weekEnd);
                        $demand = $jpService->hitungJpDemandPerKelasPerMinggu($record->id, $weekStart, $weekEnd);

                        return $supply - $demand;
                    })
                    ->formatStateUsing(function (float $state) {
                        $formatted = round(abs($state), 1) . ' JP';
                        if ($state < 0) {
                            return "Kurang {$formatted}";
                        } elseif ($state > 0) {
                            return "Lebih {$formatted}";
                        }
                        return 'Sesuai (0 JP)';
                    })
                    ->badge()
                    ->alignCenter()
                    ->color(fn(float $state): string => match (true) {
                        $state < 0 => 'danger',
                        $state > 0 => 'success',
                        default => 'gray',
                    })
                    ->icon(fn(float $state): string => match (true) {
                        $state < 0 => 'heroicon-m-minus-circle',
                        $state > 0 => 'heroicon-m-plus-circle',
                        default => 'heroicon-m-check-circle',
                    })
                    ->tooltip(function (float $state) {
                        if ($state < 0) {
                            return 'Kekurangan Jam Pelajaran (JP) efektif minggu ini karena adanya irisan jadwal atau pemotongan jadwal.';
                        } elseif ($state > 0) {
                            return 'Kelebihan Jam Pelajaran (JP) efektif tersedia dibandingkan kebutuhan KBM minggu ini.';
                        }
                        return 'Jumlah JP tersedia tepat sesuai dengan kebutuhan KBM minggu ini.';
                    }),
            ])
            ->tap(fn (Table $table) => \App\Filament\Tables\TableReadability::apply(
                $table,
                textColumns: ['nama_kelas'],
            ))
            ->filters([
                Tables\Filters\SelectFilter::make('pilihan_minggu')
                    ->label('Pilih Minggu')
                    ->options([
                        '-1' => 'Minggu Lalu',
                        '0' => 'Minggu Ini',
                        '1' => 'Minggu Depan',
                        '2' => '2 Minggu Ke Depan',
                        '3' => '3 Minggu Ke Depan',
                    ])
                    ->default('0')
                    ->query(fn (\Illuminate\Database\Eloquent\Builder $query) => $query),

                Tables\Filters\Filter::make('tanggal_target')
                    ->form([
                        \Filament\Forms\Components\DatePicker::make('tanggal')
                            ->label('Pilih Tanggal Kustom')
                            ->placeholder('Pilih tanggal di minggu tujuan...'),
                    ]),
            ])
            ->paginated([5, 10, 25, 50])
            ->defaultPaginationPageOption(5);
    }
}
