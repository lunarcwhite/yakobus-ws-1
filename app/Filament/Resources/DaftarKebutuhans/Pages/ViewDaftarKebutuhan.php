<?php

namespace App\Filament\Resources\DaftarKebutuhans\Pages;

use App\Filament\Resources\DaftarKebutuhans\DaftarKebutuhanResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Database\Eloquent\Model;
use App\Models\DaftarKebutuhan;
use Filament\Actions\Action;

class ViewDaftarKebutuhan extends ViewRecord
{
    protected static string $resource = DaftarKebutuhanResource::class;


    public function getRecord(): Model
    {
        $record = parent::getRecord();

        $programKerjaId = $record->id_program_kerja;

        // Ambil daftar kebutuhan + semua relasi yang diperlukan
        $kebutuhan = DaftarKebutuhan::with([
            'itemAnggaran',
            'satuanKuantitas',
            'penyediaKebutuhan',
            'klasifikasiKebutuhan',
        ])
            ->where('id_program_kerja', $programKerjaId)
            ->get()
            // Grouping berdasarkan id_item_anggaran, gunakan key custom untuk null
            ->groupBy(function ($item) {
                return $item->id_item_anggaran ?? 'no_item';
            })
            ->map(function ($group, $key) {

                $namaItem = ($key === 'no_item')
                    ? 'Tidak terkait item anggaran'
                    : ($group->first()->itemAnggaran->nama_item_anggaran ?? 'Tidak terkait item anggaran');

                return [
                    'nama_item_anggaran' => $namaItem,
                    'daftarKebutuhan' => $group->map(function ($item) {
                        return [
                            'kebutuhan' => $item->kebutuhan,
                            'jumlah' => $item->jumlah,
                            'satuanKuantitas' => $item->satuanKuantitas,
                            'keterangan' => $item->keterangan,
                            'penyediaKebutuhan' => $item->penyediaKebutuhan,
                            'klasifikasiKebutuhan' => $item->klasifikasiKebutuhan,
                            'tanggal_mulai_dibutuhkan' => $item->tanggal_mulai_dibutuhkan,
                            'tanggal_selesai_dibutuhkan' => $item->tanggal_selesai_dibutuhkan,
                            'kategori' => $item->kategori,
                            'aktivitas' => $item->aktivitas,
                            'kelompok' => $item->kelompok,
                        ];
                    })->toArray(),
                ];
            })
            ->values() // reset index
            ->toArray();

        // Taruh data ke record untuk Infloist
        $record->itemAnggaran = $kebutuhan;

        return $record;
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('back')
                ->label('Kembali')
                ->color('gray')
                ->icon('heroicon-m-arrow-left')
                ->url(function () {
                    $previousUrl = url()->previous();

                    if ($previousUrl === url()->current() || $previousUrl === route('filament.admin.auth.login')) {
                        return static::getResource()::getUrl('index');
                    }

                    return $previousUrl;
                }),
            EditAction::make(),
        ];
    }
}
