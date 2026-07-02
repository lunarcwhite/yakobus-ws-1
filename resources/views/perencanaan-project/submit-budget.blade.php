<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Budget - {{ $project->nama_program_kerja }}</title>
    <style>
        body {
            font-size: 14px;
            padding: 10px;
            color: #000;
        }

        /* Excel-like Table Styling */
        table {
            border-collapse: collapse;
            width: 100%;
            margin-bottom: 20px;
        }

        th,
        td {
            border: 1px solid #000;
            padding: 5px 8px;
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
            margin-bottom: 20px;
        }

        /* Header Information Table */
        .header-info-table th {
            width: 250px;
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
                margin: 15mm;
            }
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
            font-size: 14px;
            font-weight: bold;
            border-radius: 4px;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .budget-table th {
            text-align: center;
            font-weight: bold;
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
    </style>
</head>

<body>


    <table style="width: 100%; border: 2px solid #000; border-collapse: collapse; margin-bottom: 20px;">
        <tr>
            <td style="padding: 8px 10px; border-top: none; border-bottom: none; border-left: none; font-weight: bold; font-size: 15px; text-align: left; line-height: 1.3;">
                YAYASAN SANTO YAKOBUS<br>
                PROPOSAL EVENT
            </td>
            <td style="width: 200px; padding: 8px 10px; border-left: 2px solid #000; font-weight: bold; font-size: 14px; text-align: left; border-top: none; border-bottom: none; border-right: none; vertical-align: middle;">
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
                {!! implode('<br>', \App\Utils\Event\DisplayJadwalPelaksanaan::fetch($event)) !!}
            </td>
        </tr>
        <tr>
            <th>SASARAN PESERTA</th>
            <td class="font-bold">
                @forelse($event->sasaranPeserta as $peserta)
                <div>- {{ $peserta->jenjang->jenjang ?? '-' }}: {{ $peserta->jumlah_peserta ?? 0 }} {{ $peserta->satuanPeserta->satuan_peserta ?? 'Peserta' }}</div>
                @empty
                -
                @endforelse
            </td>
        </tr>
        <tr>
            <th>OUTPUT KUNCI</th>
            <td class="font-bold">
                @forelse($event->kegiatanOutputKunci as $output)
                <div>- {{ $output->outputOutcome->output_kunci ?? '-' }}</div>
                @empty
                -
                @endforelse
            </td>
        </tr>
        <tr>
            <th>TUJUAN EVENT</th>
            <td class="font-bold">
                @forelse($event->tujuanEvent as $tujuan)
                <div>- {{ $tujuan->tujuan_event ?? '-' }}</div>
                @empty
                <div>-</div>
                @endforelse

                @if($event->karakterSpiritualEvent && $event->karakterSpiritualEvent->isNotEmpty())
                <div style="margin-top: 8px; font-weight: normal; font-size: 0.95em; border-top: 1px dashed #ccc; padding-top: 5px;">
                    <div class="font-bold" style="font-size: 1em; margin-bottom: 2px;">Karakter Spiritual:</div>
                    @foreach($event->karakterSpiritualEvent as $karakter)
                    <div>• {{ $karakter->tujuanKarakterSpiritual->tujuan ?? '-' }}</div>
                    @endforeach
                </div>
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
            @php $total = 0; @endphp
            @forelse($anggarans as $anggaran)
            @php $total += $anggaran->total_budget_line; @endphp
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
            @empty
            <tr>
                <td colspan="11" class="text-center">Belum ada data anggaran yang diinput.</td>
            </tr>
            @endforelse

            @for($i = 0; $i < 5; $i++) <tr>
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
                        <span>{{ number_format($total, 0, ',', '.') }}</span>
                    </div>
                </td>
            </tr>
        </tfoot>
    </table>

</body>

</html>