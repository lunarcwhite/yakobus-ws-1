<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <title>Rekap PROJECT Santo Yakobus</title>
    <style>
        /* Modern Reset
           Catatan: jangan reset margin/padding pada `html`, karena Dompdf memakai
           elemen root untuk mewarisi margin @page. Reset hanya pada body & turunannya. */
        * {
            box-sizing: border-box;
        }

        body,
        body * {
            margin: 0;
            padding: 0;
        }

        @page {
            margin: 15mm 12mm;
        }

        body {
            font-family: 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
            font-size: 8.5pt;
            color: #333;
            line-height: 1.3;
            padding: 0;
        }

        /* ================= HEADER ================= */
        .header {
            display: flex;
            align-items: center;
            border-bottom: 3px double #000000;
            padding-bottom: 8px;
            margin-bottom: 12px;
        }

        .header img {
            width: 70px;
            height: auto;
            margin-right: 15px;
        }

        .header-text {
            flex: 1;
            text-align: center;
        }

        .header-text h3 {
            font-size: 14pt;
            color: #000000;
            letter-spacing: 1px;
            text-transform: uppercase;
        }

        .header-text h4 {
            font-size: 10pt;
            color: #555;
            margin-top: 2px;
        }

        .header-text p {
            font-size: 9pt;
            font-weight: bold;
            color: #000000;
            margin-top: 3px;
        }

        /* ================= TABLE DATA ================= */
        table.main-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
            page-break-inside: auto;
        }

        table.main-table tr {
            page-break-inside: avoid;
        }

        table.main-table th {
            background-color: #ffffff;
            color: #000000;
            font-weight: 600;
            text-transform: uppercase;
            font-size: 8.5pt;
            padding: 6px 4px;
            border: 1px solid #000000;
        }

        table.main-table td {
            padding: 5px 4px;
            border: 1px solid #000000;
            font-size: 8pt;
            word-wrap: break-word;
        }

        /* Zebra Striping */
        table.main-table tbody tr:nth-child(even) {
            background-color: #f8fafc;
        }

        .text-left {
            text-align: left;
        }

        .text-center {
            text-align: center;
        }

        .text-right {
            text-align: right;
        }

        .col-no {
            width: 5px;
        }

        .col-unit {
            width: 25px;
        }

        .col-project {
            width: 260px;
        }

        .col-budget {
            width: 100px;
        }

        .col-date {
            width: 75px;
        }

        .col-pic {
            width: 100px;
        }

        /* ================= SIGNATURE SECTION ================= */
        .signature-container {
            margin-top: 50px;
            page-break-inside: avoid;
        }

        .signature-date {
            text-align: right;
            margin-bottom: 15px;
            font-size: 12pt;
            font-style: italic;
        }

        .signature-table {
            width: 100%;
            border-collapse: collapse;
        }

        .signature-table th {
            background-color: #f1f5f9;
            border: 1px solid #cbd5e1;
            padding: 8px;
            font-size: 9pt;
            text-transform: uppercase;
        }

        .signature-table td {
            border: 1px solid #cbd5e1;
            height: 80px;
            /* Ruang tanda tangan */
            vertical-align: bottom;
            padding: 10px;
            text-align: center;
        }

        .signature-name {
            font-weight: bold;
            text-decoration: underline;
            text-transform: uppercase;
        }

        @media print {
            body {
                padding: 0;
            }

            .header {
                border-bottom-color: #000;
            }

            table.main-table th {
                background-color: #eee !important;
                color: #000 !important;
                border: 1px solid #000;
            }

            table.main-table td {
                border: 1px solid #000;
            }

            .signature-table th,
            .signature-table td {
                border: 1px solid #000;
            }
        }
    </style>
</head>

