<?php

namespace App\Filament\Resources\DaftarKebutuhans\Pages;

use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use App\Models\DaftarKebutuhan;
use Filament\Actions\DeleteAction;
use App\Models\AnggaranProgramKerja;
use Illuminate\Support\Facades\DB;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use App\Filament\Resources\DaftarKebutuhans\DaftarKebutuhanResource;

class EditDaftarKebutuhan extends EditRecord
{
    protected static string $resource = DaftarKebutuhanResource::class;

    protected ?int $programKerjaId = null;

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $this->programKerjaId = $data['id_program_kerja'] ?? null;

        // Ambil data dengan ID untuk pelacakan sinkronisasi
        $data['itemAnggaran'] = DaftarKebutuhan::where('id_program_kerja', $this->programKerjaId)
            ->get()
            ->groupBy('id_anggaran_program_kerja')
            ->map(fn($items, $idAnggaranPK) => [
                'id_item_anggaran' => $idAnggaranPK,
                'daftarKebutuhan' => $items->map(fn($item) => [
                    'id'                         => $item->id, // Tracking ID
                    'kebutuhan'                  => $item->kebutuhan,
                    'jumlah'                     => $item->jumlah,
                    'id_satuan_kuantitas'        => $item->id_satuan_kuantitas,
                    'keterangan'                 => $item->keterangan,
                    'id_penyedia_kebutuhan'      => $item->id_penyedia_kebutuhan,
                    'id_klasifikasi_kebutuhan'   => $item->id_klasifikasi_kebutuhan,
                    'tanggal_mulai_dibutuhkan'   => $item->tanggal_mulai_dibutuhkan,
                    'tanggal_selesai_dibutuhkan' => $item->tanggal_selesai_dibutuhkan,
                    'kategori'                   => $item->kategori,
                    'aktivitas'                  => $item->aktivitas,
                    'kelompok'                   => $item->kelompok,
                ])->toArray()
            ])
            ->values()
            ->toArray();

        return $data;
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        $this->programKerjaId = $data['id_program_kerja'];

        return DB::transaction(function () use ($record, $data) {
            $keptIds = [];

            foreach ($data['itemAnggaran'] ?? [] as $item) {
                $idAnggaranPK = $item['id_item_anggaran'] ?? null;
                $idItemAnggaran = null;

                // Ambil referensi item anggaran sekali per grup
                if ($idAnggaranPK) {
                    $idItemAnggaran = AnggaranProgramKerja::find($idAnggaranPK)?->id_item_anggaran;
                }

                foreach ($item['daftarKebutuhan'] ?? [] as $kebutuhan) {
                    $upserted = DaftarKebutuhan::updateOrCreate(
                        ['id' => $kebutuhan['id'] ?? null],
                        [
                            'id_program_kerja'           => $this->programKerjaId,
                            'id_anggaran_program_kerja'  => $idAnggaranPK,
                            'id_item_anggaran'           => $idItemAnggaran,
                            'kebutuhan'                  => $kebutuhan['kebutuhan'],
                            'jumlah'                     => $kebutuhan['jumlah'],
                            'id_satuan_kuantitas'        => $kebutuhan['id_satuan_kuantitas'],
                            'keterangan'                 => $kebutuhan['keterangan'] ?? null,
                            'id_penyedia_kebutuhan'      => $kebutuhan['id_penyedia_kebutuhan'],
                            'id_klasifikasi_kebutuhan'   => $kebutuhan['id_klasifikasi_kebutuhan'],
                            'tanggal_mulai_dibutuhkan'   => $kebutuhan['tanggal_mulai_dibutuhkan'],
                            'tanggal_selesai_dibutuhkan' => $kebutuhan['tanggal_selesai_dibutuhkan'],
                            'kategori'                   => $kebutuhan['kategori'],
                            'aktivitas'                  => $kebutuhan['aktivitas'] ?? null,
                            'kelompok'                   => $kebutuhan['kelompok'] ?? null,
                        ]
                    );
                    $keptIds[] = $upserted->id;
                }
            }

            // Hapus yang tidak ada di form (User menekan tombol hapus di repeater)
            DaftarKebutuhan::where('id_program_kerja', $this->programKerjaId)
                ->whereNotIn('id', $keptIds)
                ->delete();

            return $record;
        });
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('back')
                ->label('Kembali')
                ->color('gray')
                ->icon('heroicon-m-arrow-left')
                ->url(
                    fn() => url()->previous() === url()->current()
                        ? static::getResource()::getUrl('index')
                        : url()->previous()
                ),

            ViewAction::make()->color('info'),

            DeleteAction::make()->action(
                fn(DaftarKebutuhan $record) => DaftarKebutuhan::where('id_program_kerja', $record->id_program_kerja)->delete()
            ),
        ];
    }

    protected function getRedirectUrl(): string
    {
        if ($this->programKerjaId) {
            return route('filament.admin.resources.perencanaan-program-kerjas.view', [
                'record' => $this->programKerjaId
            ]);
        }

        return $this->getResource()::getUrl('index');
    }
}
