<?php

namespace App\Filament\Resources\PerencanaanProgramKerjas\Widgets;

use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Database\Eloquent\Model;
use App\Models\PanitiaProgramKerja;
use App\Models\DaftarMateri;
use App\Models\DaftarKebutuhan;
use App\Models\FaseProgramKerja;
use App\Models\LinimasaProgramKerja;
use App\Models\ProgramKerja;
// Abaikan FaseProgramKerja karena diminta untuk diabaikan.

class PerencanaanProgramKerjaWidget extends StatsOverviewWidget
{
    public ?Model $record = null;

    // Tentukan jumlah kolom untuk tampilan yang rapi (misalnya 4)
    // SOLUSI: Deklarasikan property dengan type hint 'array|int|null'
    // agar sesuai dengan Base Class.
    protected array|int|null $columns = 4;

    /**
     * Helper untuk menentukan status, ikon, dan URL
     *
     * @param string $resourceName Bagian resource di URL (contoh: 'panitia-program-kerjas')
     * @param int $count Jumlah record terkait (dari $currentRecord->relation->count())
     * @param int $programKerjaId ID Program Kerja saat ini
     * @return array{'data': string, 'icon': string, 'url': string, 'color': string}
     */
    /**
     * Helper menentukan status, icon, dan URL
     *
     * @param string $resourceName
     * @param int $count
     * @param int $programKerjaId
     * @param string $modelClass
     */
    private function getStatusUrlAndIcon(string $resourceName, int $count, int $programKerjaId, string $modelClass): array
    {
        $isDataFound = $count > 0;

        // Status
        $data = $isDataFound ? 'Terdata' : 'Belum terdata';
        $icon = $isDataFound ? 'heroicon-s-check-badge' : 'heroicon-s-x-mark';
        $statColor = $isDataFound ? 'success' : 'danger';

        // Jika ada data → ambil salah satu ID record terkait
        if ($isDataFound) {
            // Ambil record pertama yang terkait ke program_kerja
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

            // Pastikan tidak null
            if ($record) {
                $url = route("filament.admin.resources.{$resourceName}.view", [
                    'record' => $record->id,
                ]);
            } else {
                // fallback aman → create
                $url = route("filament.admin.resources.{$resourceName}.create", [
                    'record' => $programKerjaId,
                ]);
            }
        } else {
            // Tidak ada data → create sambil membawa id program kerja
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
        /** @var PerencanaanProgramKerja $currentRecord */
        $currentRecord = $this->record;

        $programKerjaId = $currentRecord->id;

        $hitungLinimasa = LinimasaProgramKerja::query()
            ->join('aktivitas_kunci', 'aktivitas_kunci.id', '=', 'linimasa_program_kerjas.id_aktivitas_kunci')
            ->join('fase_program_kerja', 'fase_program_kerja.id', '=', 'aktivitas_kunci.id_fase_program_kerja')
            ->where('fase_program_kerja.id_program_kerja', $programKerjaId)
            ->count();

        $countPanitia = $currentRecord->panitiaProgramKerja()->count();
        $countLinimasa = $hitungLinimasa;
        $countMateri = $currentRecord->daftarMateri()->count();
        $countKebutuhan = $currentRecord->daftarKebutuhan()->count();

        // dd($countLinimasa);

        // --- 2. LOGIKA STATUS & URL UNTUK SETIAP STAT ---
        $statusPanitia = $this->getStatusUrlAndIcon('panitia-program-kerjas', $countPanitia, $currentRecord->id, PanitiaProgramKerja::class);

        $statusLinimasa = $this->getStatusUrlAndIcon('linimasa-program-kerjas', $countLinimasa, $currentRecord->id, FaseProgramKerja::class);

        $statusMateri = $this->getStatusUrlAndIcon('daftar-materis', $countMateri, $currentRecord->id, DaftarMateri::class);

        $statusKebutuhan = $this->getStatusUrlAndIcon('daftar-kebutuhans', $countKebutuhan, $currentRecord->id, DaftarKebutuhan::class);


        // --- 3. MENGEMBALIKAN ARRAY STATS ---
        return [
            Stat::make('Daftar Panitia', $statusPanitia['data'])->icon($statusPanitia['icon'])->color($statusPanitia['color'])->url($statusPanitia['url']),
            Stat::make('Linimasa Program Kerja', $statusLinimasa['data'])->icon($statusLinimasa['icon'])->color($statusLinimasa['color'])->url($statusLinimasa['url']),
            Stat::make('Daftar Materi', $statusMateri['data'])->icon($statusMateri['icon'])->color($statusMateri['color'])->url($statusMateri['url']),
            Stat::make('Daftar Kebutuhan', $statusKebutuhan['data'])->icon($statusKebutuhan['icon'])->color($statusKebutuhan['color'])->url($statusKebutuhan['url'])
        ];
    }
}
