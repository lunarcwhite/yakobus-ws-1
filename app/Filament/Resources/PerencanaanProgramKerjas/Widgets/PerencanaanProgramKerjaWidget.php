<?php

namespace App\Filament\Resources\PerencanaanProgramKerjas\Widgets;

use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Route; // Menggunakan Facade Route
use App\Models\PanitiaProgramKerja;
use App\Models\DaftarMateri;
use App\Models\DaftarKebutuhan;
// Abaikan FaseProgramKerja karena diminta untuk diabaikan.

class PerencanaanProgramKerjaWidget extends StatsOverviewWidget
{
    public ?Model $record = null;
    
    // Tentukan jumlah kolom untuk tampilan yang rapi (misalnya 4)
    // SOLUSI: Deklarasikan property dengan type hint 'array|int|null' 
    // agar sesuai dengan Base Class.
    protected array | int | null $columns = 4;

    /**
     * Helper untuk menentukan status, ikon, dan URL
     *
     * @param string $resourceName Bagian resource di URL (contoh: 'panitia-program-kerjas')
     * @param int $count Jumlah record terkait (dari $currentRecord->relation->count())
     * @param int $programKerjaId ID Program Kerja saat ini
     * @return array{'data': string, 'icon': string, 'url': string, 'color': string}
     */
    private function getStatusUrlAndIcon(string $resourceName, int $count, int $programKerjaId): array
    {
        // Status berdasarkan apakah ada record terkait (count > 0)
        $isDataFound = $count > 0;
        
        $data = $isDataFound ? 'Terdata' : 'Belum terdata';
        $icon = $isDataFound ? 'heroicon-s-check-badge' : 'heroicon-s-x-mark';
        $statColor = $isDataFound ? 'success' : 'danger'; // Gunakan 'danger' (merah) untuk Belum Terdata

        // Logika URL:
        if ($isDataFound) {
            // Jika Terdata: Arahkan ke halaman Index (List) Resource terkait, dan filter berdasarkan ID Program Kerja
            // Kita gunakan Index karena ada multiple records (hasMany)
            // Note: Anda mungkin perlu menambahkan filter default di Resource List Page yang menanggapi query string.
            $url = route("filament.admin.resources.{$resourceName}.index", [
                'tableFilters' => [
                    // Asumsi field filter di resource list adalah 'id_program_kerja'
                    'program_kerja' => ['id_program_kerja' => $programKerjaId] 
                ]
            ]);

        } else {
            // Jika Belum Terdata: Arahkan ke halaman Create dengan ID Program Kerja
            $url = route("filament.admin.resources.{$resourceName}.create", [
                'record' => $programKerjaId,
            ]);
        }

        return [
            'data' => $data,
            'icon' => $icon,
            'url' => $url,
            'color' => $statColor,
        ];
    }

    protected function getStats(): array
    {
        /** @var \App\Models\PerencanaanProgramKerja $currentRecord */
        $currentRecord = $this->record;
        
        // --- 1. MENGAMBIL COUNT DENGAN ELOQUENT RELATIONSHIP ---
        // Asumsi relasi 'panitiaProgramKerja', 'daftarMateri', dan 'daftarKebutuhan' sudah didefinisikan 
        // di model ProgramKerja/PerencanaanProgramKerja.

        // Gunakan withCount() pada record yang sedang dilihat (jika Anda memuatnya) atau akses langsung:
        
        // Jika ProgramKerja Model memiliki relasi hasMany:
        $countPanitia = $currentRecord->panitiaProgramKerja()->count();
        $countMateri = $currentRecord->daftarMateri()->count();
        $countKebutuhan = $currentRecord->daftarKebutuhan()->count();

        
        // --- 2. LOGIKA STATUS & URL UNTUK SETIAP STAT ---
        $statusPanitia = $this->getStatusUrlAndIcon(
            'panitia-program-kerjas', 
            $countPanitia, 
            $currentRecord->id
        );
        
        $statusMateri = $this->getStatusUrlAndIcon(
            'daftar-materis', 
            $countMateri, 
            $currentRecord->id
        );
        
        $statusKebutuhan = $this->getStatusUrlAndIcon(
            'daftar-kebutuhans', 
            $countKebutuhan, 
            $currentRecord->id
        );
        
        // --- 3. MENGEMBALIKAN ARRAY STATS ---
        return [
            Stat::make('Daftar Panitia', $statusPanitia['data'])
                ->icon($statusPanitia['icon'])
                ->color($statusPanitia['color'])
                ->url($statusPanitia['url']),
                
            // Stat Linimasa - Diabaikan sesuai permintaan
            
            Stat::make('Daftar Materi', $statusMateri['data'])
                ->icon($statusMateri['icon'])
                ->color($statusMateri['color'])
                ->url($statusMateri['url']),

            Stat::make('Daftar Kebutuhan', $statusKebutuhan['data'])
                ->icon($statusKebutuhan['icon'])
                ->color($statusKebutuhan['color'])
                ->url($statusKebutuhan['url']),
        ];
    }
}