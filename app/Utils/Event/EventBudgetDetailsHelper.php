<?php

namespace App\Utils\Event;

use App\Enums\StatusApprovalPencairanAnggaran;
use App\Enums\StatusApprovalProposal;
use App\Models\HonorNonEkskur;
use App\Models\PenggunaanAnggaran;
use App\Models\ProgramKerja;
use App\Models\RealisasiAnggaran;
use App\Models\RincianItemPencairanAnggaran;
use App\Models\TanggalPelaksanaanKegiatan;
use App\Utils\Budget\BudgetPhaseCalculator;
use Filament\Actions\Action;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\HtmlString;

class EventBudgetDetailsHelper
{
    /** Monitoring has explicit filters; approval pages keep their existing unfiltered record contract. */
    public static function getMonitoringDetailsAction(string $phase, \Closure $filters): Action
    {
        $name = match ($phase) {
            'design' => 'view_design_budget_details',
            'planning' => 'view_budget_details',
            'preparation' => 'view_preparation_budget_details',
            'reporting' => 'view_reporting_budget_details',
        };

        return Action::make($name)
            ->modalHeading('Rincian Budget '.ucfirst($phase))
            ->modalWidth('7xl')
            ->modalSubmitAction(false)
            ->modalCancelActionLabel('Tutup')
            ->modalContent(function (?Model $record = null) use ($phase, $filters) {
                if (! $record instanceof TanggalPelaksanaanKegiatan) {
                    throw new \DomainException('Record event wajib tersedia untuk rincian Monitoring Budget.');
                }
                $data = app(\App\Services\Budget\MonitoringBudgetDetails::class)->build((int) $record->getKey(), $phase, $filters());

                return view('filament.widgets.anggaran.monitoring-budget-details', compact('data'));
            });
    }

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

