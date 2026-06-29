<?php

namespace App\Filament\Resources\RealisasiAnggarans\Pages;

use App\Filament\Resources\RealisasiAnggarans\RealisasiAnggaranResource;
use App\Models\ApprovalLpj;
use App\Models\RealisasiAnggaran;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Database\Eloquent\Model;

class ViewRealisasiAnggaran extends ViewRecord
{
    protected static string $resource = RealisasiAnggaranResource::class;

    public function getRecord(): Model
    {
        $record = parent::getRecord();

        $idBulanLpj = $record->id_tgl_frekuensi;

        $tglFrekuensi = $record->tanggalFrekuensi;
        $months = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
        ];
        $bulan = null;
        if ($tglFrekuensi && $tglFrekuensi->tanggal_mulai) {
            $monthNum = (int) date('n', strtotime($tglFrekuensi->tanggal_mulai));
            $bulan = $months[$monthNum] ?? null;
        }

        // Get all related RealisasiAnggaran items
        $items = RealisasiAnggaran::where('id_tgl_frekuensi', $idBulanLpj)
            ->with('itemAnggaran')
            ->get()
            ->map(function ($item) {
                return [
                    'id' => $item->id,
                    'id_item_anggaran' => $item->id_item_anggaran,
                    'itemAnggaran' => $item->itemAnggaran,
                    'keterangan' => $item->keterangan,
                    'q1_kuantitas' => $item->q1_kuantitas,
                    'satuanKuantitas' => $item->satuanKuantitas,
                    'q2_frekuensi' => $item->q2_frekuensi,
                    'satuanFrekuensi' => $item->satuanFrekuensi,
                    'q3_volume' => $item->q3_volume,
                    'satuanVolume' => $item->satuanVolume,
                    'jumlah_q1_q2_q3' => $item->jumlah_q1_q2_q3,
                    'harga_satuan' => $item->harga_satuan,
                    'total' => $item->total,
                    'created_at' => $item->created_at,
                    'updated_at' => $item->updated_at,
                ];
            });

        $record->bulan = $bulan;
        $record->items = $items;
        $record->total_seluruh_anggaran = $items->sum('total');

        return $record;
    }

    protected function getHeaderActions(): array
    {

        $approval = ApprovalLpj::where('id_tgl_frekuensi', $this->record->id_tgl_frekuensi)->first();

        $alreadyApproved = $approval && $approval->status_lpj;

        return [
            Action::make($alreadyApproved ? 'Sudah Disubmit' : 'Submit')
                ->disabled($alreadyApproved)
                ->color($alreadyApproved ? 'success' : 'primary')
                ->action(function () use ($approval) {

                    if (! $approval) {

                        ApprovalLpj::create([
                            'id_tgl_frekuensi' => $this->record->id_tgl_frekuensi,
                            'status_lpj' => true,
                            'status_under_review' => false,
                            'status_approved' => false,

                        ]);
                    } else {

                        $approval->update([
                            'status_lpj' => true,

                        ]);
                    }

                    Notification::make()
                        ->title('Proposal Berhasil Disubmit')
                        ->success()
                        ->send();

                    redirect(static::getResource()::getUrl('view', ['record' => $this->record]));

                })

                ->requiresConfirmation()
                ->modalHeading('Submit Proposal LPJ')
                ->modalDescription('Anda Yakin Ingin Melanjutkan?')
                ->icon('heroicon-o-check'),
            EditAction::make()
                ->disabled($alreadyApproved),
        ];
    }
}
