<?php

namespace App\Filament\Resources\AnggaranProgramKerjas\Pages;

use App\Enums\StatusApproval;
use App\Filament\Actions\AjukanProgramKerjaAction;
use App\Filament\Helpers\CustomizedRateBadgeHelper;
use App\Filament\Resources\AnggaranProgramKerjas\AnggaranProgramKerjaResource;
use App\Models\AnggaranProgramKerja;
use App\Utils\QueryUtils;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Database\Eloquent\Model;

class ViewAnggaranProgramKerja extends ViewRecord
{
    protected static string $resource = AnggaranProgramKerjaResource::class;

    protected static ?string $title = 'Lihat budget project';

    public function getRecord(): Model
    {
        $record = parent::getRecord();
        $idProgram = $record->id_program_kerja;

        $allAnggaran = AnggaranProgramKerja::where('id_program_kerja', $idProgram)
            ->with([
                'itemAnggaran',
                'tanggalPelaksanaanKegiatan',
                'programKerja',
                'satuanKuantitas',
                'satuanFrekuensi',
                'satuanVolume',
                'itemAnggaran.kategoriItemAnggaran',
            ])
            ->get();

        $record->nama_project = $allAnggaran->first()->programKerja->nama_program_kerja;
        $record->anggaran_project = QueryUtils::getGrandTotal(['id_program_kerja' => $idProgram]);

        $record->tanggalPelaksanaanKegiatan = $allAnggaran
            ->groupBy(fn($item) => $item->tanggalPelaksanaanKegiatan?->id)
            ->map(function ($itemsInEvent) {

                $firstItem = $itemsInEvent->first();
                $event = $firstItem?->tanggalPelaksanaanKegiatan;

                $formatQty = fn($value, $unit) =>
                $value !== null
                    ? trim($value . ' ' . ($unit ?? ''))
                    : '-';

                $formatRupiah = fn($value) =>
                'Rp ' . number_format($value ?? 0, 0, ',', '.');

                return [
                    'nama_kegiatan' =>
                    'Total budget dari ' .
                        ($event?->nama_event_dengan_tanggal ?? '-') .
                        ' : ' .
                        $formatRupiah($itemsInEvent->sum('total_budget_line')),

                    // ✔ Sesuaikan dengan Infolist: event → budgetCategories
                    'budgetCategories' => $itemsInEvent
                        ->groupBy(fn($item) => $item->itemAnggaran?->kategoriItemAnggaran?->id)
                        ->map(function ($itemsInCategory) use ($formatQty) {

                            $first = $itemsInCategory->first();
                            $kategori = $first?->itemAnggaran?->kategoriItemAnggaran;

                            return [
                                // ✔ sesuai Infolist
                                'nama_kategori' => $kategori?->nama_kategori_item_anggaran ?? '-',

                                // ✔ Items (list of budget lines)
                                'items' => $itemsInCategory->map(function ($item) use ($formatQty) {

                                    $satuanItem = $item->itemAnggaran?->satuan_item_anggaran ?? '';
                                    $hargaSatuan = $item->harga_satuan;
                                    $customizedRate = CustomizedRateBadgeHelper::make($item->itemAnggaran?->nama_item_anggaran, $hargaSatuan);
                                    $rateFormatted =
                                        'Rp ' .
                                        number_format($hargaSatuan, 0, ',', '.') .
                                        ($satuanItem ? ' / ' . $satuanItem : '') . $customizedRate;

                                    return [
                                        'nama_item_anggaran' => $item->itemAnggaran?->nama_item_anggaran ?? '-',
                                        'harga_satuan' => $rateFormatted,
                                        'keterangan' => $item->keterangan,

                                        'qty' => $formatQty(
                                            $item->q1_kuantitas,
                                            $item->satuanKuantitas?->satuan_kuantitas
                                        ),

                                        'freq' => $formatQty(
                                            $item->q2_frekuensi,
                                            $item->satuanFrekuensi?->satuan_frekuensi
                                        ),

                                        'vol' => $formatQty(
                                            $item->q3_volume,
                                            $item->satuanVolume?->satuan_volume
                                        ),

                                        'total_budget_line' => $item->total_budget_line,
                                    ];
                                })->values()->toArray(),
                            ];
                        })
                        ->values()
                        ->toArray(),
                ];
            })
            ->values()
            ->toArray();

        return $record;
    }

    protected function getHeaderActions(): array
    {
        $record = parent::getRecord();
        $idProgramKerja = $record->id_program_kerja;
        return [
            AjukanProgramKerjaAction::make($idProgramKerja),
            EditAction::make()
                ->visible(function () use ($idProgramKerja, $record) {
                    return $idProgramKerja == auth()->user()->id_organization || in_array(
                        $record->programKerja->status_approval,
                        StatusApproval::showForEditable()
                    );
                })
        ];
    }
}
