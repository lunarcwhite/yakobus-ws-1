<?php

namespace App\Filament\Widgets\Penjadwalan;

use App\Models\Kelas;
use App\Models\Organization; // Pastikan import model Organization
use App\Utils\Penjadwalan\JpCalculator;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;
use Illuminate\Database\Eloquent\Builder;
use Filament\Tables\Filters\SelectFilter; // Import komponen filter tabel

class JpKelasStatusTableWidget extends BaseWidget
{
    use HasPageShield;

    protected static ?string $chartId = 'JpKelasStatusTableWidget';

    protected static ?int $sort = 2;
    protected int | string | array $columnSpan = 'full';
    protected static ?string $heading = 'Pantauan Status JP & Gangguan Kelas (Minggu Ini)';

    public function table(Table $table): Table
    {
        $user = auth()->user();

        // 1. Sesuaikan Base Query
        $query = Kelas::query()->orderBy('nama_kelas');

        // Jika bukan admin/PLH, paksa query hanya menampilkan kelas dari unitnya sendiri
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

                // Computed Column: Menghitung Hari Efektif
                Tables\Columns\TextColumn::make('hari_efektif')
                    ->label('Hari Efektif')
                    ->state(function (Kelas $record) {
                        return app(JpCalculator::class)->calcHariEfektifSekolah($record->id) . ' Hari';
                    }),

                // Computed Column: Menghitung Supply per kelas
                Tables\Columns\TextColumn::make('jp_supply')
                    ->label('Modal JP (Supply)')
                    ->state(function (Kelas $record) {
                        return round(app(JpCalculator::class)->hitungJpSupplyPerKelas($record->id), 1);
                    })
                    ->badge()
                    ->color('success'),

                // Computed Column: Menghitung Demand per kelas
                Tables\Columns\TextColumn::make('jp_demand')
                    ->label('Beban JP (Demand)')
                    ->state(function (Kelas $record) {
                        return round(app(JpCalculator::class)->hitungJpDemandPerKelas($record->id), 1);
                    })
                    ->badge()
                    ->color(
                        fn($state, $record) =>
                        $state > app(JpCalculator::class)->hitungJpSupplyPerKelas($record->id) ? 'danger' : 'primary'
                    ),

                // Icon Column: Indikator peringatan bentrok jadwal minggu ini
                Tables\Columns\IconColumn::make('status_gangguan')
                    ->label('Gangguan Minggu Ini')
                    ->state(function (Kelas $record) {
                        $weekStart = now()->startOfWeek();
                        $weekEnd = now()->endOfWeek();
                        // Mengembalikan boolean (true = ada gangguan, false = aman)
                        return app(JpCalculator::class)->adaGangguanPembelajaranPerMinggu($record->id, $weekStart, $weekEnd);
                    })
                    ->boolean()
                    ->trueIcon('heroicon-o-exclamation-triangle')
                    ->falseIcon('heroicon-o-check-circle')
                    ->trueColor('danger')
                    ->falseColor('success')
                    ->tooltip(fn($state) => $state ? 'Ada Program P2-P4 yang mengganggu jam efektif!' : 'Jadwal aman'),
            ])
            ->filters([
                // 2. Tambahkan SelectFilter untuk Dropdown Organisasi
                SelectFilter::make('id_organization')
                    ->label('Filter Unit / Division')
                    ->placeholder(fn() => $user->hasAnyRole(['PLH', 'SUPER_ADMIN']) ? 'Semua unit/division' : 'Unit Saya')
                    ->options(function () use ($user) {
                        if ($user->hasAnyRole(['PLH', 'SUPER_ADMIN'])) {
                            return Organization::query()
                                ->pendidikan()
                                ->orderBy('nama_organization')
                                ->pluck('nama_organization', 'id')
                                ->toArray();
                        }

                        $org = Organization::find($user->id_organization);
                        return [
                            $user->id_organization => $org?->nama_organization ?? 'Unit/division Saya',
                        ];
                    })
                    ->default(function () use ($user) {
                        return $user->hasAnyRole(['PLH', 'SUPER_ADMIN']) ? null : $user->id_organization;
                    }),
            ])
            ->paginated([5, 10, 25])
            ->defaultPaginationPageOption(5);
    }
}