                $isEventPastDesign = false;
                if ($event instanceof TanggalPelaksanaanKegiatan && $event->relationLoaded('programKerja') && $event->programKerja) {
                    $isEventPastDesign = $event->programKerja->status_approval === \App\Enums\StatusApproval::DIAPPROVE_PLH
                        || (is_numeric($event->programKerja->status_approval) && (int) $event->programKerja->status_approval === \App\Enums\StatusApproval::DIAPPROVE_PLH->value);
                } elseif ($event instanceof TanggalPelaksanaanKegiatan) {
                    $isEventPastDesign = $event->programKerja?->status_approval === \App\Enums\StatusApproval::DIAPPROVE_PLH
                        || (is_numeric($event->programKerja?->status_approval) && (int) $event->programKerja?->status_approval === \App\Enums\StatusApproval::DIAPPROVE_PLH->value);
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
                        $originalTotal = ($item->input_phase === 'Planning') ? 0 : $currentTotal;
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
                    $isNewItem = ($hasOriginals && !$original) || (!$hasOriginals && $item->input_phase === 'Planning');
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
                } elseif ($grandTotalOriginal == 0 && $grandTotalCurrent > 0 && $isEventPastDesign) {
                    $footerInfo = "<div style='font-size: 0.875rem; color: #059669; font-weight: normal; margin-top: 4px;'>
                         Sebelumnya (Design): <strong>Rp 0</strong> 
                        <span style='color: #059669; font-weight: bold;'>(Budget line baru)</span>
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
                $event = $record instanceof \App\Models\TanggalPelaksanaanKegiatan
                    ? $record
                    : $record->tanggalPelaksanaanKegiatan;

                if (!$event) {
                    return 0;
                }

                return $event->relationLoaded('anggaranProgramKerja')
                    ? $event->anggaranProgramKerja->sum('total_budget_line')
                    : $event->anggaranProgramKerja()->sum('total_budget_line');
            })
            ->tooltip('Klik untuk melihat rincian budget')
            ->money('IDR', locale: 'id')
            ->label('Planning Budget')
            ->description(function (Model $record) {
                $event = $record instanceof \App\Models\TanggalPelaksanaanKegiatan
                    ? $record
                    : $record->tanggalPelaksanaanKegiatan;

                if (!$event) {
                    return null;
                }

                $originalBudget = (float) ($event->relationLoaded('updateAnggaranProgramKerja')
                    ? $event->updateAnggaranProgramKerja->sum('total_budget_line')
                    : $event->updateAnggaranProgramKerja()->sum('total_budget_line'));

                $currentBudget = (float) ($event->relationLoaded('anggaranProgramKerja')
                    ? $event->anggaranProgramKerja->sum('total_budget_line')
                    : $event->anggaranProgramKerja()->sum('total_budget_line'));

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
     * Return TextColumn Filament untuk LPJ / Realisasi Anggaran.
     */
    public static function getLpjTableColumn(string $name = 'total_lpj'): \Filament\Tables\Columns\TextColumn
    {
        return \Filament\Tables\Columns\TextColumn::make($name)
            ->getStateUsing(function (Model $record) {
                if ($record instanceof \App\Models\ApprovalLpj) {
                    return (float) ($record->tanggalFrekuensi?->realisasiAnggaran()->sum('total') ?? 0);
                }
                if ($record instanceof \App\Models\TanggalFrekuensiPelaksanaanProject) {
                    return (float) ($record->realisasiAnggaran()->sum('total') ?? 0);
                }
                if ($record instanceof \App\Models\TanggalPelaksanaanKegiatan) {
                    $frekuensiIds = $record->tanggalFrekuensiPelaksanaanProject()->pluck('id')->toArray();
                    return (float) (\App\Models\RealisasiAnggaran::whereIn('id_tgl_frekuensi', $frekuensiIds)->sum('total') ?? 0);
                }
                return 0.0;
            })
            ->tooltip('Klik untuk melihat rincian realisasi & pelaporan')
            ->money('IDR', locale: 'id')
            ->label('Total LPJ')
            ->action(self::getReportingBudgetDetailsAction());
    }

    /**
     * Return TextColumn Filament untuk Budget Persiapan / Pencairan Dana.
     */
    public static function getPreparationBudgetTableColumn(string $name = 'budget_cair'): \Filament\Tables\Columns\TextColumn
    {
        return \Filament\Tables\Columns\TextColumn::make($name)
            ->getStateUsing(function (Model $record) {
                if ($record instanceof \App\Models\ApprovalLpj) {
                    if (!$record->tanggalFrekuensi) {
                        return 0.0;
                    }
                    return (float) \App\Utils\Budget\LpjBudgetHelper::calculateTotalAnggaran($record->tanggalFrekuensi);
                }
                if ($record instanceof \App\Models\TanggalFrekuensiPelaksanaanProject) {
                    return (float) \App\Utils\Budget\LpjBudgetHelper::calculateTotalAnggaran($record);
                }
                if ($record instanceof \App\Models\TanggalPelaksanaanKegiatan) {
                    return (float) \App\Utils\Budget\BudgetPhaseCalculator::getPersiapanBudget($record);
                }
                return 0.0;
            })
            ->tooltip('Klik untuk melihat rincian pencairan dana')
            ->money('IDR', locale: 'id')
            ->label('Budget')
            ->action(self::getPreparationBudgetDetailsAction());
    }

    /**
     * Get the Filament action configuration to view detailed design event budgets in a modal.
     */
    public static function getDesignBudgetDetailsAction(bool $showPrint = false): Action
    {
        return Action::make('view_design_budget_details')
            ->modalHeading('Detail Anggaran Awal (Desain) Event')
            ->modalWidth('7xl')
            ->modalSubmitAction(false)
            ->modalCancelActionLabel('Tutup')
            ->schema(fn(?Model $record = null) => self::getDesignBudgetDetailsSchema($record, $showPrint));
    }

    /**
     * Get the schema components array for design budget details.
     */
    public static function getDesignBudgetDetailsSchema(?Model $record = null, bool $showPrint = false): array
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
                ->where(function ($q) {
                    $q->whereNull('input_phase')
                        ->orWhere('input_phase', '!=', 'Planning');
                })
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
                    ->content('Event ini tidak memiliki detail alokasi anggaran pada fase Desain (Anggaran Desain: Rp 0).'),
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

        $printButtonHtml = '';
        if ($showPrint) {
            $printUrl = route('submit.perencanaan.budget', ['projectId' => $event->id_program_kerja, 'eventId' => $event->id, 'phase' => 'design']);
            $printButtonHtml = "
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
            </div>";
        }

        $tableHtml = "
            {$printButtonHtml}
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

    /**
     * Get the Filament action configuration to view detailed preparation budget in a modal.
     */
    public static function getPreparationBudgetDetailsAction(): Action
    {
        return Action::make('view_preparation_budget_details')
            ->modalHeading(function (?Model $record = null) {
                if ($record instanceof \App\Models\ApprovalLpj) {
                    $namaKegiatan = $record->tanggalFrekuensi?->tanggalPelaksanaanKegiatan?->nama_kegiatan ?? 'Event';
                    return "Detail Anggaran Persiapan (Pencairan) - {$namaKegiatan}";
                }
                if ($record instanceof \App\Models\TanggalFrekuensiPelaksanaanProject) {
                    $namaKegiatan = $record->tanggalPelaksanaanKegiatan?->nama_kegiatan ?? 'Event';
                    return "Detail Anggaran Persiapan (Pencairan) - {$namaKegiatan}";
                }
                if ($record instanceof \App\Models\TanggalPelaksanaanKegiatan) {
                    return "Detail Anggaran Persiapan Event - {$record->nama_kegiatan}";
                }
                return 'Detail Anggaran Persiapan Event';
            })
            ->modalWidth('7xl')
            ->modalSubmitAction(false)
            ->modalCancelActionLabel('Tutup')
            ->schema(fn(?Model $record = null) => self::getPreparationBudgetDetailsSchema($record));
    }

    /**
     * Get the schema components array for preparation budget details.
     */
    public static function getPreparationBudgetDetailsSchema(?Model $record = null): array
    {
        if (!$record) {
            return [];
        }

        $frekuensi = null;
        $event = null;

        if ($record instanceof \App\Models\ApprovalLpj) {
            $frekuensi = $record->tanggalFrekuensi;
            $event = $frekuensi?->tanggalPelaksanaanKegiatan;
        } elseif ($record instanceof \App\Models\TanggalFrekuensiPelaksanaanProject) {
            $frekuensi = $record;
            $event = $frekuensi->tanggalPelaksanaanKegiatan;
        } elseif ($record instanceof \App\Models\TanggalPelaksanaanKegiatan) {
            $event = $record;
        } elseif (isset($record->tanggalPelaksanaanKegiatan)) {
            $event = $record->tanggalPelaksanaanKegiatan;
        }

        if (!$event) {
            return [
                \Filament\Forms\Components\Placeholder::make('no_event')
                    ->hiddenLabel()
                    ->content('Data kegiatan / event tidak ditemukan.'),
            ];
        }

        $isMultiTanggal = $event->frekuensi?->isMultiTanggal() ?? false;

        if ($frekuensi && $isMultiTanggal) {
            $frekuensiIds = [$frekuensi->id];
        } else {
            $frekuensiIds = $event->tanggalFrekuensiPelaksanaanProject()->pluck('id')->toArray();
        }

        $pencairanItems = RincianItemPencairanAnggaran::query()
            ->whereHas('pengajuanPencairanAnggaran', function ($q) use ($event, $frekuensiIds, $frekuensi, $isMultiTanggal) {
                $q->where('status_approval', StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE)
                    ->where(function ($w) use ($event, $frekuensiIds, $frekuensi, $isMultiTanggal) {
                        if ($frekuensi && $isMultiTanggal) {
                            $w->where('id_tgl_frekuensi', $frekuensi->id);
                        } else {
                            $w->where('id_tanggal_pelaksanaan_kegiatan', $event->id);
                            if (!empty($frekuensiIds)) {
                                $w->orWhereIn('id_tgl_frekuensi', $frekuensiIds);
                            }
                        }
                    });
            })
            ->with([
                'pengajuanPencairanAnggaran.pengajuanAnggaranDiambil',
                'anggaranProgramKerja.itemAnggaran.kategoriItemAnggaran',
                'anggaranProgramKerja.sumberDana',
            ])
            ->get();

        $honorQuery = HonorNonEkskur::query()
            ->where('id_tanggal_pelaksanaan_kegiatan', $event->id)
            ->whereHas('pengajuanHonor', function ($q) {
                $q->where('status_approval', '!=', StatusApprovalProposal::DIREJECT_FINANCE);
            });

        if ($frekuensi && $isMultiTanggal && $frekuensi->tanggal_mulai) {
            $monthNum = (int) \Carbon\Carbon::parse($frekuensi->tanggal_mulai)->format('n');
            $monthName = \Carbon\Carbon::parse($frekuensi->tanggal_mulai)->translatedFormat('F');
            $honorQuery->where(function ($hq) use ($monthNum, $monthName) {
                $hq->whereMonth('tanggal', $monthNum)
                    ->orWhere('bulan', (string) $monthNum)
                    ->orWhere('bulan', $monthName);
            });
        }

        $honorItems = $honorQuery->with([
            'pengajuanHonor',
            'employee',
            'anggaranProgramKerja.sumberDana',
            'anggaranProgramKerja.itemAnggaran.kategoriItemAnggaran',
        ])->get();

        $cashInItems = collect();
        if (!empty($frekuensiIds)) {
            $cashInItems = \App\Models\CashIn::query()
                ->whereIn('id_tanggal_frekuensi_pelaksanaan_project', $frekuensiIds)
                ->with(['tanggalFrekuensiPelaksanaanProject', 'buktiPenerimaan'])
                ->orderBy('tanggal_pengembalian', 'desc')
                ->get();
        }

        $htmlSections = '';
        $grandTotalPencairan = 0;
        $grandTotalHonor = 0;
        $grandTotalCashIn = 0;
        $hasPencairanRows = false;

        if ($pencairanItems->isNotEmpty()) {
            $rowsPencairan = '';
            foreach ($pencairanItems as $item) {
                $jenis = $item->pengajuanPencairanAnggaran?->jenis_pencairan_anggaran ?? '-';
                $jumlahPengajuan = (float) $item->jumlah_pengajuan;
                $effectiveJumlah = $jumlahPengajuan;
                $badgeTitle = '';
                $cashBadgeNote = '';
                if ($jenis === 'Cash') {
                    $totalDiambil = (float) ($item->pengajuanPencairanAnggaran?->pengajuanAnggaranDiambil?->sum('jumlah_anggaran_yang_diambil') ?? 0);
                    $totalPencairan = (float) ($item->pengajuanPencairanAnggaran?->total_pencairan ?? 0);

                    if ($totalDiambil <= 0) {
                        // Untuk Cash yang belum diambil sama sekali, abaikan dari budget persiapan
                        continue;
                    }

                    if ($totalPencairan > 0) {
                        $ratio = $totalDiambil / $totalPencairan;
                        $effectiveJumlah = $jumlahPengajuan * $ratio;
                    } else {
                        $effectiveJumlah = 0;
                    }

                    if ($effectiveJumlah <= 0) {
                        continue;
                    }

                    // Tampilkan catatan rincian hanya jika diambil bertahap/parsial (< 100%)
                    if ($totalDiambil < $totalPencairan) {
                        $diambilFormatted = 'Rp ' . number_format($totalDiambil, 0, ',', '.');
                        $totalPencairanFormatted = 'Rp ' . number_format($totalPencairan, 0, ',', '.');
                        $cashBadgeNote = "<div style='font-size: 0.75rem; color: #d97706; margin-top: 2px;'>Diambil Sebagian: {$diambilFormatted} / {$totalPencairanFormatted}</div>";
                        $badgeTitle = "title='Dana cash baru diambil sebagian di kasir ({$diambilFormatted} / {$totalPencairanFormatted})'";
                    } else {
                        $badgeTitle = "title='Dana cash telah diambil penuh di kasir (100%)'";
                    }
                }

                $grandTotalPencairan += $effectiveJumlah;

                $kategori = $item->anggaranProgramKerja?->itemAnggaran?->kategoriItemAnggaran?->nama_kategori_item_anggaran ?? '-';
                $namaItem = $item->anggaranProgramKerja?->itemAnggaran?->nama_item_anggaran ?? '-';
                $keterangan = $item->keterangan ?: ($item->pengajuanPencairanAnggaran?->keterangan_kebutuhan_anggaran ?? '-');
                $sumber = $item->anggaranProgramKerja?->sumberDana?->sumber_dana ?? '-';
                $totalFormatted = 'Rp ' . number_format($effectiveJumlah, 0, ',', '.');

                $badgeStyle = $jenis === 'Cash'
                    ? 'background-color: #d1fae5; color: #065f46;'
                    : 'background-color: #e0e7ff; color: #3730a3;';

                $rowsPencairan .= "
                    <tr style='border-bottom: 1px solid #e5e7eb;'>
                        <td style='padding: 12px; font-size: 0.875rem; color: #374151;'>{$kategori}</td>
                        <td style='padding: 12px; font-size: 0.875rem; color: #1f2937; font-weight: 500;'>{$namaItem}</td>
                        <td style='padding: 12px; font-size: 0.875rem; color: #4b5563;'>{$keterangan}</td>
                        <td style='padding: 12px; font-size: 0.875rem; color: #4b5563; text-align: center;'>
                            <span style='{$badgeStyle} padding: 2px 8px; border-radius: 9999px; font-size: 0.75rem; font-weight: 500;' {$badgeTitle}>{$jenis}</span>
                            {$cashBadgeNote}
                        </td>
                        <td style='padding: 12px; font-size: 0.875rem; color: #4b5563; text-align: center;'>
                            <span style='background-color: #f3f4f6; color: #374151; padding: 2px 8px; border-radius: 9999px; font-size: 0.75rem; font-weight: 500;'>{$sumber}</span>
                        </td>
                        <td style='padding: 12px; font-size: 0.875rem; color: #111827; text-align: right; font-weight: 600;'>{$totalFormatted}</td>
                    </tr>
                ";
            }

            if ($rowsPencairan !== '') {
                $hasPencairanRows = true;
                $subtotalPencairanFormatted = 'Rp ' . number_format($grandTotalPencairan, 0, ',', '.');

                $htmlSections .= "
                    <div style='margin-bottom: 24px;'>
                        <h4 style='font-size: 0.875rem; font-weight: 700; color: #374151; margin-bottom: 8px; text-transform: uppercase; letter-spacing: 0.05em;'>Rincian Pencairan Anggaran</h4>
                        <div style='overflow-x: auto; border: 1px solid #e5e7eb; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.05);'>
                            <table style='width: 100%; border-collapse: collapse; text-align: left;'>
                                <thead>
                                    <tr style='background-color: #f9fafb; border-bottom: 2px solid #e5e7eb;'>
                                        <th style='padding: 12px; font-size: 0.75rem; font-weight: bold; color: #4b5563; text-transform: uppercase;'>Kategori</th>
                                        <th style='padding: 12px; font-size: 0.75rem; font-weight: bold; color: #4b5563; text-transform: uppercase;'>Item Anggaran</th>
                                        <th style='padding: 12px; font-size: 0.75rem; font-weight: bold; color: #4b5563; text-transform: uppercase;'>Keterangan / Kebutuhan</th>
                                        <th style='padding: 12px; font-size: 0.75rem; font-weight: bold; color: #4b5563; text-transform: uppercase; text-align: center;'>Jenis Pencairan</th>
                                        <th style='padding: 12px; font-size: 0.75rem; font-weight: bold; color: #4b5563; text-transform: uppercase; text-align: center;'>Sumber</th>
                                        <th style='padding: 12px; font-size: 0.75rem; font-weight: bold; color: #4b5563; text-transform: uppercase; text-align: right;'>Jumlah</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {$rowsPencairan}
                                    <tr style='background-color: #f9fafb; border-top: 2px solid #e5e7eb;'>
                                        <td colspan='5' style='padding: 12px; font-size: 0.875rem; font-weight: bold; color: #374151; text-align: right;'>Subtotal Pencairan:</td>
                                        <td style='padding: 12px; font-size: 1rem; font-weight: 700; color: #111827; text-align: right;'>{$subtotalPencairanFormatted}</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                ";
            }
        }

        if ($honorItems->isNotEmpty()) {
            $rowsHonor = '';
            foreach ($honorItems as $honor) {
                $totalHonor = (float) ($honor->pengajuanHonor?->total_amount ?? $honor->jumlah_honor ?? 0);
                $grandTotalHonor += $totalHonor;

                $penerima = $honor->nama_employee ?: ($honor->employee?->full_name ?? '-');
                $kegiatan = $honor->kegiatan ?? '-';
                $tanggal = $honor->tanggal ? $honor->tanggal->format('d M Y') : ($honor->bulan ? 'Bulan ' . $honor->bulan : '-');
                $sumber = $honor->anggaranProgramKerja?->sumberDana?->sumber_dana ?? '-';
                $keterangan = $honor->keterangan ?? '-';
                $totalFormatted = 'Rp ' . number_format($totalHonor, 0, ',', '.');

                $rowsHonor .= "
                    <tr style='border-bottom: 1px solid #e5e7eb;'>
                        <td style='padding: 12px; font-size: 0.875rem; color: #1f2937; font-weight: 500;'>{$penerima}</td>
                        <td style='padding: 12px; font-size: 0.875rem; color: #374151;'>{$kegiatan}</td>
                        <td style='padding: 12px; font-size: 0.875rem; color: #4b5563; text-align: center;'>{$tanggal}</td>
                        <td style='padding: 12px; font-size: 0.875rem; color: #4b5563;'>{$keterangan}</td>
                        <td style='padding: 12px; font-size: 0.875rem; color: #4b5563; text-align: center;'>
                            <span style='background-color: #f3f4f6; color: #374151; padding: 2px 8px; border-radius: 9999px; font-size: 0.75rem; font-weight: 500;'>{$sumber}</span>
                        </td>
                        <td style='padding: 12px; font-size: 0.875rem; color: #111827; text-align: right; font-weight: 600;'>{$totalFormatted}</td>
                    </tr>
                ";
            }

            $subtotalHonorFormatted = 'Rp ' . number_format($grandTotalHonor, 0, ',', '.');

            $htmlSections .= "
                <div style='margin-bottom: 24px;'>
                    <h4 style='font-size: 0.875rem; font-weight: 700; color: #374151; margin-bottom: 8px; text-transform: uppercase; letter-spacing: 0.05em;'>Pengajuan Honor (selain ditolak Finance)</h4>
                    <div style='overflow-x: auto; border: 1px solid #e5e7eb; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.05);'>
                        <table style='width: 100%; border-collapse: collapse; text-align: left;'>
                            <thead>
                                <tr style='background-color: #f9fafb; border-bottom: 2px solid #e5e7eb;'>
                                    <th style='padding: 12px; font-size: 0.75rem; font-weight: bold; color: #4b5563; text-transform: uppercase;'>Penerima Honor</th>
                                    <th style='padding: 12px; font-size: 0.75rem; font-weight: bold; color: #4b5563; text-transform: uppercase;'>Kegiatan</th>
                                    <th style='padding: 12px; font-size: 0.75rem; font-weight: bold; color: #4b5563; text-transform: uppercase; text-align: center;'>Tanggal / Bulan</th>
                                    <th style='padding: 12px; font-size: 0.75rem; font-weight: bold; color: #4b5563; text-transform: uppercase;'>Keterangan</th>
                                    <th style='padding: 12px; font-size: 0.75rem; font-weight: bold; color: #4b5563; text-transform: uppercase; text-align: center;'>Sumber</th>
                                    <th style='padding: 12px; font-size: 0.75rem; font-weight: bold; color: #4b5563; text-transform: uppercase; text-align: right;'>Total Honor</th>
                                </tr>
                            </thead>
                            <tbody>
                                {$rowsHonor}
                                <tr style='background-color: #f9fafb; border-top: 2px solid #e5e7eb;'>
                                    <td colspan='5' style='padding: 12px; font-size: 0.875rem; font-weight: bold; color: #374151; text-align: right;'>Subtotal Honor:</td>
                                    <td style='padding: 12px; font-size: 1rem; font-weight: 700; color: #111827; text-align: right;'>{$subtotalHonorFormatted}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            ";
        }

        if ($cashInItems->isNotEmpty()) {
            $rowsCashIn = '';
            foreach ($cashInItems as $cashIn) {
                $jumlah = (float) $cashIn->jumlah_yang_dikembalikan;
                $grandTotalCashIn += $jumlah;

                $tgl = $cashIn->tanggal_pengembalian
                    ? \Carbon\Carbon::parse($cashIn->tanggal_pengembalian)->translatedFormat('d M Y')
                    : '-';
                $jenisLabel = $cashIn->jenis_pengembalian?->getLabel() ?? '-';
                $jenisBadge = $cashIn->jenis_pengembalian === \App\Enums\JenisPengembalian::CASH
                    ? "<span style='background-color: #d1fae5; color: #065f46; padding: 2px 8px; border-radius: 9999px; font-size: 0.75rem; font-weight: 500;'>{$jenisLabel}</span>"
                    : "<span style='background-color: #e0e7ff; color: #3730a3; padding: 2px 8px; border-radius: 9999px; font-size: 0.75rem; font-weight: 500;'>{$jenisLabel}</span>";

                $sumber = strtoupper($cashIn->sumber_pengembalian ?? '-');
                $jumlahFormatted = 'Rp ' . number_format($jumlah, 0, ',', '.');

                $buktiText = '-';
                if ($cashIn->id_bukti_penerimaan) {
                    $buktiText = "Bukti #" . $cashIn->id_bukti_penerimaan;
                }

                $rowsCashIn .= "
                    <tr style='border-bottom: 1px solid #e5e7eb;'>
                        <td style='padding: 12px; font-size: 0.875rem; color: #4b5563; text-align: center;'>{$tgl}</td>
                        <td style='padding: 12px; font-size: 0.875rem; color: #4b5563; text-align: center;'>{$jenisBadge}</td>
                        <td style='padding: 12px; font-size: 0.875rem; color: #4b5563; text-align: center;'>
                            <span style='background-color: #f3f4f6; color: #374151; padding: 2px 8px; border-radius: 9999px; font-size: 0.75rem; font-weight: 500;'>{$sumber}</span>
                        </td>
                        <td style='padding: 12px; font-size: 0.875rem; color: #4b5563;'>{$buktiText}</td>
                        <td style='padding: 12px; font-size: 0.875rem; color: #111827; text-align: right; font-weight: 600;'>{$jumlahFormatted}</td>
                    </tr>
                ";
            }

            $subtotalCashInFormatted = 'Rp ' . number_format($grandTotalCashIn, 0, ',', '.');

            $htmlSections .= "
                <div style='margin-bottom: 24px;'>
                    <h4 style='font-size: 0.875rem; font-weight: 700; color: #047857; margin-bottom: 8px; text-transform: uppercase; letter-spacing: 0.05em;'>Rincian Pengembalian Dana (CashIn)</h4>
                    <div style='overflow-x: auto; border: 1px solid #a7f3d0; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.05);'>
                        <table style='width: 100%; border-collapse: collapse; text-align: left;'>
                            <thead>
                                <tr style='background-color: #ecfdf5; border-bottom: 2px solid #a7f3d0;'>
                                    <th style='padding: 12px; font-size: 0.75rem; font-weight: bold; color: #047857; text-transform: uppercase; text-align: center;'>Tanggal Pengembalian</th>
                                    <th style='padding: 12px; font-size: 0.75rem; font-weight: bold; color: #047857; text-transform: uppercase; text-align: center;'>Jenis</th>
                                    <th style='padding: 12px; font-size: 0.75rem; font-weight: bold; color: #047857; text-transform: uppercase; text-align: center;'>Sumber</th>
                                    <th style='padding: 12px; font-size: 0.75rem; font-weight: bold; color: #047857; text-transform: uppercase;'>Bukti / Info</th>
                                    <th style='padding: 12px; font-size: 0.75rem; font-weight: bold; color: #047857; text-transform: uppercase; text-align: right;'>Jumlah Dikembalikan</th>
                                </tr>
                            </thead>
                            <tbody>
                                {$rowsCashIn}
                                <tr style='background-color: #ecfdf5; border-top: 2px solid #a7f3d0;'>
                                    <td colspan='4' style='padding: 12px; font-size: 0.875rem; font-weight: bold; color: #047857; text-align: right;'>Subtotal Pengembalian (CashIn):</td>
                                    <td style='padding: 12px; font-size: 1rem; font-weight: 700; color: #065f46; text-align: right;'>{$subtotalCashInFormatted}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            ";
        }

        if (!$hasPencairanRows && $honorItems->isEmpty() && $cashInItems->isEmpty()) {
            return [
                \Filament\Forms\Components\Placeholder::make('no_preparation_budget')
                    ->hiddenLabel()
                    ->content('Event ini tidak memiliki pencairan atau pengajuan honor selain ditolak Finance.'),
            ];
        }

        $totalPersiapanKotor = $grandTotalPencairan + $grandTotalHonor;
        $totalPersiapanBersih = max(0.0, $totalPersiapanKotor - $grandTotalCashIn);

        $totalPersiapanKotorFormatted = 'Rp ' . number_format($totalPersiapanKotor, 0, ',', '.');
        $totalPersiapanBersihFormatted = 'Rp ' . number_format($totalPersiapanBersih, 0, ',', '.');
        $grandTotalCashInFormatted = 'Rp ' . number_format($grandTotalCashIn, 0, ',', '.');

        $cashInNoteHtml = $grandTotalCashIn > 0
            ? "<div style='font-size: 0.875rem; color: #047857; margin-bottom: 4px;'>Pengembalian (CashIn): <strong>- {$grandTotalCashInFormatted}</strong></div>"
            : "";

        $htmlGrandTotal = "
            <div style='display: flex; justify-content: flex-end; align-items: center; background-color: #f9fafb; border: 1px solid #e5e7eb; padding: 16px; border-radius: 8px;'>
                <div style='font-size: 0.875rem; color: #4b5563; margin-right: 24px; text-align: right;'>
                    <div style='margin-bottom: 4px;'>Total Dana Dicairkan: <strong>{$totalPersiapanKotorFormatted}</strong></div>
                    {$cashInNoteHtml}
                </div>
                <div style='text-align: right;'>
                    <div style='font-size: 0.75rem; text-transform: uppercase; color: #6b7280; font-weight: 700;'>Total Preparation (Bersih):</div>
                    <div style='font-size: 1.25rem; font-weight: 800; color: #111827;'>{$totalPersiapanBersihFormatted}</div>
                </div>
            </div>
        ";

        return [
            \Filament\Forms\Components\Placeholder::make('preparation_budget_table')
                ->hiddenLabel()
                ->content(new HtmlString($htmlSections . $htmlGrandTotal)),
        ];
    }

    /**
     * Get the Filament action configuration to view detailed execution budget in a modal.
     */
    public static function getExecutionBudgetDetailsAction(): Action
    {
        return Action::make('view_execution_budget_details')
            ->modalHeading('Detail Anggaran Pelaksanaan Event')
            ->modalWidth('7xl')
            ->modalSubmitAction(false)
            ->modalCancelActionLabel('Tutup')
            ->schema(fn(?Model $record = null) => self::getExecutionBudgetDetailsSchema($record));
    }

    /**
     * Get the schema components array for execution budget details.
     */
    public static function getExecutionBudgetDetailsSchema(?Model $record = null): array
    {
        if (!$record) {
            return [];
        }
        $event = $record instanceof \App\Models\TanggalPelaksanaanKegiatan
            ? $record
            : $record->tanggalPelaksanaanKegiatan;

        $frekuensiIds = $event->tanggalFrekuensiPelaksanaanProject()->pluck('id')->toArray();

        $penggunaanItems = collect();
        if (!empty($frekuensiIds)) {
            $penggunaanItems = PenggunaanAnggaran::query()
                ->whereIn('id_tanggal_frekuensi_pelaksanaan_project', $frekuensiIds)
                ->with([
                    'tanggalFrekuensiPelaksanaanProject',
                    'itemAnggaran.kategoriItemAnggaran',
                    'satuanKuantitas',
                    'satuanFrekuensi',
                    'satuanVolume',
                    'notaPenggunaanAnggaran',
                ])
                ->get();
        }

        if ($penggunaanItems->isEmpty()) {
            return [
                \Filament\Forms\Components\Placeholder::make('no_execution_budget')
                    ->hiddenLabel()
                    ->content('Event ini tidak memiliki detail anggaran pelaksanaan (penggunaan anggaran).'),
            ];
        }

        $rows = '';
        $grandTotal = 0;

        foreach ($penggunaanItems as $item) {
            $total = (float) $item->jumlah;
            $grandTotal += $total;

            $kategori = $item->itemAnggaran?->kategoriItemAnggaran?->nama_kategori_item_anggaran ?? '-';
            $namaItem = $item->itemAnggaran?->nama_item_anggaran ?? '-';

            $tglFrekuensi = $item->tanggalFrekuensiPelaksanaanProject?->tanggal_frekuensi
                ? \Carbon\Carbon::parse($item->tanggalFrekuensiPelaksanaanProject->tanggal_frekuensi)->translatedFormat('d M Y')
                : '-';

            $q1 = "{$item->kuantitas} " . ($item->satuanKuantitas?->satuan_kuantitas ?? '');
            $q2 = "{$item->frekuensi} " . ($item->satuanFrekuensi?->satuan_frekuensi ?? '');
            $q3 = "{$item->volume} " . ($item->satuanVolume?->satuan_volume ?? '');
            $harga = 'Rp ' . number_format($item->harga_satuan ?? 0, 0, ',', '.');
            $pembayaran = $item->jenis_pembayaran ?? '-';
            $totalFormatted = 'Rp ' . number_format($total, 0, ',', '.');

            $rows .= "
                <tr style='border-bottom: 1px solid #e5e7eb;'>
                    <td style='padding: 12px; font-size: 0.875rem; color: #374151;'>{$kategori}</td>
                    <td style='padding: 12px; font-size: 0.875rem; color: #1f2937; font-weight: 500;'>{$namaItem}</td>
                    <td style='padding: 12px; font-size: 0.875rem; color: #4b5563; text-align: center;'>{$tglFrekuensi}</td>
                    <td style='padding: 12px; font-size: 0.875rem; color: #4b5563; text-align: center;'>{$q1}</td>
                    <td style='padding: 12px; font-size: 0.875rem; color: #4b5563; text-align: center;'>{$q2}</td>
                    <td style='padding: 12px; font-size: 0.875rem; color: #4b5563; text-align: center;'>{$q3}</td>
                    <td style='padding: 12px; font-size: 0.875rem; color: #4b5563; text-align: right;'>{$harga}</td>
                    <td style='padding: 12px; font-size: 0.875rem; color: #4b5563; text-align: center;'>
                        <span style='background-color: #e0f2fe; color: #0369a1; padding: 2px 8px; border-radius: 9999px; font-size: 0.75rem; font-weight: 500;'>{$pembayaran}</span>
                    </td>
                    <td style='padding: 12px; font-size: 0.875rem; color: #111827; text-align: right; font-weight: 600;'>{$totalFormatted}</td>
                </tr>
            ";
        }

        $grandTotalFormatted = 'Rp ' . number_format($grandTotal, 0, ',', '.');

        $tableHtml = "
            <div style='overflow-x: auto; border: 1px solid #e5e7eb; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.05);'>
                <table style='width: 100%; border-collapse: collapse; text-align: left;'>
                    <thead>
                        <tr style='background-color: #f9fafb; border-bottom: 2px solid #e5e7eb;'>
                            <th style='padding: 12px; font-size: 0.75rem; font-weight: bold; color: #4b5563; text-transform: uppercase;'>Kategori</th>
                            <th style='padding: 12px; font-size: 0.75rem; font-weight: bold; color: #4b5563; text-transform: uppercase;'>Item Anggaran</th>
                            <th style='padding: 12px; font-size: 0.75rem; font-weight: bold; color: #4b5563; text-transform: uppercase; text-align: center;'>Tanggal Frekuensi</th>
                            <th style='padding: 12px; font-size: 0.75rem; font-weight: bold; color: #4b5563; text-transform: uppercase; text-align: center;'>Q1</th>
                            <th style='padding: 12px; font-size: 0.75rem; font-weight: bold; color: #4b5563; text-transform: uppercase; text-align: center;'>Q2</th>
                            <th style='padding: 12px; font-size: 0.75rem; font-weight: bold; color: #4b5563; text-transform: uppercase; text-align: center;'>Q3</th>
                            <th style='padding: 12px; font-size: 0.75rem; font-weight: bold; color: #4b5563; text-transform: uppercase; text-align: right;'>Harga</th>
                            <th style='padding: 12px; font-size: 0.75rem; font-weight: bold; color: #4b5563; text-transform: uppercase; text-align: center;'>Pembayaran</th>
                            <th style='padding: 12px; font-size: 0.75rem; font-weight: bold; color: #4b5563; text-transform: uppercase; text-align: right;'>Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        {$rows}
                        <tr style='background-color: #f9fafb; border-top: 2px solid #e5e7eb;'>
                            <td colspan='8' style='padding: 16px 12px; font-size: 1rem; font-weight: bold; color: #374151; text-align: right;'>Total Execution Budget:</td>
                            <td style='padding: 16px 12px; font-size: 1.125rem; font-weight: 800; color: #111827; text-align: right;'>{$grandTotalFormatted}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        ";

        return [
            \Filament\Forms\Components\Placeholder::make('execution_budget_table')
                ->hiddenLabel()
                ->content(new HtmlString($tableHtml)),
        ];
    }

    /**
     * Get the Filament action configuration to view detailed reporting budget in a modal.
     */
    public static function getReportingBudgetDetailsAction(): Action
    {
        return Action::make('view_reporting_budget_details')
            ->modalHeading(function (?Model $record = null) {
                if ($record instanceof \App\Models\ApprovalLpj) {
                    $namaKegiatan = $record->tanggalFrekuensi?->tanggalPelaksanaanKegiatan?->nama_kegiatan ?? 'Event';
                    return "Detail Realisasi Anggaran LPJ - {$namaKegiatan}";
                }
                if ($record instanceof \App\Models\TanggalFrekuensiPelaksanaanProject) {
                    $namaKegiatan = $record->tanggalPelaksanaanKegiatan?->nama_kegiatan ?? 'Event';
                    return "Detail Realisasi Anggaran LPJ - {$namaKegiatan}";
                }
                if ($record instanceof \App\Models\TanggalPelaksanaanKegiatan) {
                    return "Detail Anggaran Pelaporan Event - {$record->nama_kegiatan}";
                }
                return 'Detail Anggaran Pelaporan Event';
            })
            ->modalWidth('7xl')
            ->modalSubmitAction(false)
            ->modalCancelActionLabel('Tutup')
            ->schema(fn(?Model $record = null) => self::getReportingBudgetDetailsSchema($record));
    }

    /**
     * Get the schema components array for reporting budget details.
     */
    public static function getReportingBudgetDetailsSchema(?Model $record = null): array
    {
        if (!$record) {
            return [];
        }

        $frekuensi = null;
        $event = null;

        if ($record instanceof \App\Models\ApprovalLpj) {
            $frekuensi = $record->tanggalFrekuensi;
            $event = $frekuensi?->tanggalPelaksanaanKegiatan;
        } elseif ($record instanceof \App\Models\TanggalFrekuensiPelaksanaanProject) {
            $frekuensi = $record;
            $event = $frekuensi->tanggalPelaksanaanKegiatan;
        } elseif ($record instanceof \App\Models\TanggalPelaksanaanKegiatan) {
            $event = $record;
        } elseif (isset($record->tanggalPelaksanaanKegiatan)) {
            $event = $record->tanggalPelaksanaanKegiatan;
        }

        if (!$event) {
            return [
                \Filament\Forms\Components\Placeholder::make('no_event')
                    ->hiddenLabel()
                    ->content('Data kegiatan / event tidak ditemukan.'),
            ];
        }

        if ($frekuensi) {
            $frekuensiIds = [$frekuensi->id];
        } else {
            $frekuensiIds = $event->tanggalFrekuensiPelaksanaanProject()->pluck('id')->toArray();
        }

        $realisasiItems = collect();
        if (!empty($frekuensiIds)) {
            $realisasiItems = RealisasiAnggaran::query()
                ->whereIn('id_tgl_frekuensi', $frekuensiIds)
                ->with([
                    'tanggalFrekuensi',
                    'itemAnggaran.kategoriItemAnggaran',
                    'satuanKuantitas',
                    'satuanFrekuensi',
                    'satuanVolume',
                    'notaRealisasiAnggaran',
                ])
                ->get();
        }

        $honorQuery = HonorNonEkskur::query()
            ->where('id_tanggal_pelaksanaan_kegiatan', $event->id)
            ->whereHas('pengajuanHonor', function ($q) {
                $q->where('status_approval', StatusApprovalProposal::DIAPPROVE_FINANCE);
            })
            ->with([
                'pengajuanHonor',
                'employee',
                'anggaranProgramKerja.sumberDana',
                'anggaranProgramKerja.itemAnggaran.kategoriItemAnggaran',
            ]);

        if ($frekuensi && $event->frekuensi?->isMultiTanggal()) {
            $bulanFrekuensi = $frekuensi->tanggal_mulai ? (int) \Carbon\Carbon::parse($frekuensi->tanggal_mulai)->format('n') : null;
            if ($bulanFrekuensi) {
                $honorQuery->where(function ($hq) use ($bulanFrekuensi) {
                    $hq->where('bulan', $bulanFrekuensi)
                       ->orWhereMonth('tanggal', $bulanFrekuensi);
                });
            }
        }

        $honorItems = $honorQuery->get();

        $cashInItems = collect();
        $defisitItems = collect();
        if (!empty($frekuensiIds)) {
            $cashInItems = \App\Models\CashIn::query()
                ->whereIn('id_tanggal_frekuensi_pelaksanaan_project', $frekuensiIds)
                ->with(['tanggalFrekuensiPelaksanaanProject', 'buktiPenerimaan'])
                ->orderBy('tanggal_pengembalian', 'desc')
                ->get();

            $defisitItems = \App\Models\Defisit::query()
                ->whereIn('id_tanggal_frekuensi_pelaksanaan_project', $frekuensiIds)
                ->with(['tanggalFrekuensiPelaksanaanProject', 'buktiPengeluaran', 'transferDefisit'])
                ->orderBy('tanggal_pembayaran', 'desc')
                ->get();
        }

        if ($realisasiItems->isEmpty() && $honorItems->isEmpty() && $cashInItems->isEmpty() && $defisitItems->isEmpty()) {
            return [
                \Filament\Forms\Components\Placeholder::make('no_reporting_budget')
                    ->hiddenLabel()
                    ->content('Event ini tidak memiliki detail anggaran pelaporan (realisasi LPJ / honor / pengembalian / defisit).'),
            ];
        }

        $htmlSections = '';
        $grandTotalRealisasi = 0;
        $grandTotalHonor = 0;
        $grandTotalCashIn = 0;
        $grandTotalDefisit = 0;

        if ($realisasiItems->isNotEmpty()) {
            $rowsRealisasi = '';
            foreach ($realisasiItems as $item) {
                $total = (float) $item->total;
                $grandTotalRealisasi += $total;

                $kategori = $item->itemAnggaran?->kategoriItemAnggaran?->nama_kategori_item_anggaran ?? '-';
                $namaItem = $item->itemAnggaran?->nama_item_anggaran ?? '-';
                $keterangan = $item->keterangan ?: '-';

                $notaHtml = '-';
                if ($item->notaRealisasiAnggaran) {
                    $namaNota = e($item->notaRealisasiAnggaran->nama_nota);
                    if ($item->notaRealisasiAnggaran->attachment) {
                        $attachmentUrl = \Illuminate\Support\Facades\Storage::disk('public')->url($item->notaRealisasiAnggaran->attachment);
                        $notaHtml = "
                            <a href='{$attachmentUrl}' target='_blank' style='
                                display: inline-flex;
                                align-items: center;
                                gap: 4px;
                                background-color: #e0f2fe;
                                color: #0369a1;
                                border: 1px solid #bae6fd;
                                padding: 2px 8px;
                                border-radius: 6px;
                                font-size: 0.75rem;
                                font-weight: 600;
                                text-decoration: none;
                            ' title='Klik untuk membuka lampiran nota'>
                                <svg style='width: 12px; height: 12px;' fill='none' stroke='currentColor' stroke-width='2' viewBox='0 0 24 24'>
                                    <path stroke-linecap='round' stroke-linejoin='round' d='M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13'></path>
                                </svg>
                                {$namaNota}
                            </a>
                        ";
                    } else {
                        $notaHtml = "<span style='background-color: #f3f4f6; color: #374151; padding: 2px 8px; border-radius: 9999px; font-size: 0.75rem; font-weight: 500;'>{$namaNota}</span>";
                    }
                }

                $sumberHtml = $item->id_pencairan_anggaran
                    ? "<span style='background-color: #e0f2fe; color: #0369a1; padding: 2px 8px; border-radius: 9999px; font-size: 0.75rem; font-weight: 500;' title='Di-sync otomatis dari Pengajuan Pencairan Transfer yang telah disetujui Finance'>Auto Sync Transfer</span>"
                    : "<span style='background-color: #f3f4f6; color: #4b5563; padding: 2px 8px; border-radius: 9999px; font-size: 0.75rem; font-weight: 500;' title='Diinput manual oleh pengguna'>Manual</span>";

                $q1 = "{$item->q1_kuantitas} " . ($item->satuanKuantitas?->satuan_kuantitas ?? '');
                $q2 = "{$item->q2_frekuensi} " . ($item->satuanFrekuensi?->satuan_frekuensi ?? '');
                $q3 = "{$item->q3_volume} " . ($item->satuanVolume?->satuan_volume ?? '');
                $harga = 'Rp ' . number_format($item->harga_satuan ?? 0, 0, ',', '.');
                $totalFormatted = 'Rp ' . number_format($total, 0, ',', '.');

                $rowsRealisasi .= "
                    <tr style='border-bottom: 1px solid #e5e7eb;'>
                        <td style='padding: 12px; font-size: 0.875rem; color: #374151; text-align: center;'>{$notaHtml}</td>
                        <td style='padding: 12px; font-size: 0.875rem; color: #374151;'>{$kategori}</td>
                        <td style='padding: 12px; font-size: 0.875rem; color: #1f2937; font-weight: 500;'>{$namaItem}</td>
                        <td style='padding: 12px; font-size: 0.875rem; color: #4b5563; text-align: center;'>{$sumberHtml}</td>
                        <td style='padding: 12px; font-size: 0.875rem; color: #4b5563;'>{$keterangan}</td>
                        <td style='padding: 12px; font-size: 0.875rem; color: #4b5563; text-align: center;'>{$q1}</td>
                        <td style='padding: 12px; font-size: 0.875rem; color: #4b5563; text-align: center;'>{$q2}</td>
                        <td style='padding: 12px; font-size: 0.875rem; color: #4b5563; text-align: center;'>{$q3}</td>
                        <td style='padding: 12px; font-size: 0.875rem; color: #4b5563; text-align: right;'>{$harga}</td>
                        <td style='padding: 12px; font-size: 0.875rem; color: #111827; text-align: right; font-weight: 600;'>{$totalFormatted}</td>
                    </tr>
                ";
            }

            $subtotalRealisasiFormatted = 'Rp ' . number_format($grandTotalRealisasi, 0, ',', '.');

            $htmlSections .= "
                <div style='margin-bottom: 24px;'>
                    <h4 style='font-size: 0.875rem; font-weight: 700; color: #374151; margin-bottom: 8px; text-transform: uppercase; letter-spacing: 0.05em;'>Rincian Realisasi Anggaran (LPJ)</h4>
                    <div style='overflow-x: auto; border: 1px solid #e5e7eb; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.05);'>
                        <table style='width: 100%; border-collapse: collapse; text-align: left;'>
                            <thead>
                                <tr style='background-color: #f9fafb; border-bottom: 2px solid #e5e7eb;'>
                                    <th style='padding: 12px; font-size: 0.75rem; font-weight: bold; color: #4b5563; text-transform: uppercase; text-align: center;'>Nota</th>
                                    <th style='padding: 12px; font-size: 0.75rem; font-weight: bold; color: #4b5563; text-transform: uppercase;'>Kategori</th>
                                    <th style='padding: 12px; font-size: 0.75rem; font-weight: bold; color: #4b5563; text-transform: uppercase;'>Item Anggaran</th>
                                    <th style='padding: 12px; font-size: 0.75rem; font-weight: bold; color: #4b5563; text-transform: uppercase; text-align: center;'>Sumber</th>
                                    <th style='padding: 12px; font-size: 0.75rem; font-weight: bold; color: #4b5563; text-transform: uppercase;'>Keterangan</th>
                                    <th style='padding: 12px; font-size: 0.75rem; font-weight: bold; color: #4b5563; text-transform: uppercase; text-align: center;'>Q1</th>
                                    <th style='padding: 12px; font-size: 0.75rem; font-weight: bold; color: #4b5563; text-transform: uppercase; text-align: center;'>Q2</th>
                                    <th style='padding: 12px; font-size: 0.75rem; font-weight: bold; color: #4b5563; text-transform: uppercase; text-align: center;'>Q3</th>
                                    <th style='padding: 12px; font-size: 0.75rem; font-weight: bold; color: #4b5563; text-transform: uppercase; text-align: right;'>Harga</th>
                                    <th style='padding: 12px; font-size: 0.75rem; font-weight: bold; color: #4b5563; text-transform: uppercase; text-align: right;'>Total</th>
                                </tr>
                            </thead>
                            <tbody>
                                {$rowsRealisasi}
                                <tr style='background-color: #f9fafb; border-top: 2px solid #e5e7eb;'>
                                    <td colspan='9' style='padding: 12px; font-size: 0.875rem; font-weight: bold; color: #374151; text-align: right;'>Subtotal Realisasi:</td>
                                    <td style='padding: 12px; font-size: 1rem; font-weight: 700; color: #111827; text-align: right;'>{$subtotalRealisasiFormatted}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            ";
        }

        if ($honorItems->isNotEmpty()) {
            $rowsHonor = '';
            foreach ($honorItems as $honor) {
                $totalHonor = (float) ($honor->pengajuanHonor?->total_amount ?? $honor->jumlah_honor ?? 0);
                $grandTotalHonor += $totalHonor;

                $penerima = $honor->nama_employee ?: ($honor->employee?->full_name ?? '-');
                $kegiatan = $honor->kegiatan ?? '-';
                $tanggal = $honor->tanggal ? $honor->tanggal->format('d M Y') : ($honor->bulan ? 'Bulan ' . $honor->bulan : '-');
                $sumber = $honor->anggaranProgramKerja?->sumberDana?->sumber_dana ?? '-';
                $keterangan = $honor->keterangan ?? '-';
                $totalFormatted = 'Rp ' . number_format($totalHonor, 0, ',', '.');

                $rowsHonor .= "
                    <tr style='border-bottom: 1px solid #e5e7eb;'>
                        <td style='padding: 12px; font-size: 0.875rem; color: #1f2937; font-weight: 500;'>{$penerima}</td>
                        <td style='padding: 12px; font-size: 0.875rem; color: #374151;'>{$kegiatan}</td>
                        <td style='padding: 12px; font-size: 0.875rem; color: #4b5563; text-align: center;'>{$tanggal}</td>
                        <td style='padding: 12px; font-size: 0.875rem; color: #4b5563;'>{$keterangan}</td>
                        <td style='padding: 12px; font-size: 0.875rem; color: #4b5563; text-align: center;'>
                            <span style='background-color: #f3f4f6; color: #374151; padding: 2px 8px; border-radius: 9999px; font-size: 0.75rem; font-weight: 500;'>{$sumber}</span>
                        </td>
                        <td style='padding: 12px; font-size: 0.875rem; color: #111827; text-align: right; font-weight: 600;'>{$totalFormatted}</td>
                    </tr>
                ";
            }

            $subtotalHonorFormatted = 'Rp ' . number_format($grandTotalHonor, 0, ',', '.');

            $htmlSections .= "
                <div style='margin-bottom: 24px;'>
                    <h4 style='font-size: 0.875rem; font-weight: 700; color: #374151; margin-bottom: 8px; text-transform: uppercase; letter-spacing: 0.05em;'>Rincian Honor (Disetujui Finance)</h4>
                    <div style='overflow-x: auto; border: 1px solid #e5e7eb; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.05);'>
                        <table style='width: 100%; border-collapse: collapse; text-align: left;'>
                            <thead>
                                <tr style='background-color: #f9fafb; border-bottom: 2px solid #e5e7eb;'>
                                    <th style='padding: 12px; font-size: 0.75rem; font-weight: bold; color: #4b5563; text-transform: uppercase;'>Penerima Honor</th>
                                    <th style='padding: 12px; font-size: 0.75rem; font-weight: bold; color: #4b5563; text-transform: uppercase;'>Kegiatan</th>
                                    <th style='padding: 12px; font-size: 0.75rem; font-weight: bold; color: #4b5563; text-transform: uppercase; text-align: center;'>Tanggal / Bulan</th>
                                    <th style='padding: 12px; font-size: 0.75rem; font-weight: bold; color: #4b5563; text-transform: uppercase;'>Keterangan</th>
                                    <th style='padding: 12px; font-size: 0.75rem; font-weight: bold; color: #4b5563; text-transform: uppercase; text-align: center;'>Sumber</th>
                                    <th style='padding: 12px; font-size: 0.75rem; font-weight: bold; color: #4b5563; text-transform: uppercase; text-align: right;'>Total Honor</th>
                                </tr>
                            </thead>
                            <tbody>
                                {$rowsHonor}
                                <tr style='background-color: #f9fafb; border-top: 2px solid #e5e7eb;'>
                                    <td colspan='5' style='padding: 12px; font-size: 0.875rem; font-weight: bold; color: #374151; text-align: right;'>Subtotal Honor:</td>
                                    <td style='padding: 12px; font-size: 1rem; font-weight: 700; color: #111827; text-align: right;'>{$subtotalHonorFormatted}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            ";
        }

        if ($cashInItems->isNotEmpty()) {
            $rowsCashIn = '';
            foreach ($cashInItems as $cashIn) {
                $jumlah = (float) $cashIn->jumlah_yang_dikembalikan;
                $grandTotalCashIn += $jumlah;

                $tgl = $cashIn->tanggal_pengembalian
                    ? \Carbon\Carbon::parse($cashIn->tanggal_pengembalian)->translatedFormat('d M Y')
                    : '-';
                $jenisLabel = $cashIn->jenis_pengembalian?->getLabel() ?? '-';
                $jenisBadge = $cashIn->jenis_pengembalian === \App\Enums\JenisPengembalian::CASH
                    ? "<span style='background-color: #d1fae5; color: #065f46; padding: 2px 8px; border-radius: 9999px; font-size: 0.75rem; font-weight: 500;'>{$jenisLabel}</span>"
                    : "<span style='background-color: #e0e7ff; color: #3730a3; padding: 2px 8px; border-radius: 9999px; font-size: 0.75rem; font-weight: 500;'>{$jenisLabel}</span>";

                $sumber = strtoupper($cashIn->sumber_pengembalian ?? '-');
                $jumlahFormatted = 'Rp ' . number_format($jumlah, 0, ',', '.');

                $buktiText = '-';
                if ($cashIn->id_bukti_penerimaan) {
                    $buktiText = "Bukti #" . $cashIn->id_bukti_penerimaan;
                }

                $rowsCashIn .= "
                    <tr style='border-bottom: 1px solid #e5e7eb;'>
                        <td style='padding: 12px; font-size: 0.875rem; color: #4b5563; text-align: center;'>{$tgl}</td>
                        <td style='padding: 12px; font-size: 0.875rem; color: #4b5563; text-align: center;'>{$jenisBadge}</td>
                        <td style='padding: 12px; font-size: 0.875rem; color: #4b5563; text-align: center;'>
                            <span style='background-color: #f3f4f6; color: #374151; padding: 2px 8px; border-radius: 9999px; font-size: 0.75rem; font-weight: 500;'>{$sumber}</span>
                        </td>
                        <td style='padding: 12px; font-size: 0.875rem; color: #4b5563;'>{$buktiText}</td>
                        <td style='padding: 12px; font-size: 0.875rem; color: #111827; text-align: right; font-weight: 600;'>{$jumlahFormatted}</td>
                    </tr>
                ";
            }

            $subtotalCashInFormatted = 'Rp ' . number_format($grandTotalCashIn, 0, ',', '.');

            $htmlSections .= "
                <div style='margin-bottom: 24px;'>
                    <h4 style='font-size: 0.875rem; font-weight: 700; color: #047857; margin-bottom: 8px; text-transform: uppercase; letter-spacing: 0.05em;'>Rincian Pengembalian Dana (CashIn)</h4>
                    <div style='overflow-x: auto; border: 1px solid #a7f3d0; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.05);'>
                        <table style='width: 100%; border-collapse: collapse; text-align: left;'>
                            <thead>
                                <tr style='background-color: #ecfdf5; border-bottom: 2px solid #a7f3d0;'>
                                    <th style='padding: 12px; font-size: 0.75rem; font-weight: bold; color: #047857; text-transform: uppercase; text-align: center;'>Tanggal Pengembalian</th>
                                    <th style='padding: 12px; font-size: 0.75rem; font-weight: bold; color: #047857; text-transform: uppercase; text-align: center;'>Jenis</th>
                                    <th style='padding: 12px; font-size: 0.75rem; font-weight: bold; color: #047857; text-transform: uppercase; text-align: center;'>Sumber</th>
                                    <th style='padding: 12px; font-size: 0.75rem; font-weight: bold; color: #047857; text-transform: uppercase;'>Bukti / Info</th>
                                    <th style='padding: 12px; font-size: 0.75rem; font-weight: bold; color: #047857; text-transform: uppercase; text-align: right;'>Jumlah Dikembalikan</th>
                                </tr>
                            </thead>
                            <tbody>
                                {$rowsCashIn}
                                <tr style='background-color: #ecfdf5; border-top: 2px solid #a7f3d0;'>
                                    <td colspan='4' style='padding: 12px; font-size: 0.875rem; font-weight: bold; color: #047857; text-align: right;'>Subtotal Pengembalian (CashIn):</td>
                                    <td style='padding: 12px; font-size: 1rem; font-weight: 700; color: #065f46; text-align: right;'>{$subtotalCashInFormatted}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            ";
        }

        if ($defisitItems->isNotEmpty()) {
            $rowsDefisit = '';
            foreach ($defisitItems as $defisit) {
                $jumlah = (float) $defisit->jumlah_defisit;
                $grandTotalDefisit += $jumlah;

                $tgl = $defisit->tanggal_pembayaran
                    ? \Carbon\Carbon::parse($defisit->tanggal_pembayaran)->translatedFormat('d M Y')
                    : ($defisit->created_at ? $defisit->created_at->translatedFormat('d M Y') : '-');
                $jenisLabel = $defisit->jenis_pembayaran instanceof \App\Enums\JenisPengembalian
                    ? $defisit->jenis_pembayaran->getLabel()
                    : (is_numeric($defisit->jenis_pembayaran) ? ($defisit->jenis_pembayaran == 1 ? 'Cash' : 'Transfer') : '-');
                $isCash = ($defisit->jenis_pembayaran === \App\Enums\JenisPengembalian::CASH || $defisit->jenis_pembayaran == 1);
                $jenisBadge = $isCash
                    ? "<span style='background-color: #fee2e2; color: #991b1b; padding: 2px 8px; border-radius: 9999px; font-size: 0.75rem; font-weight: 500;'>{$jenisLabel}</span>"
                    : "<span style='background-color: #e0e7ff; color: #3730a3; padding: 2px 8px; border-radius: 9999px; font-size: 0.75rem; font-weight: 500;'>{$jenisLabel}</span>";

                $sumber = strtoupper($defisit->sumber_defisit ?? 'LPJ');
                $jumlahFormatted = 'Rp ' . number_format($jumlah, 0, ',', '.');

                $buktiText = '-';
                if ($defisit->buktiPengeluaran) {
                    $buktiText = e($defisit->buktiPengeluaran->no_bukti);
                } elseif ($defisit->id_bukti_pengeluaran) {
                    $buktiText = "Bukti #" . $defisit->id_bukti_pengeluaran;
                } elseif ($defisit->transferDefisit) {
                    $buktiText = "Transfer " . e($defisit->transferDefisit->nama_bank ?? 'Bank');
                }

                $rowsDefisit .= "
                    <tr style='border-bottom: 1px solid #e5e7eb;'>
                        <td style='padding: 12px; font-size: 0.875rem; color: #4b5563; text-align: center;'>{$tgl}</td>
                        <td style='padding: 12px; font-size: 0.875rem; color: #4b5563; text-align: center;'>{$jenisBadge}</td>
                        <td style='padding: 12px; font-size: 0.875rem; color: #4b5563; text-align: center;'>
                            <span style='background-color: #f3f4f6; color: #374151; padding: 2px 8px; border-radius: 9999px; font-size: 0.75rem; font-weight: 500;'>{$sumber}</span>
                        </td>
                        <td style='padding: 12px; font-size: 0.875rem; color: #4b5563;'>{$buktiText}</td>
                        <td style='padding: 12px; font-size: 0.875rem; color: #111827; text-align: right; font-weight: 600;'>{$jumlahFormatted}</td>
                    </tr>
                ";
            }

            $subtotalDefisitFormatted = 'Rp ' . number_format($grandTotalDefisit, 0, ',', '.');

            $htmlSections .= "
                <div style='margin-bottom: 24px;'>
                    <h4 style='font-size: 0.875rem; font-weight: 700; color: #dc2626; margin-bottom: 8px; text-transform: uppercase; letter-spacing: 0.05em;'>Rincian Penggantian Defisit (Kas Keluar)</h4>
                    <div style='overflow-x: auto; border: 1px solid #fca5a5; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.05);'>
                        <table style='width: 100%; border-collapse: collapse; text-align: left;'>
                            <thead>
                                <tr style='background-color: #fef2f2; border-bottom: 2px solid #fca5a5;'>
                                    <th style='padding: 12px; font-size: 0.75rem; font-weight: bold; color: #dc2626; text-transform: uppercase; text-align: center;'>Tanggal Pembayaran</th>
                                    <th style='padding: 12px; font-size: 0.75rem; font-weight: bold; color: #dc2626; text-transform: uppercase; text-align: center;'>Jenis</th>
                                    <th style='padding: 12px; font-size: 0.75rem; font-weight: bold; color: #dc2626; text-transform: uppercase; text-align: center;'>Sumber</th>
                                    <th style='padding: 12px; font-size: 0.75rem; font-weight: bold; color: #dc2626; text-transform: uppercase;'>Bukti / Info</th>
                                    <th style='padding: 12px; font-size: 0.75rem; font-weight: bold; color: #dc2626; text-transform: uppercase; text-align: right;'>Jumlah Defisit</th>
                                </tr>
                            </thead>
                            <tbody>
                                {$rowsDefisit}
                                <tr style='background-color: #fef2f2; border-top: 2px solid #fca5a5;'>
                                    <td colspan='4' style='padding: 12px; font-size: 0.875rem; font-weight: bold; color: #dc2626; text-align: right;'>Subtotal Penggantian Defisit:</td>
                                    <td style='padding: 12px; font-size: 1rem; font-weight: 700; color: #991b1b; text-align: right;'>{$subtotalDefisitFormatted}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            ";
        }

        if ($frekuensi) {
            $pencairanCair = \App\Utils\Budget\LpjBudgetHelper::calculateTotalAnggaran($frekuensi);
        } else {
            $pencairanCair = BudgetPhaseCalculator::getPersiapanBudget($event);
        }

        $totalPreparationGross = $pencairanCair + $grandTotalHonor;
        $totalPreparationNet = max(0.0, $totalPreparationGross - $grandTotalCashIn + $grandTotalDefisit);
        $totalPelaporan = $grandTotalRealisasi + $grandTotalHonor;
        $diff = ($pencairanCair + $grandTotalHonor - $grandTotalCashIn) - $totalPelaporan;

        $formatPreparationGross = 'Rp ' . number_format($totalPreparationGross, 0, ',', '.');
        $formatCashIn = 'Rp ' . number_format($grandTotalCashIn, 0, ',', '.');
        $formatDefisit = 'Rp ' . number_format($grandTotalDefisit, 0, ',', '.');
        $formatPreparationNet = 'Rp ' . number_format($totalPreparationNet, 0, ',', '.');
        $formatPelaporan = 'Rp ' . number_format($totalPelaporan, 0, ',', '.');
        $formatDiff = 'Rp ' . number_format(abs($diff), 0, ',', '.');

        $diffColor = $diff >= 0 ? '#16a34a' : '#dc2626';
        $labelDiff = $diff >= 0 ? "Surplus {$formatDiff}" : "Defisit {$formatDiff}";

        $cashInRowHtml = $grandTotalCashIn > 0 ? "
            <div style='font-weight: 600; color: #047857;'>PENGEMBALIAN DANA (CASHIN)</div>
            <div style='text-align: right; font-weight: 700; color: #047857;'>- {$formatCashIn}</div>
        " : "";

        $defisitRowHtml = $grandTotalDefisit > 0 ? "
            <div style='font-weight: 600; color: #dc2626;'>PENGGANTIAN DEFISIT (KAS KELUAR)</div>
            <div style='text-align: right; font-weight: 700; color: #dc2626;'>+ {$formatDefisit}</div>
        " : "";

        $htmlGrandTotal = "
            <div style='background-color: #f9fafb; border: 1px solid #e5e7eb; border-radius: 8px; padding: 16px; box-shadow: 0 1px 3px rgba(0,0,0,0.05);'>
                <div style='display: grid; grid-template-columns: 1fr auto; gap: 8px; font-size: 0.875rem; line-height: 1.6;'>
                    <div style='font-weight: 600; color: #4b5563;'>BUDGET PERSIAPAN (DANA CAIR GROSS)</div>
                    <div style='text-align: right; font-weight: 700; color: #1f2937;'>{$formatPreparationGross}</div>

                    {$cashInRowHtml}
                    {$defisitRowHtml}

                    <div style='font-weight: 600; color: #1e40af; border-top: 1px solid #e5e7eb; padding-top: 6px;'>TOTAL DANA KELUAR BERSIH (NET DISBURSED)</div>
                    <div style='text-align: right; font-weight: 700; color: #1e40af; border-top: 1px solid #e5e7eb; padding-top: 6px;'>{$formatPreparationNet}</div>

                    <div style='font-weight: 600; color: #4b5563; border-top: 1px solid #e5e7eb; padding-top: 6px;'>TOTAL PELAPORAN (REALISASI + HONOR)</div>
                    <div style='text-align: right; font-weight: 700; color: #1f2937; border-top: 1px solid #e5e7eb; padding-top: 6px;'>{$formatPelaporan}</div>

                    <div style='font-weight: 700; color: #374151; border-top: 2px solid #e5e7eb; padding-top: 6px;'>SURPLUS / DEFISIT BERSIH</div>
                    <div style='text-align: right; font-weight: 800; font-size: 1.125rem; color: {$diffColor}; border-top: 2px solid #e5e7eb; padding-top: 6px;'>{$labelDiff}</div>
                </div>
            </div>
        ";

        return [
            \Filament\Forms\Components\Placeholder::make('reporting_budget_table')
                ->hiddenLabel()
                ->content(new HtmlString($htmlSections . $htmlGrandTotal)),
        ];
    }
}
