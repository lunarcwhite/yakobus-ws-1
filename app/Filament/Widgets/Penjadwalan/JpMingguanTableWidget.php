<?php

namespace App\Filament\Widgets\Penjadwalan;

use App\Models\Kelas;
use App\Models\Organization; // Pastikan import model ini
use App\Utils\Penjadwalan\JpCalculator;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Carbon\Carbon;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;
use Filament\Tables\Filters\SelectFilter; // Import filter bawaan tabel

class JpMingguanTableWidget extends BaseWidget
{
    use HasPageShield;

    protected static ?string $chartId = 'JpMingguanTableWidget';

    protected static ?int $sort = 2;
    protected static ?string $heading = 'Monitoring JP & Gangguan Jadwal (Minggu Ini)';
    protected int | string | array $columnSpan = 'full';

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

        // 1. Sesuaikan Query Dasar (Base Query)
        $query = Kelas::query();

        // Keamanan tambahan: Jika BUKAN admin/PLH, kunci query hanya ke unitnya sendiri.
        // Ini mencegah kebocoran data jika user biasa mencoba mengakali parameter filter.
        if (!$user->hasAnyRole(['PLH', 'SUPER_ADMIN'])) {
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
                    ->label('Status Gangguan (P2-P4)')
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
                    ->color(fn(string $state): string => match ($state) {
                        'Aman' => 'success',
                        'Ada Bentrok' => 'danger',
                    })
                    ->icon(fn(string $state): string => match ($state) {
                        'Aman' => 'heroicon-m-check-badge',
                        'Ada Bentrok' => 'heroicon-m-x-circle',
                    }),

                // Kolom Supply Mingguan
                Tables\Columns\TextColumn::make('supply_mingguan')
                    ->label('Supply (Minggu Ini)')
                    ->state(function (Kelas $record) {
                        $jpService = app(JpCalculator::class);
                        [$weekStart, $weekEnd] = $this->getWeeklyRange($record);

                        $supply = $jpService->hitungJpSupplyPerKelasPerMinggu($record->id, $weekStart, $weekEnd);
                        return round($supply, 1) . ' JP';
                    })
                    ->color('primary'),

                // Kolom Demand Mingguan
                Tables\Columns\TextColumn::make('demand_mingguan')
                    ->label('Demand (Minggu Ini)')
                    ->state(function (Kelas $record) {
                        $jpService = app(JpCalculator::class);
                        [$weekStart, $weekEnd] = $this->getWeeklyRange($record);

                        $demand = $jpService->hitungJpDemandPerKelasPerMinggu($record->id, $weekStart, $weekEnd);
                        return round($demand, 1) . ' JP';
                    })
                    ->color('warning'),
            ])
            ->filters([
                // 2. Tambahkan Dropdown Filter Tabel
                SelectFilter::make('id_organization')
                    ->label('Filter Unit / Division')
                    ->placeholder(fn() => $user->hasAnyRole(['PLH', 'SUPER_ADMIN']) ? 'Semua unit/division' : 'Unit Saya')
                    ->options(function () use ($user) {
                        // Jika Admin/PLH, berikan opsi semua organisasi
                        if ($user->hasAnyRole(['PLH', 'SUPER_ADMIN'])) {
                            return Organization::query()
                                ->pendidikan()
                                ->orderBy('nama_organization')
                                ->pluck('nama_organization', 'id')
                                ->toArray();
                        }

                        // Jika user biasa, hanya berikan opsi unitnya sendiri
                        $org = Organization::find($user->id_organization);
                        return [
                            $user->id_organization => $org?->nama_organization ?? 'Unit/division Saya',
                        ];
                    })
                    ->default(function () use ($user) {
                        // Secara default, Admin melihat semua (null), User biasa melihat unitnya sendiri
                        return $user->hasAnyRole(['PLH', 'SUPER_ADMIN']) ? null : $user->id_organization;
                    }),
            ])
            ->paginated([5, 10, 25, 50])
            ->defaultPaginationPageOption(5);
    }
}
