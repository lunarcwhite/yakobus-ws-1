<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Budget - {{ $project->nama_program_kerja }}</title>
    <style>
        body {
            font-size: 12px;
            padding: 0px;
            margin: 0px;
            color: #000;
        }

        /* Excel-like Table Styling */
        table {
            border-collapse: collapse;
            width: 100%;
            margin-bottom: -2px;
        }

        th,
        td {
            border: 1px solid #000;
            padding: 4px 6px;
            text-align: left;
            vertical-align: middle;
        }

        .thick-border {
            border: 2px solid #000 !important;
        }

        /* Utility Classes */
        .text-center {
            text-align: center;
        }

        .text-right {
            text-align: right;
        }

        .font-bold {
            font-weight: bold;
        }

        .flex-between {
            display: flex;
            justify-content: space-between;
        }

        /* Top Left Badge */
        .badge-keuangan {
            border: 2px solid #000;
            display: inline-block;
            padding: 4px 60px 4px 4px;
            font-weight: bold;
            margin-bottom: 10px;
        }

        /* Header Information Table */
        .header-info-table th {
            width: 220px;
            font-weight: bold;
            text-transform: uppercase;
        }

        .header-info-table th,
        .header-info-table td {
            border: 2px solid #000;
        }

        /* Main Budget Table */
        .budget-table {
            border: 2px solid #000;
        }

        .budget-table th {
            text-align: center;
            font-weight: bold;
        }

        /* Print styling to hide buttons and configure page */
        @media print {
            .no-print {
                display: none !important;
            }

            @page {
                size: A4 landscape;
                margin: 10mm;
            }
        }

        @page {
            size: A4 landscape;
            margin: 10mm;
        }

        .no-print {
            position: absolute;
            top: 20px;
            right: 20px;
        }

        .btn-print {
            background-color: #4F46E5;
            color: white;
            border: none;
            padding: 8px 16px;
            font-size: 12px;
            font-weight: bold;
            border-radius: 4px;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        /* Enforce borders for budget and info tables during print rendering */
        .budget-table th,
        .budget-table td,
        .header-info-table th,
        .header-info-table td {
            border: 1px solid #000 !important;
        }

        .nested-summary-table td {
            border: none !important;
            padding: 2px !important;
        }

        .page-break {
            page-break-after: always;
        }

        .print-timestamp {
            position: fixed;
            bottom: -6mm;
            right: 0;
            font-size: 8px;
            color: #555555;
            text-align: right;
        }
    </style>
</head>

<body>

    @php
        $totalItems = $anggarans->count();
        $limitPage1 = 6; // Disesuaikan menjadi 6 baris agar lebih penuh tapi tetap aman dari tumpah ke halaman 2
        $hasTwoPages = $totalItems > $limitPage1;
        $page1Items = $anggarans->take($limitPage1);
        $page2Items = $hasTwoPages ? $anggarans->slice($limitPage1) : collect();
        $grandTotal = $anggarans->sum('total_budget_line');

        $proposal = $event->approvalProposal;
        $isApprovedFinance = $proposal && $proposal->status_approved === \App\Enums\StatusApprovalProposal::DIAPPROVE_FINANCE;
        $proposalStatusLabel = $proposal?->status_approved?->getLabel() ?? 'Draft';
        $proposalHeaderTitle = 'PROPOSAL EVENT' . ($isApprovedFinance ? '' : ' (' . $proposalStatusLabel . ')');
        $proposalHeaderTitlePage2 = 'PROPOSAL EVENT (Lanjutan)' . ($isApprovedFinance ? '' : ' (' . $proposalStatusLabel . ')');
    @endphp

    <!-- PAGE 1 -->
    <table style="width: 100%; border: 2px solid #000; border-collapse: collapse;">
        <tr>
            <td style="padding: 6px 8px; border-top: none; border-bottom: none; border-left: none; font-weight: bold; font-size: 13px; text-align: left; line-height: 1.3;">
                YAYASAN SANTO YAKOBUS<br>
                {{ $proposalHeaderTitle }}
            </td>
            <td style="width: 200px; padding: 6px 8px; border-left: 2px solid #000; font-weight: bold; font-size: 12px; text-align: left; border-top: none; border-bottom: none; border-right: none; vertical-align: middle;">
                1) BAGIAN KEUANGAN
            </td>
        </tr>
    </table>

    <table class="header-info-table">
        <tr>
            <th>PROJECT</th>
            <td class="font-bold">{{ $project->nama_program_kerja }}</td>
        </tr>
        <tr>
            <th>UNIT / DIVISION</th>
            <td class="font-bold">{{ $project->organization->nama_organization ?? '-' }}</td>
        </tr>
        <tr>
            <th>EVENT</th>
            <td class="font-bold">{{ $event->nama_kegiatan }}</td>
        </tr>
        <tr>
            <th>PIC EVENT</th>
            <td class="font-bold">{{ $event->employee->nama ?? '-' }}</td>
        </tr>
        <tr>
            <th>LOKASI EVENT</th>
            <td class="font-bold">{{ $event->lokasi_kegiatan ?? '-' }}</td>
        </tr>
        <tr>
            <th>RENTANG PELAKSANAAN EVENT</th>
            <td class="font-bold">
                {{ implode(', ', \App\Utils\Event\DisplayJadwalPelaksanaan::fetch($event)) }}
            </td>
        </tr>
        <tr>
            <th>SASARAN PESERTA</th>
            <td class="font-bold">
                @php
                    $pesertaList = [];
                    foreach($event->sasaranPeserta as $peserta) {
                        $pesertaList[] = ($peserta->jenjang->jenjang ?? '-') . ': ' . ($peserta->jumlah_peserta ?? 0) . ' ' . ($peserta->satuanPeserta->satuan_peserta ?? 'Peserta');
                    }
                @endphp
                {{ !empty($pesertaList) ? implode(', ', $pesertaList) : '-' }}
            </td>
        </tr>
        <tr>
            <th>OUTPUT KUNCI</th>
            <td class="font-bold">
                @php
                    $outputList = [];
                    foreach($event->kegiatanOutputKunci as $output) {
                        $outputList[] = $output->outputOutcome?->output_kunci ?? $output->output_kunci_label ?? '-';
                    }
                @endphp
                {{ !empty($outputList) ? implode(', ', $outputList) : '-' }}
            </td>
        </tr>
        <tr>
            <th>TUJUAN EVENT</th>
            <td class="font-bold">
                @php
                    $tujuanList = [];
                    foreach($event->tujuanEvent as $tujuan) {
                        $tujuanList[] = $tujuan->tujuan_event ?? '-';
                    }
                @endphp
                {{ !empty($tujuanList) ? implode(', ', $tujuanList) : '-' }}

                @if($event->karakterSpiritualEvent && $event->karakterSpiritualEvent->isNotEmpty())
                    @php
                        $karakterList = [];
                        foreach($event->karakterSpiritualEvent as $karakter) {
                            $karakterList[] = $karakter->tujuanKarakterSpiritual->tujuan ?? '-';
                        }
                    @endphp
                    <span style="font-weight: normal; font-size: 0.95em; color: #444; margin-left: 8px;">
                        (Karakter Spiritual: {{ implode(', ', $karakterList) }})
                    </span>
                @endif
            </td>
        </tr>
        @if(
        ($event->linimasaProgramKerja && $event->linimasaProgramKerja->count() > 0) ||
        ($event->panitiaEvent && $event->panitiaEvent->count() > 0) ||
        ($event->daftarMateri && $event->daftarMateri->count() > 0) ||
        ($event->daftarSdmNonPanitia && $event->daftarSdmNonPanitia->count() > 0) ||
        ($event->kebutuhanEvent && $event->kebutuhanEvent->count() > 0) ||
        ($event->rundownTanggal && $event->rundownTanggal->count() > 0)
        )
        <tr>
            <th>INFORMASI RINGKAS EVENT</th>
            <td class="font-bold">
                <table class="nested-summary-table" style="width: 100%; border: none !important; border-collapse: collapse;">
                    <tr>
                        <td style="width: 50%;">
                            @if($event->linimasaProgramKerja && $event->linimasaProgramKerja->count() > 0)
                            • {{ $event->linimasaProgramKerja->count() }} linimasa event
                            @endif
                        </td>
                        <td style="width: 50%;">
                            @if($event->panitiaEvent && $event->panitiaEvent->count() > 0)
                            • {{ $event->panitiaEvent->count() }} panitia
                            @endif
                        </td>
                    </tr>
                    <tr>
                        <td>
                            @if($event->daftarMateri && $event->daftarMateri->count() > 0)
                            • {{ $event->daftarMateri->count() }} total materi
                            @endif
                        </td>
                        <td>
                            @if($event->daftarSdmNonPanitia && $event->daftarSdmNonPanitia->count() > 0)
                            • {{ $event->daftarSdmNonPanitia->count() }} SDM non panitia
                            @endif
                        </td>
                    </tr>
                    <tr>
                        <td>
                            @if($event->kebutuhanEvent && $event->kebutuhanEvent->count() > 0)
                            • {{ $event->kebutuhanEvent->count() }} kebutuhan event
                            @endif
                        </td>
                        <td>
                            @if($event->rundownTanggal && $event->rundownTanggal->count() > 0)
                            • {{ $event->rundownTanggal->count() }} rundown
                            @endif
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
        @endif
    </table>

    <table class="budget-table">
        <thead>
            <tr>
                <th colspan="11" style="text-align: center; border-bottom: 2px solid #000;">BUDGET</th>
            </tr>
            <tr>
                <th colspan="2" rowspan="2">KETERANGAN</th>
                <th colspan="2">KUANTITAS</th>
                <th colspan="2">FREKUENSI</th>
                <th colspan="2">VOLUME</th>
                <th rowspan="2">H_SATUAN</th>
                <th rowspan="2">SUMBER DANA</th>
                <th rowspan="2">JUMLAH</th>
            </tr>
            <tr>
                <th>Q1</th>
                <th>SATUAN</th>
                <th>Q2</th>
                <th>SATUAN</th>
                <th>Q3</th>
                <th>SATUAN</th>
            </tr>
        </thead>
        <tbody>
            @foreach($page1Items as $anggaran)
            <tr>
                <td style="width: 15%;">{{ $anggaran->itemAnggaran->nama_item_anggaran ?? '-' }}</td>
                <td style="width: 18%;">{{ $anggaran->keterangan ?? '-' }}</td>

                <td class="text-center">{{ $anggaran->q1_kuantitas ?? 1 }}</td>
                <td class="text-center">{{ $anggaran->satuanKuantitas->satuan_kuantitas ?? '-' }}</td>

                <td class="text-center">{{ $anggaran->q2_frekuensi ?? 1 }}</td>
                <td class="text-center">{{ $anggaran->satuanFrekuensi->satuan_frekuensi ?? '-' }}</td>

                <td class="text-center">{{ $anggaran->q3_volume ?? 1 }}</td>
                <td class="text-center">{{ $anggaran->satuanVolume->satuan_volume ?? '-' }}</td>

                <td>
                    <div class="text-right">
                        <span>Rp</span>
                        <span>{{ number_format($anggaran->harga_satuan, 0, ',', '.') }}</span>
                    </div>
                </td>
                <td>{{ $anggaran->sumberDana->sumber_dana ?? 'Cash' }}</td>

                <td>
                    <div class="flex-between">
                        <span>Rp</span>
                        <span>{{ number_format($anggaran->total_budget_line, 0, ',', '.') }}</span>
                    </div>
                </td>
            </tr>
            @endforeach

            @if(!$hasTwoPages)
                @for($i = 0; $i < ($limitPage1 - $totalItems); $i++)
                <tr>
                    <td>&nbsp;</td>
                    <td></td>
                    <td></td>
                    <td></td>
                    <td></td>
                    <td></td>
                    <td></td>
                    <td></td>
                    <td></td>
                    <td></td>
                    <td></td>
                </tr>
                @endfor
            @endif
        </tbody>
        @if(!$hasTwoPages)
        <tfoot>
            <tr class="thick-border">
                <td colspan="9" class="font-bold">TOTAL</td>
                <td colspan="2" class="font-bold">
                    <div class="text-right">
                        <span>Rp</span>
                        <span>{{ number_format($grandTotal, 0, ',', '.') }}</span>
                    </div>
                </td>
            </tr>
        </tfoot>
        @endif
    </table>

    @if($hasTwoPages)
        <!-- PAGE BREAK TO PAGE 2 -->
        <div class="page-break"></div>

        <!-- PAGE 2 -->
        <table style="width: 100%; border: 2px solid #000; border-collapse: collapse;">
            <tr>
                <td style="padding: 6px 8px; border-top: none; border-bottom: none; border-left: none; font-weight: bold; font-size: 13px; text-align: left; line-height: 1.3;">
                    YAYASAN SANTO YAKOBUS<br>
                    {{ $proposalHeaderTitlePage2 }}
                </td>
                <td style="width: 200px; padding: 6px 8px; border-left: 2px solid #000; font-weight: bold; font-size: 12px; text-align: left; border-top: none; border-bottom: none; border-right: none; vertical-align: middle;">
                    1) BAGIAN KEUANGAN
                </td>
            </tr>
        </table>

        <table class="budget-table">
            <thead>
                <tr>
                    <th colspan="11" style="text-align: center; border-bottom: 2px solid #000;">BUDGET</th>
                </tr>
                <tr>
                    <th colspan="2" rowspan="2">KETERANGAN</th>
                    <th colspan="2">KUANTITAS</th>
                    <th colspan="2">FREKUENSI</th>
                    <th colspan="2">VOLUME</th>
                    <th rowspan="2">H_SATUAN</th>
                    <th rowspan="2">SUMBER DANA</th>
                    <th rowspan="2">JUMLAH</th>
                </tr>
                <tr>
                    <th>Q1</th>
                    <th>SATUAN</th>
                    <th>Q2</th>
                    <th>SATUAN</th>
                    <th>Q3</th>
                    <th>SATUAN</th>
                </tr>
            </thead>
            <tbody>
                @foreach($page2Items as $anggaran)
                <tr>
                    <td style="width: 15%;">{{ $anggaran->itemAnggaran->nama_item_anggaran ?? '-' }}</td>
                    <td style="width: 18%;">{{ $anggaran->keterangan ?? '-' }}</td>

                    <td class="text-center">{{ $anggaran->q1_kuantitas ?? 1 }}</td>
                    <td class="text-center">{{ $anggaran->satuanKuantitas->satuan_kuantitas ?? '-' }}</td>

                    <td class="text-center">{{ $anggaran->q2_frekuensi ?? 1 }}</td>
                    <td class="text-center">{{ $anggaran->satuanFrekuensi->satuan_frekuensi ?? '-' }}</td>

                    <td class="text-center">{{ $anggaran->q3_volume ?? 1 }}</td>
                    <td class="text-center">{{ $anggaran->satuanVolume->satuan_volume ?? '-' }}</td>

                    <td>
                        <div class="text-right">
                            <span>Rp</span>
                            <span>{{ number_format($anggaran->harga_satuan, 0, ',', '.') }}</span>
                        </div>
                    </td>
                    <td>{{ $anggaran->sumberDana->sumber_dana ?? 'Cash' }}</td>

                    <td>
                        <div class="flex-between">
                            <span>Rp</span>
                            <span>{{ number_format($anggaran->total_budget_line, 0, ',', '.') }}</span>
                        </div>
                    </td>
                </tr>
                @endforeach

                @for($i = 0; $i < max(0, 10 - $page2Items->count()); $i++)
                <tr>
                    <td>&nbsp;</td>
                    <td></td>
                    <td></td>
                    <td></td>
                    <td></td>
                    <td></td>
                    <td></td>
                    <td></td>
                    <td></td>
                    <td></td>
                    <td></td>
                </tr>
                @endfor
            </tbody>
            <tfoot>
                <tr class="thick-border">
                    <td colspan="9" class="font-bold">TOTAL</td>
                    <td colspan="2" class="font-bold">
                        <div class="text-right">
                            <span>Rp</span>
                            <span>{{ number_format($grandTotal, 0, ',', '.') }}</span>
                        </div>
                    </td>
                </tr>
            </tfoot>
        </table>
    @endif

    <div class="print-timestamp">
        Dicetak: {{ now()->translatedFormat('d/m/Y H:i:s') }}
    </div>
</body>

</html>