<body>

    <div class="header">
        <img src="{{ public_path('ico/logoyakobus.png') }}" alt="Logo">
        <div class="header-text">
            <h3>YAYASAN SANTO YAKOBUS</h3>
            <h4>REKAPITULASI PROJECT</h4>
            <p>TAHUN AJARAN: {{ $tahunAjaran }}</p>
            @if(isset($filterBudgetPhase) && $filterBudgetPhase !== 'all')
                <p style="font-size: 8pt; font-weight: normal; color: #555; margin-top: 1px;">FASE BUDGET: {{ strtoupper(($filterBudgetPhase) === 'realisasi' ? 'reporting' : ($filterBudgetPhase)) }}</p>
            @endif
            @if(isset($selisihBudget) && $selisihBudget)
                <p style="font-size: 8pt; font-weight: normal; color: #555;">Hanya event dengan Selisih Design vs Planning. Honor rutin non-event dikecualikan; honor ekskur mengikuti project terpilih.</p>
            @endif
        </div>
    </div>

    @php
        $recapProjects = isset($recapDetails) ? $recapDetails['projects']->keyBy('id') : collect();
    @endphp
    @include('budget.rekap-hierarchy', ['forPdf' => true])
    <table class="main-table recap-project-table table-readable-headings">
        <thead>
            <tr>
                <th class="col-no">No</th>
                <th class="col-unit">Unit / Divisi</th>
                <th class="col-project">Project</th>
                <th class="col-budget">Budget Project (sesuai filter)</th>
                <th class="col-budget">Sumber Bukan BOS</th>
                <th class="col-budget">Dana BOS</th>
                <th class="col-date">Mulai</th>
                <th class="col-date">Selesai</th>
                <th>PIC Project</th>
            </tr>
        </thead>
        <tbody>
            @php
            $totalBudget = 0;
            $totalSpp = 0;
            $totalBos = 0;
            $idSpp = \App\Models\SumberDana::where('slug', 'spp')->value('id');
            $idBos = \App\Models\SumberDana::where('slug', 'bos')->value('id');
            @endphp

            @forelse($programKerjas as $index => $programKerja)
            <tr data-recap-level="project" data-project-id="{{ $programKerja->id }}">
                <td class="text-center">{{ $index + 1 }}</td>
                <td class="text-center">{{ $programKerja->organization->nama_organization ?? '-' }}</td>
                <td class="text-left">{{ $programKerja->nama_program_kerja }}</td>

                @php
                if (isset($programKerja->has_custom_budget) && $programKerja->has_custom_budget) {
                    $subTotalBaris = $programKerja->custom_total_budget;
                    $valSpp = $programKerja->custom_val_spp;
                    $valBos = $programKerja->custom_val_bos;
                } else {
                    $itemsAnggaran = $programKerja->anggaranProgramKerja;
                    $subTotalBaris = $itemsAnggaran->sum('total_budget_line');
                    $valSpp = $itemsAnggaran->filter(fn($item) => $item->id_sumber_dana == $idSpp || is_null($item->id_sumber_dana))->sum('total_budget_line');
                    $valBos = $itemsAnggaran->where('id_sumber_dana', $idBos)->sum('total_budget_line');
                }
                $totalBudget += $subTotalBaris;
                $totalSpp += $valSpp;
                $totalBos += $valBos;
                @endphp

                <td class="text-right">Rp {{ \App\Utils\Formater\FormatAngkaJadiMataUang::rupiah($subTotalBaris, false) }}</td>
                <td class="text-right">Rp {{ \App\Utils\Formater\FormatAngkaJadiMataUang::rupiah($valSpp, false) }}</td>
                <td class="text-right">Rp {{ \App\Utils\Formater\FormatAngkaJadiMataUang::rupiah($valBos, false) }}</td>

                <td class="text-center">{{ $programKerja->tanggal_mulai_rentang_program ? \Carbon\Carbon::parse($programKerja->tanggal_mulai_rentang_program)->format('d M Y') : '-' }}</td>
                <td class="text-center">{{ $programKerja->tanggal_selesai_rentang_program ? \Carbon\Carbon::parse($programKerja->tanggal_selesai_rentang_program)->format('d M Y') : '-' }}</td>
                <td class="text-left" style="font-size: 8.5pt;">{{ App\Utils\Formater\ProgramKerjaPicPicker::get($programKerja) }}</td>
            </tr>
            @if(isset($recapDetails))
                @include('budget.rekap-project-detail-rows', ['project' => $recapProjects[$programKerja->id]])
            @endif
            @empty
            <tr>
                <td colspan="9" class="text-center">Tidak ada data untuk ditampilkan</td>
            </tr>
            @endforelse
            @php
            $displayUnit = $selectedOrganizationLabel ?? '—';
            $totalBudget = $subTotalSemuaProject;
            $totalSpp = $totalSppSemuaProject;
            $totalBos = $totalBosSemuaProject;
            $isPreparation = ($filterBudgetPhase ?? 'all') === 'preparation';
            $isReporting = in_array(($filterBudgetPhase ?? 'all'), ['realisasi', 'reporting']);
            $hasExtraHonor = ($isPreparation || $isReporting) && ($unitHonors ?? 0) > 0;
            $displayTotalBudget = $hasExtraHonor ? ($totalBudget + $unitHonors) : $totalBudget;
            $displayTotalSpp = $hasExtraHonor ? ($totalSpp + $unitHonors) : $totalSpp;
            @endphp
            <tr>
                <td colspan="3" class="text-right"><strong>SUBTOTAL PROJECT</strong></td>
                <td class="text-right"><strong>Rp {{ \App\Utils\Formater\FormatAngkaJadiMataUang::rupiah($totalBudget, false) }}</strong></td>
                <td class="text-right"><strong>Rp {{ \App\Utils\Formater\FormatAngkaJadiMataUang::rupiah($totalSpp, false) }}</strong></td>
                <td class="text-right"><strong>Rp {{ \App\Utils\Formater\FormatAngkaJadiMataUang::rupiah($totalBos, false) }}</strong></td>
                <td colspan="3"></td>
            </tr>
            @if($hasExtraHonor)
            <tr style="background-color: #f8fafc;">
                <td colspan="3" class="text-right"><strong>HONOR TERPUSAT UNIT (BINA PRESTASI &amp; PM)</strong></td>
                <td class="text-right"><strong style="color: #4f46e5;">+ Rp {{ \App\Utils\Formater\FormatAngkaJadiMataUang::rupiah($unitHonors, false) }}</strong></td>
                <td class="text-right"><strong style="color: #4f46e5;">+ Rp {{ \App\Utils\Formater\FormatAngkaJadiMataUang::rupiah($unitHonors, false) }}</strong></td>
                <td class="text-right"><strong>Rp 0</strong></td>
                <td colspan="3" style="font-size: 7.5pt; font-style: italic; color: #64748b;">Honor rutin non-event bulanan (SMP &amp; SMA) sesuai cakupan fase dan filter approval &mdash; di luar RAB project</td>
            </tr>
            @include('budget.rekap-central-detail-rows')
            <tr style="background-color: #eee;">
                <td colspan="3" class="text-right">
                    <strong>
                        @if($isPreparation)
                            TOTAL CASH DIAMBIL &amp; PENGAJUAN NON-CASH/HONOR (PREPARATION)
                        @else
                            TOTAL HONOR &amp; REALISASI LPJ (REPORTING)
                        @endif
                    </strong>
                </td>
                <td class="text-right"><strong>Rp {{ \App\Utils\Formater\FormatAngkaJadiMataUang::rupiah($displayTotalBudget, false) }}</strong></td>
                <td class="text-right"><strong>Rp {{ \App\Utils\Formater\FormatAngkaJadiMataUang::rupiah($displayTotalSpp, false) }}</strong></td>
                <td class="text-right"><strong>Rp {{ \App\Utils\Formater\FormatAngkaJadiMataUang::rupiah($totalBos, false) }}</strong></td>
                <td colspan="3"></td>
            </tr>
            @endif
            <tr>
                <td colspan="9" class="text-right">
                    <strong>
                        @if($hasExtraHonor)
                            Total {{ $isPreparation ? 'pencairan dan pengajuan honor' : 'honor dan realisasi LPJ' }} {{ $displayUnit }} : Rp {{ \App\Utils\Formater\FormatAngkaJadiMataUang::rupiah($displayTotalBudget, false) }}
                        @else
                            Total project budget {{ $displayUnit }} : Rp {{ \App\Utils\Formater\FormatAngkaJadiMataUang::rupiah($totalBudget, false) }}
                        @endif
                    </strong>
                </td>
            </tr>
        </tbody>
    </table>

    @if(isset($totalCashIn) || isset($totalDefisit) || isset($unitHonors))
    <div style="margin-top: 12px; margin-bottom: 15px; page-break-inside: avoid; border: 1px solid #cbd5e1; border-radius: 6px; padding: 10px; background-color: #f8fafc;">
        <table style="width: 100%; border-collapse: collapse; font-size: 8pt;">
            <tr>
                <td style="font-weight: bold; border-bottom: 1px solid #cbd5e1; padding-bottom: 4px; text-transform: uppercase;" colspan="2">
                    Rekonsiliasi Arus Kas & Sisa Anggaran (Sinkron Dashboard Scorecard)
                </td>
            </tr>
            <tr>
                <td style="padding-top: 4px; width: 70%;">Subtotal Anggaran Project ({{ strtoupper(($filterBudgetPhase ?? 'PLANNING') === 'realisasi' ? 'reporting' : ($filterBudgetPhase ?? 'PLANNING')) }}):</td>
                <td style="padding-top: 4px; text-align: right; font-weight: 600;">Rp {{ \App\Utils\Formater\FormatAngkaJadiMataUang::rupiah($totalBudget, false) }}</td>
            </tr>
            @if(($unitHonors ?? 0) > 0)
            <tr>
                <td style="padding-top: 2px;">Honorarium Terpusat (Bina Prestasi &amp; Pendalaman Materi Non-Event):</td>
                <td style="padding-top: 2px; text-align: right; font-weight: 600;">+ Rp {{ \App\Utils\Formater\FormatAngkaJadiMataUang::rupiah($unitHonors, false) }}</td>
            </tr>
            @endif
            @if(($totalCashIn ?? 0) > 0)
            <tr>
                <td style="padding-top: 2px;">Total Pengembalian Dana (Cash In):</td>
                <td style="padding-top: 2px; text-align: right; color: #16a34a; font-weight: 600;">- Rp {{ \App\Utils\Formater\FormatAngkaJadiMataUang::rupiah($totalCashIn, false) }}</td>
            </tr>
            @endif
            @if(($totalDefisit ?? 0) > 0)
            <tr>
                <td style="padding-top: 2px;">Total Penggantian Defisit (LPJ):</td>
                <td style="padding-top: 2px; text-align: right; color: #dc2626; font-weight: 600;">+ Rp {{ \App\Utils\Formater\FormatAngkaJadiMataUang::rupiah($totalDefisit, false) }}</td>
            </tr>
            @endif
            <tr style="border-top: 1px solid #cbd5e1;">
                <td style="padding-top: 4px; font-weight: bold;">
                    @if(($filterBudgetPhase ?? 'all') === 'preparation')
                        Preparation Bersih (Disbursed Net):
                    @elseif(in_array(($filterBudgetPhase ?? 'all'), ['realisasi', 'reporting']))
                        Total Realisasi Bersih (Reporting Net):
                    @else
                        Sisa Budget Tersedia (Alokasi Planning - Net Disbursed):
                    @endif
                </td>
                <td style="padding-top: 4px; text-align: right; font-weight: bold; font-size: 8.5pt;">
                    @if(($filterBudgetPhase ?? 'all') === 'preparation')
                        Rp {{ \App\Utils\Formater\FormatAngkaJadiMataUang::rupiah($danaKeluarBersih ?? max(0, $totalBudget + ($unitHonors ?? 0) - ($totalCashIn ?? 0) + ($totalDefisit ?? 0)), false) }}
                    @elseif(in_array(($filterBudgetPhase ?? 'all'), ['realisasi', 'reporting']))
                        Rp {{ \App\Utils\Formater\FormatAngkaJadiMataUang::rupiah(max(0, $totalBudget + ($unitHonors ?? 0)), false) }}
                    @else
                        Rp {{ \App\Utils\Formater\FormatAngkaJadiMataUang::rupiah($sisaBudgetTersedia ?? max(0, ($totalPlanningSemuaProject ?? $totalBudget) - ($danaKeluarBersih ?? 0)), false) }}
                    @endif
                </td>
            </tr>
            <tr>
                <td colspan="2" style="padding-top: 6px; font-size: 7pt; color: #64748b; font-style: italic; border-top: 1px dashed #cbd5e1;">
                    *Catatan: Honor narasumber, juri, dan pelatih kegiatan sudah melekat di dalam Subtotal Anggaran Project. Baris Honor Terpusat hanya mencatat pengajuan honor rutin non-event bulanan (SMP &amp; SMA) sesuai cakupan fase dan filter approval.
                </td>
            </tr>
        </table>
    </div>
    @endif

    <div class="signature-container">
        @include('pdf.budget-reconciliation')
        <p class="signature-date">Jakarta, {{ now()->translatedFormat('d F Y') }}</p>
        <table class="signature-table">
            <thead>
                <tr>
                    <th colspan="3">Lembar Persetujuan</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>
                        <div style="margin-bottom: 60px;">Disetujui Oleh,</div>
                        <div class="signature-name">( .................................... )</div>
                        <div style="font-size: 8pt; margin-top: 5px;">EXECUTIVE DIRECTOR</div>
                    </td>
                    <td>
                        <div style="margin-bottom: 60px;">Disetujui Oleh,</div>
                        <div class="signature-name">( .................................... )</div>
                        <div style="font-size: 8pt; margin-top: 5px;">PENGURUS BIDANG PENDIDIKAN</div>
                    </td>
                    <td>
                        <div style="margin-bottom: 60px;">Disetujui Oleh,</div>
                        <div class="signature-name">( .................................... )</div>
                        <div style="font-size: 8pt; margin-top: 5px;">KETUA PENGURUS</div>
                    </td>
                </tr>
            </tbody>
        </table>
    <div style="margin-top: 30px; border: 1px solid #cbd5e1; border-radius: 6px; padding: 12px; font-size: 7.5pt; color: #475569; page-break-inside: avoid;">
        <strong style="display: block; font-size: 8pt; margin-bottom: 6px; text-transform: uppercase; color: #1e293b;">Keterangan Sumber & Pengecualian Anggaran:</strong>
        <ul style="list-style-type: disc; margin-left: 15px; line-height: 1.4;">
            <li><strong>Filter Sumber Dana / Kategori:</strong>
                @php
                    $bfLabels = [
                        'exclude_all' => 'Bukan Dana BOS, Bukan Project Investasi',
                        'exclude_bos' => 'Kecualikan Dana BOS',
                        'exclude_investasi' => 'Kecualikan Project Investasi',
                        'show_all' => 'Semua sumber dan kategori (empat bagian)',
                        'only_bos' => 'BOS / non-investasi',
                        'only_investasi' => 'Investasi / non-BOS',
                        'only_bos_investasi' => 'BOS / investasi',
                    ];
                @endphp
                {{ $bfLabels[$filterBudgetFilter ?? 'exclude_all'] ?? 'Bukan Dana BOS, Bukan Project Investasi' }}
            </li>
            <li><strong>Fase Budget ({{ strtoupper(($filterBudgetPhase ?? 'ALL / ACTIVE') === 'realisasi' ? 'reporting' : ($filterBudgetPhase ?? 'ALL / ACTIVE')) }}):</strong>
                @if(($filterBudgetPhase ?? 'all') === 'all')
                    Anggaran aktif saat ini (Planning terkini).
                @elseif($filterBudgetPhase === 'design')
                    Anggaran awal fase Design (snapshot <code>update_anggaran_program_kerja</code>) termasuk komitmen yang dihapus saat planning.
                @elseif($filterBudgetPhase === 'planning')
                    {{ ($strictPlanning ?? false) ? 'Planning dari proposal disetujui (Approved Planning aktif).' : 'Planning terkini sesuai filter aktif.' }}
                @elseif($filterBudgetPhase === 'preparation')
                    Pencairan sesuai filter approval dan total pengajuan honor selain ditolak Finance.
                @elseif(in_array($filterBudgetPhase, ['realisasi', 'reporting']))
                    Realisasi LPJ dan total pengajuan honor mengikuti filter Approved Reporting; honor bukan realisasi nota.
                @endif
            </li>
            <li><strong>Sumber Bukan BOS:</strong> Menghitung sumber non-BOS, termasuk baris tanpa sumber dana, sesuai filter yang dipilih. Sumber di luar filter bernilai nol.</li>
            <li><strong>Dana BOS:</strong> Menghitung baris anggaran bersumber dana dengan slug 'bos'.</li>
            <li><strong>Preparation:</strong> Cash mengikuti pengambilan, non-Cash mengikuti rincian pengajuan sesuai filter; pengajuan honor selain ditolak Finance.</li>
            @if($isPreparation)
                <li><strong>Cash Sudah Diambil (Non-Honor):</strong> {{ \App\Utils\Formater\FormatAngkaJadiMataUang::rupiah($recordedDisbursements['cash_taken']) }}.</li>
                <li><strong>Sudah Ditransfer (Catatan Finance, Non-Honor):</strong> {{ \App\Utils\Formater\FormatAngkaJadiMataUang::rupiah($recordedDisbursements['transfer_recorded']) }}. Pembayaran operasional Approved Finance; transfer memakai tanggal pembayaran Finance tanpa syarat unggah bukti. Honor tetap pengajuan.</li>
            @endif
            <li><strong>Reporting:</strong> Realisasi LPJ dan pengajuan honor {{ ($approvedReporting ?? true) ? 'Approved Finance' : 'selain ditolak Finance sesuai filter aktif' }}; honor bukan realisasi nota.</li>
            <li><strong>Sisa:</strong> Maksimum nol dari Planning dikurangi Preparation bersih (Preparation - Cash In + Defisit, minimum nol); bukan saldo kas.</li>
            <li><strong>Pengecualian:</strong> Project yang telah dihapus (deleted) tidak dihitung.</li>
        </ul>
    </div>

@include('budget.rekap-phase-breakdown', ['forPdf' => true])

</body>

</html>
