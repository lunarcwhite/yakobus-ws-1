<?php

namespace App\Utils\Event;

use Filament\Actions\Action;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\HtmlString;

class EventBudgetDetailsHelper
{
    /**
     * Get the Filament action configuration to view detailed event budgets in a modal.
     */
    public static function getBudgetDetailsAction(): Action
    {
        return Action::make('view_budget_details')
            ->modalHeading('Detail Anggaran Event')
            ->modalWidth('7xl')
            ->modalSubmitAction(false)
            ->modalCancelActionLabel('Tutup')
            ->schema(function (?Model $record = null) {
                if (!$record) {
                    return [];
                }
                $event = $record instanceof \App\Models\TanggalPelaksanaanKegiatan
                    ? $record
                    : $record->tanggalPelaksanaanKegiatan;
                $budgetItems = $event->anggaranProgramKerja()
                    ->with([
                        'itemAnggaran.kategoriItemAnggaran',
                        'sumberDana',
                        'satuanKuantitas',
                        'satuanFrekuensi',
                        'satuanVolume',
                        'updateAnggaranProgramKerja'
                    ])
                    ->get();

                if ($budgetItems->isEmpty() && !$event->updateAnggaranProgramKerja()->exists()) {
                    return [
                        \Filament\Forms\Components\Placeholder::make('no_budget')
                            ->hiddenLabel()
                            ->content('Event ini tidak memiliki detail anggaran.'),
                    ];
                }

                $hasOriginals = $event->updateAnggaranProgramKerja()->exists();
                $backupItems = [];
                if ($hasOriginals) {
                    $backupItems = $event->updateAnggaranProgramKerja()
                        ->with([
                            'itemAnggaran.kategoriItemAnggaran',
                            'sumberDana',
                            'satuanKuantitas',
                            'satuanFrekuensi',
                            'satuanVolume'
                        ])
                        ->get();
                }

                $rows = '';
                $grandTotalCurrent = 0;
                $grandTotalOriginal = 0;
                $processedBackupIds = [];

                foreach ($budgetItems as $item) {
                    $currentTotal = $item->total_budget_line;
                    
                    $original = null;
                    if ($hasOriginals) {
                        $original = $backupItems->first(function ($bk) use ($item) {
                            return $bk->id_anggaran_program_kerja == $item->id;
                        });
                        if ($original) {
                            $processedBackupIds[] = $original->id;
                        }
                    }

                    $originalTotal = 0;
                    if ($original) {
                        $originalTotal = $original->total_budget_line;
                    } elseif (!$hasOriginals) {
                        $originalTotal = $currentTotal;
                    }

                    $grandTotalCurrent += $currentTotal;
                    $grandTotalOriginal += $originalTotal;

                    $kategori = $item->itemAnggaran?->kategoriItemAnggaran?->nama_kategori_item_anggaran ?? '-';
                    $namaItem = $item->itemAnggaran?->nama_item_anggaran ?? '-';
                    $keterangan = $item->keterangan ? "<div style='font-size: 0.75rem; color: #6b7280; margin-top: 2px;'>{$item->keterangan}</div>" : "";

                    $q1 = "{$item->q1_kuantitas} " . ($item->satuanKuantitas?->satuan_kuantitas ?? '');
                    $q2 = "{$item->q2_frekuensi} " . ($item->satuanFrekuensi?->satuan_frekuensi ?? '');
                    $q3 = "{$item->q3_volume} " . ($item->satuanVolume?->satuan_volume ?? '');

                    $harga = 'Rp ' . number_format($item->harga_satuan, 0, ',', '.');
                    $sumber = $item->sumberDana?->sumber_dana ?? '-';

                    // Detect if this is a newly added budget line during/after design phase
                    $isNewItem = $hasOriginals && !$original;
                    $badgeBaru = '';
                    if ($isNewItem) {
                        $badgeBaru = " <span style='font-size: 0.7rem; color: #ffffff; background-color: #10b981; padding: 2px 6px; border-radius: 4px; font-weight: bold; margin-left: 4px; vertical-align: middle;'>Baru</span>";
                    }

                    // Q1 changes detection
                    $q1Html = "<div>{$q1}</div>";
                    if ($original && $item->q1_kuantitas != $original->q1_kuantitas) {
                        $origQ1 = "{$original->q1_kuantitas} " . ($original->satuanKuantitas?->satuan_kuantitas ?? '');
                        $q1Html = "
                            <div style='color: #d97706; font-weight: 600;'>{$q1}</div>
                            <div style='font-size: 0.75rem; color: #b45309; margin-top: 2px;'>Design: {$origQ1}</div>
                        ";
                    }

                    // Q2 changes detection
                    $q2Html = "<div>{$q2}</div>";
                    if ($original && $item->q2_frekuensi != $original->q2_frekuensi) {
                        $origQ2 = "{$original->q2_frekuensi} " . ($original->satuanFrekuensi?->satuan_frekuensi ?? '');
                        $q2Html = "
                            <div style='color: #d97706; font-weight: 600;'>{$q2}</div>
                            <div style='font-size: 0.75rem; color: #b45309; margin-top: 2px;'>Design: {$origQ2}</div>
                        ";
                    }

                    // Q3 changes detection
                    $q3Html = "<div>{$q3}</div>";
                    if ($original && $item->q3_volume != $original->q3_volume) {
                        $origQ3 = "{$original->q3_volume} " . ($original->satuanVolume?->satuan_volume ?? '');
                        $q3Html = "
                            <div style='color: #d97706; font-weight: 600;'>{$q3}</div>
                            <div style='font-size: 0.75rem; color: #b45309; margin-top: 2px;'>Design: {$origQ3}</div>
                        ";
                    }

                    // Harga Satuan changes detection
                    $hargaHtml = "<div>{$harga}</div>";
                    if ($original && $item->harga_satuan != $original->harga_satuan) {
                        $origHarga = 'Rp ' . number_format($original->harga_satuan, 0, ',', '.');
                        $hargaHtml = "
                            <div style='color: #d97706; font-weight: 600;'>{$harga}</div>
                            <div style='font-size: 0.75rem; color: #b45309; margin-top: 2px;'>Design: {$origHarga}</div>
                        ";
                    }

                    // Sumber Dana changes detection
                    $sumberHtml = "<span style='background-color: #f3f4f6; color: #374151; padding: 2px 8px; border-radius: 9999px; font-size: 0.75rem; font-weight: 500;'>{$sumber}</span>";
                    if ($original && $item->id_sumber_dana != $original->id_sumber_dana) {
                        $origSumber = $original->sumberDana?->sumber_dana ?? '-';
                        $sumberHtml = "
                            <span style='background-color: #fef3c7; color: #d97706; padding: 2px 8px; border-radius: 9999px; font-size: 0.75rem; font-weight: 600;'>{$sumber}</span>
                            <div style='font-size: 0.75rem; color: #b45309; margin-top: 4px;'>Design: {$origSumber}</div>
                        ";
                    }

                    // Total Budget line changes detection
                    $totalFormatted = 'Rp ' . number_format($currentTotal, 0, ',', '.');
                    $totalHtml = '';
                    $rowStyle = '';

                    if ($original && $currentTotal != $originalTotal) {
                        $diff = (($currentTotal - $originalTotal) / $originalTotal) * 100;
                        $simbol = $diff > 0 ? '+' : '';
                        $teksPersentase = $simbol . round($diff, 1) . "%";
                        $formatAsli = 'Rp ' . number_format($originalTotal, 0, ',', '.');

                        $bgColor = $diff > 20 ? '#fee2e2' : '#fef3c7';
                        $textColor = $diff > 20 ? '#991b1b' : '#92400e';
                        $borderColor = $diff > 20 ? '#fca5a5' : '#fcd34d';

                        $rowStyle = "background-color: rgba(245, 158, 11, 0.05);";
                        $totalHtml = "
                            <span style='display: inline-block; background-color: {$bgColor}; color: {$textColor}; border: 1px solid {$borderColor}; padding: 2px 8px; border-radius: 9999px; font-size: 0.875rem; font-weight: bold;'>
                                {$totalFormatted}
                            </span>
                            <div style='font-size: 0.75rem; color: #4b5563; font-weight: normal; margin-top: 4px;'>
                                Design: {$formatAsli} ({$teksPersentase})
                            </div>
                        ";
                    } elseif ($isNewItem) {
                        $rowStyle = "background-color: rgba(16, 185, 129, 0.05);";
                        $totalHtml = "
                            <span style='display: inline-block; background-color: #d1fae5; color: #065f46; border: 1px solid #6ee7b7; padding: 2px 8px; border-radius: 9999px; font-size: 0.875rem; font-weight: bold;'>
                                {$totalFormatted}
                            </span>
                            <div style='font-size: 0.75rem; color: #059669; font-weight: normal; margin-top: 4px;'>
                                Budget line baru (Design: Rp 0)
                            </div>
                        ";
                    } else {
                        $totalHtml = "
                            <div style='font-weight: bold;'>{$totalFormatted}</div>
                        ";
                    }

                    $rows .= "
                        <tr style='border-bottom: 1px solid #e5e7eb; {$rowStyle}'>
                            <td style='padding: 12px; font-size: 0.875rem; color: #374151;'>{$kategori}</td>
                            <td style='padding: 12px; font-size: 0.875rem; color: #1f2937; font-weight: 500;'>
                                <div>{$namaItem}{$badgeBaru}</div>
                                {$keterangan}
                            </td>
                            <td style='padding: 12px; font-size: 0.875rem; color: #4b5563; text-align: center;'>{$q1Html}</td>
                            <td style='padding: 12px; font-size: 0.875rem; color: #4b5563; text-align: center;'>{$q2Html}</td>
                            <td style='padding: 12px; font-size: 0.875rem; color: #4b5563; text-align: center;'>{$q3Html}</td>
                            <td style='padding: 12px; font-size: 0.875rem; color: #4b5563; text-align: right;'>{$hargaHtml}</td>
                            <td style='padding: 12px; font-size: 0.875rem; color: #4b5563; text-align: center;'>{$sumberHtml}</td>
                            <td style='padding: 12px; font-size: 0.875rem; color: #111827; text-align: right;'>
                                {$totalHtml}
                            </td>
                        </tr>
                    ";
                }

                // Process deleted backup items
                if ($hasOriginals) {
                    $deletedItems = $backupItems->filter(fn($bk) => !in_array($bk->id, $processedBackupIds));
                    foreach ($deletedItems as $item) {
                        $originalTotal = $item->total_budget_line;
                        $grandTotalOriginal += $originalTotal;

                        $kategori = $item->itemAnggaran?->kategoriItemAnggaran?->nama_kategori_item_anggaran ?? '-';
                        $namaItem = $item->itemAnggaran?->nama_item_anggaran ?? '-';
                        $keterangan = $item->keterangan ? "<div style='font-size: 0.75rem; color: #6b7280; margin-top: 2px;'>{$item->keterangan}</div>" : "";

                        $q1 = "{$item->q1_kuantitas} " . ($item->satuanKuantitas?->satuan_kuantitas ?? '');
                        $q2 = "{$item->q2_frekuensi} " . ($item->satuanFrekuensi?->satuan_frekuensi ?? '');
                        $q3 = "{$item->q3_volume} " . ($item->satuanVolume?->satuan_volume ?? '');

                        $harga = 'Rp ' . number_format($item->harga_satuan, 0, ',', '.');
                        $sumber = $item->sumberDana?->sumber_dana ?? '-';

                        $badgeDihapus = " <span style='font-size: 0.7rem; color: #ffffff; background-color: #ef4444; padding: 2px 6px; border-radius: 4px; font-weight: bold; margin-left: 4px; vertical-align: middle;'>Dihapus</span>";

                        $q1Html = "
                            <div style='color: #ef4444; text-decoration: line-through;'>-</div>
                            <div style='font-size: 0.75rem; color: #991b1b; margin-top: 2px;'>Design: {$q1}</div>
                        ";
                        $q2Html = "
                            <div style='color: #ef4444; text-decoration: line-through;'>-</div>
                            <div style='font-size: 0.75rem; color: #991b1b; margin-top: 2px;'>Design: {$q2}</div>
                        ";
                        $q3Html = "
                            <div style='color: #ef4444; text-decoration: line-through;'>-</div>
                            <div style='font-size: 0.75rem; color: #991b1b; margin-top: 2px;'>Design: {$q3}</div>
                        ";
                        $hargaHtml = "
                            <div style='color: #ef4444; text-decoration: line-through;'>-</div>
                            <div style='font-size: 0.75rem; color: #991b1b; margin-top: 2px;'>Design: {$harga}</div>
                        ";
                        $sumberHtml = "
                            <span style='background-color: #fee2e2; color: #991b1b; padding: 2px 8px; border-radius: 9999px; font-size: 0.75rem; font-weight: 600; text-decoration: line-through;'>-</span>
                            <div style='font-size: 0.75rem; color: #991b1b; margin-top: 4px;'>Design: {$sumber}</div>
                        ";

                        $formatAsli = 'Rp ' . number_format($originalTotal, 0, ',', '.');
                        $totalHtml = "
                            <span style='display: inline-block; background-color: #fee2e2; color: #991b1b; border: 1px solid #fca5a5; padding: 2px 8px; border-radius: 9999px; font-size: 0.875rem; font-weight: bold;'>
                                Rp 0
                            </span>
                            <div style='font-size: 0.75rem; color: #4b5563; font-weight: normal; margin-top: 4px;'>
                                Design: {$formatAsli} (-100%)
                            </div>
                        ";

                        $rows .= "
                            <tr style='border-bottom: 1px solid #e5e7eb; background-color: rgba(239, 68, 68, 0.03);'>
                                <td style='padding: 12px; font-size: 0.875rem; color: #374151;'>{$kategori}</td>
                                <td style='padding: 12px; font-size: 0.875rem; color: #1f2937; font-weight: 500;'>
                                    <div style='color: #4b5563; text-decoration: line-through;'>{$namaItem}{$badgeDihapus}</div>
                                    {$keterangan}
                                </td>
                                <td style='padding: 12px; font-size: 0.875rem; color: #4b5563; text-align: center;'>{$q1Html}</td>
                                <td style='padding: 12px; font-size: 0.875rem; color: #4b5563; text-align: center;'>{$q2Html}</td>
                                <td style='padding: 12px; font-size: 0.875rem; color: #4b5563; text-align: center;'>{$q3Html}</td>
                                <td style='padding: 12px; font-size: 0.875rem; color: #4b5563; text-align: right;'>{$hargaHtml}</td>
                                <td style='padding: 12px; font-size: 0.875rem; color: #4b5563; text-align: center;'>{$sumberHtml}</td>
                                <td style='padding: 12px; font-size: 0.875rem; color: #111827; text-align: right;'>
                                    {$totalHtml}
                                </td>
                            </tr>
                        ";
                    }
                }

                $grandTotalFormatted = 'Rp ' . number_format($grandTotalCurrent, 0, ',', '.');
                $footerInfo = '';
                if ($grandTotalOriginal > 0 && $grandTotalCurrent != $grandTotalOriginal) {
                    $diffGrand = (($grandTotalCurrent - $grandTotalOriginal) / $grandTotalOriginal) * 100;
                    $simbolGrand = $diffGrand > 0 ? '+' : '';
                    $colorGrand = $diffGrand > 20 ? '#ef4444' : '#f59e0b';
                    $formatOriginal = 'Rp ' . number_format($grandTotalOriginal, 0, ',', '.');
                    $footerInfo = "<div style='font-size: 0.875rem; color: #4b5563; font-weight: normal; margin-top: 4px;'>
                         Sebelumnya (Design): <strong>{$formatOriginal}</strong> 
                        <span style='color: {$colorGrand}; font-weight: bold;'>({$simbolGrand}" . round($diffGrand, 1) . "%)</span>
                    </div>";
                }

                $printUrl = route('submit.perencanaan.budget', ['projectId' => $event->id_program_kerja, 'eventId' => $event->id, 'phase' => 'planning']);

                $tableHtml = "
                    <div style='display: flex; justify-content: flex-end; margin-bottom: 16px;'>
                        <a href='{$printUrl}' target='_blank' style='
                            display: inline-flex;
                            align-items: center;
                            gap: 8px;
                            background-color: #d97706;
                            color: white;
                            font-weight: 600;
                            font-size: 0.875rem;
                            padding: 8px 16px;
                            border-radius: 6px;
                            text-decoration: none;
                            box-shadow: 0 1px 2px rgba(0,0,0,0.05);
                        '>
                            <svg style='width: 16px; height: 16px;' fill='none' stroke='currentColor' stroke-width='2' viewBox='0 0 24 24'>
                                <path stroke-linecap='round' stroke-linejoin='round' d='M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z'></path>
                            </svg>
                            Cetak PDF
                        </a>
                    </div>
                    <div style='overflow-x: auto; border: 1px solid #e5e7eb; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.05);'>
                        <table style='width: 100%; border-collapse: collapse; text-align: left;'>
                            <thead>
                                <tr style='background-color: #f9fafb; border-bottom: 2px solid #e5e7eb;'>
                                    <th style='padding: 12px; font-size: 0.75rem; font-weight: bold; color: #4b5563; text-transform: uppercase;'>Kategori</th>
                                    <th style='padding: 12px; font-size: 0.75rem; font-weight: bold; color: #4b5563; text-transform: uppercase;'>Item Anggaran</th>
                                    <th style='padding: 12px; font-size: 0.75rem; font-weight: bold; color: #4b5563; text-transform: uppercase; text-align: center;'>Q1</th>
                                    <th style='padding: 12px; font-size: 0.75rem; font-weight: bold; color: #4b5563; text-transform: uppercase; text-align: center;'>Q2</th>
                                    <th style='padding: 12px; font-size: 0.75rem; font-weight: bold; color: #4b5563; text-transform: uppercase; text-align: center;'>Q3</th>
                                    <th style='padding: 12px; font-size: 0.75rem; font-weight: bold; color: #4b5563; text-transform: uppercase; text-align: right;'>Harga</th>
                                    <th style='padding: 12px; font-size: 0.75rem; font-weight: bold; color: #4b5563; text-transform: uppercase; text-align: center;'>Sumber</th>
                                    <th style='padding: 12px; font-size: 0.75rem; font-weight: bold; color: #4b5563; text-transform: uppercase; text-align: right;'>Total</th>
                                </tr>
                            </thead>
                            <tbody>
                                {$rows}
                                <tr style='background-color: #f9fafb; border-top: 2px solid #e5e7eb;'>
                                    <td colspan='7' style='padding: 16px 12px; font-size: 1rem; font-weight: bold; color: #374151; text-align: right;'>Total Budget:</td>
                                    <td style='padding: 16px 12px; font-size: 1.125rem; font-weight: 800; color: #111827; text-align: right;'>
                                        <div>{$grandTotalFormatted}</div>
                                        {$footerInfo}
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                ";

                return [
                    \Filament\Forms\Components\Placeholder::make('budget_table')
                        ->hiddenLabel()
                        ->content(new HtmlString($tableHtml)),
                ];
            });
    }

