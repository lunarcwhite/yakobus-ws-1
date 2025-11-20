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

        $idBulanLpj = $record->id_bulan_pelaporan_lpj;

        $bulan = optional($record->bulanPelaporanLpj)->bulan_pelaporan;

        // Get all related RealisasiAnggaran items
        $items = RealisasiAnggaran::where('id_bulan_pelaporan_lpj', $idBulanLpj)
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

        $approval = ApprovalLpj::where('id_bulan_pelaporan_lpj', $this->record->id_bulan_pelaporan_lpj)->first();

        $alreadyApproved = $approval && $approval->status_lpj;

        return [
            Action::make($alreadyApproved ? 'Sudah Disubmit' : 'Submit')
                ->disabled($alreadyApproved)
                ->color($alreadyApproved ? 'success' : 'primary')
                ->action(function () use ($approval) {

                    if (! $approval) {

                        ApprovalLpj::create([
                            'id_bulan_pelaporan_lpj' => $this->record->id_bulan_pelaporan_lpj,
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
