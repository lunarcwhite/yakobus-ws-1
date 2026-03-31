<?php

namespace App\Filament\Resources\ProgramKerjas\Pages;

use App\Filament\Resources\ProgramKerjas\ProgramKerjaResource;
use App\Models\PanitiaProgramKerja;
use App\Models\DaftarMateri;
use App\Models\DaftarKebutuhan;
use App\Models\FaseProgramKerja;
use App\Models\LinimasaProgramKerja;
use Filament\Actions\Action;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Components\EmptyState;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Filament\Support\Enums\IconPosition;
use Illuminate\Database\Eloquent\Model;

class PerencanaanProgramKerja extends ViewRecord
{
    protected static string $resource = ProgramKerjaResource::class;

    public function getRecord(): Model
    {
        return parent::getRecord();
    }

    /**
     * Helper menentukan status, icon, dan URL (Dipindahkan dari Widget)
     */
    private function getStatusUrlAndIcon(string $resourceName, int $count, int $programKerjaId, string $modelClass): array
    {
        $isDataFound = $count > 0;

        // Status
        $data = $isDataFound ? 'Terdata' : 'Belum terdata';
        $icon = $isDataFound ? 'heroicon-s-check-badge' : 'heroicon-s-x-mark';
        $statColor = $isDataFound ? 'success' : 'primary';

        // Logika pencarian record dan URL
        if ($isDataFound) {
            if ($modelClass == FaseProgramKerja::class) {
                $record = LinimasaProgramKerja::query()
                    ->select('linimasa_program_kerjas.id')
                    ->join('aktivitas_kunci', 'aktivitas_kunci.id', '=', 'linimasa_program_kerjas.id_aktivitas_kunci')
                    ->join('fase_program_kerja', 'fase_program_kerja.id', '=', 'aktivitas_kunci.id_fase_program_kerja')
                    ->where('fase_program_kerja.id_program_kerja', $programKerjaId)
                    ->first();
            } else {
                $record = $modelClass::where('id_program_kerja', $programKerjaId)->first();
            }

            if ($record) {
                $url = route("filament.admin.resources.{$resourceName}.view", [
                    'record' => $record->id,
                ]);
            } else {
                $url = route("filament.admin.resources.{$resourceName}.create", [
                    'record' => $programKerjaId,
                ]);
            }
        } else {
            $url = route("filament.admin.resources.{$resourceName}.create", [
                'record' => $programKerjaId,
            ]);
        }

        return [
            'data' => $data,
            'icon' => $icon,
            'url' => $url,
            'color' => $statColor,
            'is_found' => $isDataFound // Tambahan flag agar mudah mengecek di infolist
        ];
    }