    /**
     * Return TextColumn Filament untuk budget kegiatan.
     */
    public static function getBudgetTableColumn(): \Filament\Tables\Columns\TextColumn
    {
        return \Filament\Tables\Columns\TextColumn::make('total_budget')
            ->getStateUsing(function (Model $record) {
                return $record->tanggalPelaksanaanKegiatan->anggaranProgramKerja()->sum('total_budget_line');
            })
            ->tooltip('Klik untuk melihat rincian budget')
            ->money('IDR', locale: 'id')
            ->label('Planning Budget')
            ->description(function (Model $record) {
                $originalBudget = (float) $record->tanggalPelaksanaanKegiatan->updateAnggaranProgramKerja()->sum('total_budget_line');
                $currentBudget = (float) $record->tanggalPelaksanaanKegiatan->anggaranProgramKerja()->sum('total_budget_line');

                if ($originalBudget > 0 && $currentBudget != $originalBudget) {
                    $persentase = (($currentBudget - $originalBudget) / $originalBudget) * 100;
                    $simbol = $persentase > 0 ? "+" : "";
                    $teksPersentase = $simbol . round($persentase, 1) . "%";
                    $formatAsli = 'Rp ' . number_format($originalBudget, 0, ',', '.');
                    return new HtmlString("Design: {$formatAsli} <br/> ({$teksPersentase})");
                }
                return null;
            })
            ->action(self::getBudgetDetailsAction());
    }

