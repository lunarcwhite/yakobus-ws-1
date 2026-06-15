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
    protected static ?string $heading = 'Monitoring JP & Gangguan Jadwal (Minggu Ini)';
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
            $query->where('id_organization', $user->id_organization);
        }
 
        return $table
            ->query($query)
            ->columns([
                Tables\Columns\TextColumn::make('nama_kelas')
                    ->label('Nama Kelas')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),
 
                // Kolom Peringatan Bentrok
                Tables\Columns\TextColumn::make('status_gangguan')
                    ->label('Bentrokan Jadwal Non-KBM')
                    ->state(function (Kelas $record) {
                        $jpService = app(JpCalculator::class);
                        [$weekStart, $weekEnd] = $this->getWeeklyRange($record);
 
                        $adaGangguan = $jpService->adaGangguanPembelajaranPerMinggu(
                            $record->id,
                            $weekStart,
                            $weekEnd
                        );
 
                        return $adaGangguan ? 'Ada Bentrok' : 'Aman';
                    })
                    ->badge()
                    ->alignCenter()
                    ->color(fn(string $state): string => match ($state) {
                        'Aman' => 'success',
                        'Ada Bentrok' => 'danger',
                    })
                    ->icon(fn(string $state): string => match ($state) {
                        'Aman' => 'heroicon-m-check-badge',
                        'Ada Bentrok' => 'heroicon-m-x-circle',
                    })
                    ->tooltip(fn(string $state) => $state === 'Ada Bentrok'
                        ? 'Ada bentrokan antara Jam Belajar Utama (KBM) dengan Kegiatan Penunjang: P2 (Ujian, Retret, Outbound), P3 (Event/Lomba Sekolah), atau P4 (Sosialisasi/Pertemuan) yang menyita jam belajar efektif.'
                        : 'Jadwal aman. Tidak ada bentrokan antara program penunjang dengan jam pelajaran utama (KBM).'),
 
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
                    ->tooltip('Total jam pelajaran (JP) yang dibutuhkan minggu ini (bertambah jika ada jam KBM yang terpotong/bentrok dengan kegiatan lain).'),
            ])
            ->filters([])
            ->paginated([5, 10, 25, 50])
            ->defaultPaginationPageOption(5);
    }
}