    public function infolist(Schema $schema): Schema
    {
        // 1. Ambil record saat ini
        $currentRecord = $this->getRecord();
        $programKerjaId = $currentRecord->id;

        // 2. Hitung jumlah relasi
        $countPanitia = $currentRecord->panitiaProgramKerja()->count();
        $countLinimasa = LinimasaProgramKerja::query()
            ->join('aktivitas_kunci', 'aktivitas_kunci.id', '=', 'linimasa_program_kerjas.id_aktivitas_kunci')
            ->join('fase_program_kerja', 'fase_program_kerja.id', '=', 'aktivitas_kunci.id_fase_program_kerja')
            ->where('fase_program_kerja.id_program_kerja', $programKerjaId)
            ->count();
        $countMateri = $currentRecord->daftarMateri()->count();
        $countKebutuhan = $currentRecord->daftarKebutuhan()->count();

        // 3. Dapatkan Status & URL
        $statusPanitia = $this->getStatusUrlAndIcon('panitia-program-kerjas', $countPanitia, $programKerjaId, PanitiaProgramKerja::class);
        $statusLinimasa = $this->getStatusUrlAndIcon('linimasa-program-kerjas', $countLinimasa, $programKerjaId, FaseProgramKerja::class);
        $statusMateri = $this->getStatusUrlAndIcon('daftar-materis', $countMateri, $programKerjaId, DaftarMateri::class);
        $statusKebutuhan = $this->getStatusUrlAndIcon('daftar-kebutuhans', $countKebutuhan, $programKerjaId, DaftarKebutuhan::class);

        // 4. Return Schema dengan Tabs
        return $schema
            ->components([
                Tabs::make('Tabs')
                    ->tabs([
                        Tab::make('Daftar Panitia')
                            ->icon($statusPanitia['is_found'] ? 'heroicon-m-check-circle' : 'heroicon-m-x-circle')
                            ->iconPosition(IconPosition::After)
                            ->schema([
                                EmptyState::make('panitia_state')
                                    ->heading($statusPanitia['data'])
                                    ->description($statusPanitia['is_found'] ? 'Data kepanitiaan sudah dikonfigurasi.' : 'Mulai dengan menambahkan data panitia baru.')
                                    ->icon($statusPanitia['icon'])
                                    ->footer([
                                        Action::make('actionPanitia')
                                            ->label($statusPanitia['is_found'] ? 'Lihat Data' : 'Tambah Data')
                                            ->url($statusPanitia['url'])
                                            ->color($statusPanitia['color'])
                                            ->icon($statusPanitia['is_found'] ? 'heroicon-m-eye' : 'heroicon-m-plus'),
                                    ])
                            ]),

                        Tab::make('Linimasa Project')
                            ->icon($statusPanitia['is_found'] ? 'heroicon-m-check-circle' : 'heroicon-m-x-circle')
                            ->iconPosition(IconPosition::After)
                            ->schema([
                                EmptyState::make('linimasa_state')
                                    ->heading($statusLinimasa['data'])
                                    ->description($statusLinimasa['is_found'] ? 'Linimasa project sudah tersedia.' : 'Belum ada linimasa yang dibuat.')
                                    ->icon($statusLinimasa['icon'])
                                    ->footer([
                                        Action::make('actionLinimasa')
                                            ->label($statusLinimasa['is_found'] ? 'Lihat Data' : 'Tambah Data')
                                            ->url($statusLinimasa['url'])
                                            ->color($statusLinimasa['color'])
                                            ->icon($statusLinimasa['is_found'] ? 'heroicon-m-eye' : 'heroicon-m-plus'),
                                    ])
                            ]),

                        Tab::make('Daftar Materi')
                            ->icon($statusPanitia['is_found'] ? 'heroicon-m-check-circle' : 'heroicon-m-x-circle')
                            ->iconPosition(IconPosition::After)
                            ->schema([
                                EmptyState::make('materi_state')
                                    ->heading($statusMateri['data'])
                                    ->description($statusMateri['is_found'] ? 'Data materi sudah tersedia.' : 'Belum ada materi untuk program ini.')
                                    ->icon($statusMateri['icon'])
                                    ->footer([
                                        Action::make('actionMateri')
                                            ->label($statusMateri['is_found'] ? 'Lihat Data' : 'Tambah Data')
                                            ->url($statusMateri['url'])
                                            ->color($statusMateri['color'])
                                            ->icon($statusMateri['is_found'] ? 'heroicon-m-eye' : 'heroicon-m-plus'),
                                    ])
                            ]),

                        Tab::make('Daftar Peserta')
                            ->schema([
                                // Sesuaikan dengan logika peserta jika sudah ada modelnya nanti
                            ]),

                        Tab::make('Daftar SDM Non Panitia')
                            ->schema([
                                // Sesuaikan dengan logika SDM Non Panitia jika sudah ada modelnya nanti
                            ]),

                        Tab::make('Daftar Kebutuhan')
                            ->icon($statusPanitia['is_found'] ? 'heroicon-m-check-circle' : 'heroicon-m-x-circle')
                            ->iconPosition(IconPosition::After)
                            ->schema([
                                EmptyState::make('kebutuhan_state')
                                    ->heading($statusKebutuhan['data'])
                                    ->description($statusKebutuhan['is_found'] ? 'Daftar kebutuhan sudah tercatat.' : 'Belum ada kebutuhan yang dicatat.')
                                    ->icon($statusKebutuhan['icon'])
                                    ->footer([
                                        Action::make('actionKebutuhan')
                                            ->label($statusKebutuhan['is_found'] ? 'Lihat Data' : 'Tambah Data')
                                            ->url($statusKebutuhan['url'])
                                            ->color($statusKebutuhan['color'])
                                            ->icon($statusKebutuhan['is_found'] ? 'heroicon-m-eye' : 'heroicon-m-plus'),
                                    ])
                            ]),
                    ])
                    ->columnSpanFull()
            ]);
    }
}