    /**
     * Get the Filament action configuration to view detailed design event budgets in a modal.
     */
    public static function getDesignBudgetDetailsAction(): Action
    {
        return Action::make('view_design_budget_details')
            ->modalHeading('Detail Anggaran Awal (Desain) Event')
            ->modalWidth('7xl')
            ->modalSubmitAction(false)
            ->modalCancelActionLabel('Tutup')
            ->schema(fn(?Model $record = null) => self::getDesignBudgetDetailsSchema($record));
    }

    /**
     * Get the schema components array for design budget details.
     */
    public static function getDesignBudgetDetailsSchema(?Model $record = null): array
    {
        if (!$record) {
            return [];
        }
        $event = $record instanceof \App\Models\TanggalPelaksanaanKegiatan
            ? $record
            : $record->tanggalPelaksanaanKegiatan;

        $hasOriginals = $event->updateAnggaranProgramKerja()->exists();

        if ($hasOriginals) {
            $budgetItems = $event->updateAnggaranProgramKerja()
                ->with([
                    'itemAnggaran.kategoriItemAnggaran',
                    'sumberDana',
                    'satuanKuantitas',
                    'satuanFrekuensi',
                    'satuanVolume'
                ])
                ->get();
        } else {
            $budgetItems = $event->anggaranProgramKerja()
                ->with([
                    'itemAnggaran.kategoriItemAnggaran',
                    'sumberDana',
                    'satuanKuantitas',
                    'satuanFrekuensi',
                    'satuanVolume'
                ])
                ->get();
        }

        if ($budgetItems->isEmpty()) {
            return [
                \Filament\Forms\Components\Placeholder::make('no_budget')
                    ->hiddenLabel()
                    ->content('Event ini tidak memiliki detail anggaran desain.'),
            ];
        }

        $rows = '';
        $grandTotal = 0;

        foreach ($budgetItems as $item) {
            $q1_val = $item->q1_kuantitas;
            $q2_val = $item->q2_frekuensi;
            $q3_val = $item->q3_volume;
            $harga_val = $item->harga_satuan;
            $total_val = $item->total_budget_line;

            $grandTotal += $total_val;

            $kategori = $item->itemAnggaran?->kategoriItemAnggaran?->nama_kategori_item_anggaran ?? '-';
            $namaItem = $item->itemAnggaran?->nama_item_anggaran ?? '-';
            $keterangan = $item->keterangan ? "<div style='font-size: 0.75rem; color: #6b7280; margin-top: 2px;'>{$item->keterangan}</div>" : "";

            $q1 = "{$q1_val} " . ($item->satuanKuantitas?->satuan_kuantitas ?? '');
            $q2 = "{$q2_val} " . ($item->satuanFrekuensi?->satuan_frekuensi ?? '');
            $q3 = "{$q3_val} " . ($item->satuanVolume?->satuan_volume ?? '');
            $harga = 'Rp ' . number_format($harga_val, 0, ',', '.');
            $sumber = $item->sumberDana?->sumber_dana ?? '-';
            $total = 'Rp ' . number_format($total_val, 0, ',', '.');

            $rows .= "
                <tr style='border-bottom: 1px solid #e5e7eb;'>
                    <td style='padding: 12px; font-size: 0.875rem; color: #374151;'>{$kategori}</td>
                    <td style='padding: 12px; font-size: 0.875rem; color: #1f2937; font-weight: 500;'>
                        <div>{$namaItem}</div>
                        {$keterangan}
                    </td>
                    <td style='padding: 12px; font-size: 0.875rem; color: #4b5563; text-align: center;'>{$q1}</td>
                    <td style='padding: 12px; font-size: 0.875rem; color: #4b5563; text-align: center;'>{$q2}</td>
                    <td style='padding: 12px; font-size: 0.875rem; color: #4b5563; text-align: center;'>{$q3}</td>
                    <td style='padding: 12px; font-size: 0.875rem; color: #4b5563; text-align: right;'>{$harga}</td>
                    <td style='padding: 12px; font-size: 0.875rem; color: #4b5563; text-align: center;'>{$sumber}</td>
                    <td style='padding: 12px; font-size: 0.875rem; color: #111827; text-align: right;'>{$total}</td>
                </tr>
            ";
        }

        $grandTotalFormatted = 'Rp ' . number_format($grandTotal, 0, ',', '.');

        $printUrl = route('submit.perencanaan.budget', ['projectId' => $event->id_program_kerja, 'eventId' => $event->id, 'phase' => 'design']);

        $tableHtml = "
            <div style='display: flex; justify-content: flex-end; margin-bottom: 16px;'>
                <a href='{$printUrl}' target='_blank' style='
                    display: inline-flex;
                    align-items: center;
                    gap: 8px;
                    background-color: #d97706;
                    color: white;
                    font-weight: 600;
                    font-size: 0.875rem;
                    padding: 8px 16px;
                    border-radius: 6px;
                    text-decoration: none;
                    box-shadow: 0 1px 2px rgba(0,0,0,0.05);
                '>
                    <svg style='width: 16px; height: 16px;' fill='none' stroke='currentColor' stroke-width='2' viewBox='0 0 24 24'>
                        <path stroke-linecap='round' stroke-linejoin='round' d='M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z'></path>
                    </svg>
                    Cetak PDF
                </a>
            </div>
            <div style='overflow-x: auto; border: 1px solid #e5e7eb; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.05);'>
                <table style='width: 100%; border-collapse: collapse; text-align: left;'>
                    <thead>
                        <tr style='background-color: #f9fafb; border-bottom: 2px solid #e5e7eb;'>
                            <th style='padding: 12px; font-size: 0.75rem; font-weight: bold; color: #4b5563; text-transform: uppercase;'>Kategori</th>
                            <th style='padding: 12px; font-size: 0.75rem; font-weight: bold; color: #4b5563; text-transform: uppercase;'>Item Anggaran</th>
                            <th style='padding: 12px; font-size: 0.75rem; font-weight: bold; color: #4b5563; text-transform: uppercase; text-align: center;'>Q1</th>
                            <th style='padding: 12px; font-size: 0.75rem; font-weight: bold; color: #4b5563; text-transform: uppercase; text-align: center;'>Q2</th>
                            <th style='padding: 12px; font-size: 0.75rem; font-weight: bold; color: #4b5563; text-transform: uppercase; text-align: center;'>Q3</th>
                            <th style='padding: 12px; font-size: 0.75rem; font-weight: bold; color: #4b5563; text-transform: uppercase; text-align: right;'>Harga</th>
                            <th style='padding: 12px; font-size: 0.75rem; font-weight: bold; color: #4b5563; text-transform: uppercase; text-align: center;'>Sumber</th>
                            <th style='padding: 12px; font-size: 0.75rem; font-weight: bold; color: #4b5563; text-transform: uppercase; text-align: right;'>Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        {$rows}
                        <tr style='background-color: #f9fafb; border-top: 2px solid #e5e7eb;'>
                            <td colspan='7' style='padding: 16px 12px; font-size: 1rem; font-weight: bold; color: #374151; text-align: right;'>Total Budget Awal (Desain):</td>
                            <td style='padding: 16px 12px; font-size: 1.125rem; font-weight: 800; color: #111827; text-align: right;'>{$grandTotalFormatted}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        ";

        return [
            \Filament\Forms\Components\Placeholder::make('budget_table')
                ->hiddenLabel()
                ->content(new HtmlString($tableHtml)),
        ];
    }
}
