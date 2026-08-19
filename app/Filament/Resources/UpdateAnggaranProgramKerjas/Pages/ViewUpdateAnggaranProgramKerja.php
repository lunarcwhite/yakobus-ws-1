<?php

namespace App\Filament\Resources\UpdateAnggaranProgramKerjas\Pages;

use App\Filament\Resources\UpdateAnggaranProgramKerjas\UpdateAnggaranProgramKerjaResource;
use App\Models\UpdateAnggaranProgramKerja;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Database\Eloquent\Model;

class ViewUpdateAnggaranProgramKerja extends ViewRecord
{
    protected static string $resource = UpdateAnggaranProgramKerjaResource::class;

    public function getRecord(): Model
    {
        $record = parent::getRecord();

        $idProgram = $record->id_program_kerja;

        // Attach custom query results to the record dynamically
        $items = UpdateAnggaranProgramKerja::where('id_program_kerja', $idProgram)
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
                    'jenis_pembayaran' => $item->jenis_pembayaran,
                    'status_anggaran' => $item->status_anggaran,
                    'created_at' => $item->created_at,
                    'updated_at' => $item->updated_at,
                ];
            });

        $record->programKerja = $record->programKerja ?? null;

        $record->items = $items;

        $record->total_seluruh_anggaran = $items->sum('total');

        return $record;
    }

    protected function getHeaderActions(): array
    {

        $record = parent::getRecord();

        $programKerja = $record->programKerja;

        return [

            EditAction::make()->visible(function () use ($record) {
                return in_array($record->id_organization, auth()->user()->organizationIds());
            }),

            Action::make('cetak_anggaran')
                ->label('Cetak Budget')
                ->icon('heroicon-o-printer')
                ->color('info')
                ->modalHeading('Preview Budget')
                ->modalWidth('7xl')
                ->modalContent(fn ($record) => view('pdf.anggaran-program-preview', ['record' => $programKerja]))
                ->modalSubmitAction(false)
                ->modalCancelActionLabel('Tutup')
                ->extraModalFooterActions([
                    Action::make('print_pdf')
                        ->label('Cetak PDF')
                        ->color('primary')
                        ->icon('heroicon-o-printer')
                        // Link to the route we created in Step 1
                        ->url(fn () => route('cetak.anggaran', $programKerja))
                        // This forces it to open in a new tab
                        ->openUrlInNewTab(),
                ]),
        ];
    }
}
