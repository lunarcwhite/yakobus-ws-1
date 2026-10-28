@if(isset($recapDetails))
@php
    $recapProjects = $recapDetails['projects']->keyBy('id');
@endphp
@endif
<table>
    <thead>
        <tr>
            <th colspan="9" style="text-align: center; font-weight: bold; font-size: 14pt;">YAYASAN SANTO YAKOBUS</th>
        </tr>
        <tr>
            <th colspan="9" style="text-align: center; font-weight: bold; font-size: 12pt;">REKAPITULASI PROJECT</th>
        </tr>
        <tr>
            <th colspan="9" style="text-align: center; font-weight: bold;">TAHUN AJARAN: {{ $tahunAjaran }}</th>
        </tr>
        @if(isset($filterBudgetPhase) && $filterBudgetPhase !== 'all')
        <tr>
            <th colspan="9" style="text-align: center; font-style: italic;">FASE BUDGET: {{ strtoupper(($filterBudgetPhase) === 'realisasi' ? 'reporting' : ($filterBudgetPhase)) }}</th>
        </tr>
        @endif
        @if(isset($selisihBudget) && $selisihBudget)
        <tr>
            <td colspan="9">Hanya event dengan Selisih Design vs Planning. Honor rutin non-event dikecualikan; honor ekskur mengikuti project terpilih.</td>
        </tr>
        @endif
        <tr>
            <td colspan="9"></td>
        </tr>
        <tr>
            <th style="font-weight: bold; border: 1px solid #000000; background-color: #f2f2f2;">No</th>
            <th style="font-weight: bold; border: 1px solid #000000; background-color: #f2f2f2;">Unit / Divisi</th>
            <th style="font-weight: bold; border: 1px solid #000000; background-color: #f2f2f2;">Project</th>
            <th style="font-weight: bold; border: 1px solid #000000; background-color: #f2f2f2;">Budget Project (sesuai filter)</th>
            <th style="font-weight: bold; border: 1px solid #000000; background-color: #f2f2f2;">Sumber Bukan BOS</th>
            <th style="font-weight: bold; border: 1px solid #000000; background-color: #f2f2f2;">Dana BOS</th>
            <th style="font-weight: bold; border: 1px solid #000000; background-color: #f2f2f2;">Mulai</th>
            <th style="font-weight: bold; border: 1px solid #000000; background-color: #f2f2f2;">Selesai</th>
            <th style="font-weight: bold; border: 1px solid #000000; background-color: #f2f2f2;">PIC Project</th>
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

        @if(isset($recapDetails))
        <tr><td colspan="9">Project → Event → Tanggal Frekuensi sesuai tingkat rincian. Baris induk adalah subtotal, bukan transaksi tambahan. Untuk menjumlahkan transaksi dasar gunakan sheet kedua. Pembagian sumber dana tersedia pada baris Project.</td></tr>
        @endif
        @foreach($programKerjas as $index => $programKerja)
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
        <tr>
            <td style="border: 1px solid #000000; text-align: center;">{{ $index + 1 }}</td>
            <td style="border: 1px solid #000000;">{{ $programKerja->organization->nama_organization ?? '-' }}</td>
            <td style="border: 1px solid #000000;">{{ $programKerja->nama_program_kerja }}</td>
            <td style="border: 1px solid #000000; text-align: right;">{{ $subTotalBaris }}</td>
            <td style="border: 1px solid #000000; text-align: right;">{{ $valSpp }}</td>
            <td style="border: 1px solid #000000; text-align: right;">{{ $valBos }}</td>
            <td style="border: 1px solid #000000; text-align: center;">{{ $programKerja->tanggal_mulai_rentang_program ? \Carbon\Carbon::parse($programKerja->tanggal_mulai_rentang_program)->format('d M Y') : '-' }}</td>
            <td style="border: 1px solid #000000; text-align: center;">{{ $programKerja->tanggal_selesai_rentang_program ? \Carbon\Carbon::parse($programKerja->tanggal_selesai_rentang_program)->format('d M Y') : '-' }}</td>
            <td style="border: 1px solid #000000;">{{ App\Utils\Formater\ProgramKerjaPicPicker::get($programKerja) }}</td>
        </tr>
        @if(isset($recapDetails))
            @include('budget.rekap-project-detail-rows', ['project' => $recapProjects[$programKerja->id], 'forExcel' => true])
        @endif
        @endforeach
        @php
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
            <td colspan="3" style="border: 1px solid #000000; text-align: right; font-weight: bold;">SUBTOTAL PROJECT</td>
            <td style="border: 1px solid #000000; text-align: right; font-weight: bold;">{{ $totalBudget }}</td>
            <td style="border: 1px solid #000000; text-align: right; font-weight: bold;">{{ $totalSpp }}</td>
            <td style="border: 1px solid #000000; text-align: right; font-weight: bold;">{{ $totalBos }}</td>
            <td colspan="3" style="border: 1px solid #000000;"></td>
        </tr>
        @if($hasExtraHonor)
        <tr>
            <td colspan="3" style="border: 1px solid #000000; text-align: right; font-weight: bold;">HONOR TERPUSAT UNIT (BINA PRESTASI &amp; PM)</td>
            <td style="border: 1px solid #000000; text-align: right; font-weight: bold;">{{ $unitHonors }}</td>
            <td style="border: 1px solid #000000; text-align: right; font-weight: bold;">{{ $unitHonors }}</td>
            <td style="border: 1px solid #000000; text-align: right; font-weight: bold;">0</td>
            <td colspan="3" style="border: 1px solid #000000; font-style: italic; font-size: 8pt; color: #64748b;">Honor rutin bulanan non-event (SMP &amp; SMA) sesuai cakupan fase dan filter approval &mdash; di luar RAB project</td>
        </tr>
        @include('budget.rekap-central-detail-rows', ['forExcel' => true])
        <tr>
            <td colspan="3" style="border: 1px solid #000000; text-align: right; font-weight: bold;">
                @if($isPreparation)
                    TOTAL PENCAIRAN &amp; PENGAJUAN HONOR (PREPARATION)
                @else
                    TOTAL HONOR &amp; REALISASI LPJ (REPORTING)
                @endif
            </td>
            <td style="border: 1px solid #000000; text-align: right; font-weight: bold;">{{ $displayTotalBudget }}</td>
            <td style="border: 1px solid #000000; text-align: right; font-weight: bold;">{{ $displayTotalSpp }}</td>
            <td style="border: 1px solid #000000; text-align: right; font-weight: bold;">{{ $totalBos }}</td>
            <td colspan="3" style="border: 1px solid #000000;"></td>
        </tr>
        @endif
        @if(isset($totalCashIn) || isset($totalDefisit) || isset($unitHonors))
        <tr>
            <td colspan="9"></td>
        </tr>
        <tr>
            <td colspan="9" style="font-weight: bold; font-size: 10pt;">Rekonsiliasi Arus Kas &amp; Sisa Anggaran (Sinkron Dashboard Scorecard):</td>
        </tr>
        <tr>
            <td colspan="3" style="font-size: 9pt;">Subtotal Anggaran Project ({{ strtoupper(($filterBudgetPhase ?? 'PLANNING') === 'realisasi' ? 'reporting' : ($filterBudgetPhase ?? 'PLANNING')) }}):</td>
            <td style="font-size: 9pt; font-weight: bold; text-align: right;">{{ $totalBudget }}</td>
            <td colspan="5"></td>
        </tr>
        @if(($unitHonors ?? 0) > 0)
        <tr>
            <td colspan="3" style="font-size: 9pt;">Honorarium Terpusat (Bina Prestasi &amp; Pendalaman Materi Non-Event):</td>
            <td style="font-size: 9pt; font-weight: bold; text-align: right;">{{ $unitHonors }}</td>
            <td colspan="5"></td>
        </tr>
        @endif
        @if(($totalCashIn ?? 0) > 0)
        <tr>
            <td colspan="3" style="font-size: 9pt;">Total Pengembalian Dana (Cash In):</td>
            <td style="font-size: 9pt; font-weight: bold; text-align: right; color: #16a34a;">{{ -$totalCashIn }}</td>
            <td colspan="5"></td>
        </tr>
        @endif
        @if(($totalDefisit ?? 0) > 0)
        <tr>
            <td colspan="3" style="font-size: 9pt;">Total Penggantian Defisit (LPJ):</td>
            <td style="font-size: 9pt; font-weight: bold; text-align: right; color: #dc2626;">{{ $totalDefisit }}</td>
            <td colspan="5"></td>
        </tr>
        @endif
        <tr>
            <td colspan="3" style="font-size: 9pt; font-weight: bold;">
                @if(($filterBudgetPhase ?? 'all') === 'preparation')
                    Preparation Bersih (Disbursed Net):
                @elseif(in_array(($filterBudgetPhase ?? 'all'), ['realisasi', 'reporting']))
                    Total Realisasi Bersih (Reporting Net):
                @else
                    Sisa Budget Tersedia:
                @endif
            </td>
            <td style="font-size: 9pt; font-weight: bold; text-align: right;">
                @if(($filterBudgetPhase ?? 'all') === 'preparation')
                    {{ $danaKeluarBersih ?? max(0, $totalBudget + ($unitHonors ?? 0) - ($totalCashIn ?? 0) + ($totalDefisit ?? 0)) }}
                @elseif(in_array(($filterBudgetPhase ?? 'all'), ['realisasi', 'reporting']))
                    {{ max(0, $totalBudget + ($unitHonors ?? 0)) }}
                @else
                    {{ $sisaBudgetTersedia ?? max(0, ($totalPlanningSemuaProject ?? $totalBudget) - ($danaKeluarBersih ?? 0)) }}
                @endif
            </td>
            <td colspan="5"></td>
        </tr>
        <tr>
            <td colspan="9" style="font-size: 8pt; font-style: italic; color: #64748b;">*Catatan: Honor narasumber, juri, dan pelatih kegiatan sudah melekat di dalam Subtotal Anggaran Project. Baris Honor Terpusat hanya mencatat pengajuan honor rutin non-event bulanan (SMP &amp; SMA) sesuai cakupan fase dan filter approval.</td>
        </tr>
        @endif
        <tr>
            <td colspan="9"></td>
        </tr>
        <tr>
            <td colspan="9" style="font-weight: bold; font-size: 10pt;">Keterangan Sumber &amp; Pengecualian Anggaran:</td>
        </tr>
        <tr>
            <td colspan="9" style="font-size: 9pt;">- Fase Budget: {{ strtoupper(($filterBudgetPhase ?? 'ALL / ACTIVE') === 'realisasi' ? 'reporting' : ($filterBudgetPhase ?? 'ALL / ACTIVE')) }}</td>
        </tr>
        <tr>
            <td colspan="9" style="font-size: 9pt; font-style: italic; color: #555555;">
                @if(($filterBudgetPhase ?? 'all') === 'all')
                    * Anggaran diambil dari data aktif saat ini (tabel anggaran_program_kerja)
                @elseif($filterBudgetPhase === 'design')
                    * Anggaran awal Design dari snapshot; event tanpa snapshot mengikuti aturan fase Design.
                @elseif($filterBudgetPhase === 'planning')
                    {{ ($strictPlanning ?? false) ? '* Planning dari proposal disetujui (Approved Planning aktif).' : '* Planning terkini sesuai filter aktif.' }}
                @elseif($filterBudgetPhase === 'preparation')
                    * Total Cash Diambil &amp; Pengajuan Non-Cash/Honor (Preparation): pencairan sesuai filter approval; honor selain ditolak Finance.
                    Cash Sudah Diambil (Non-Honor): {{ \App\Utils\Formater\FormatAngkaJadiMataUang::rupiah($recordedDisbursements['cash_taken']) }}.
                    Sudah Ditransfer (Catatan Finance, Non-Honor): {{ \App\Utils\Formater\FormatAngkaJadiMataUang::rupiah($recordedDisbursements['transfer_recorded']) }}.
                    Pembayaran operasional Approved Finance; transfer memakai tanggal pembayaran Finance tanpa syarat unggah bukti. Honor tetap pengajuan.
                @elseif(in_array($filterBudgetPhase, ['realisasi', 'reporting'], true))
                    * Reporting: realisasi LPJ dan total pengajuan honor sesuai filter Approved Reporting; honor bukan realisasi nota.
                @endif
            </td>
        </tr>
        <tr>
            <td colspan="9" style="font-size: 9pt;">- Sumber Bukan BOS: Menghitung sumber non-BOS, termasuk baris tanpa sumber dana, sesuai filter yang dipilih. Sumber di luar filter bernilai nol.</td>
        </tr>
        <tr>
            <td colspan="9" style="font-size: 9pt;">- Dana BOS: Menghitung baris anggaran bersumber dana dengan slug 'bos'.</td>
        </tr>
        <tr>
            <td colspan="9" style="font-size: 9pt;">- Filter sumber aktif: {{ $filterBudgetFilter === 'exclude_all' ? 'Bukan Dana BOS, Bukan Project Investasi' : $filterBudgetFilter }}. Sisa = maksimum nol dari Planning dikurangi Preparation bersih (Preparation - Cash In + Defisit, minimum nol); bukan saldo kas.</td>
        </tr>
        <tr>
            <td colspan="9" style="font-size: 9pt;">- Pengecualian: Project yang telah dihapus (deleted) tidak dihitung. @if(($filterInvestasi ?? 'all') === 'non-investasi') Project kategori investasi dikecualikan dari rekap ini. @endif</td>
        </tr>
    </tbody>
</table>
@if(isset($phaseBreakdown))
<table>
    <tr><th colspan="3">Komponen {{ $filterBudgetPhase === 'preparation' ? 'Preparation' : 'Reporting' }} sesuai filter</th><th>Nominal</th></tr>
    <tr><td colspan="9">Filter aktif: {{ $tahunAjaran }} / {{ $selectedOrganizationLabel }} / {{ $selectedBudgetSourceLabel }} / status project {{ $filterStatus === 'all' ? 'Semua status' : $statusApproval[$filterStatus] }} / Approved Preparation {{ $approvedPreparation ? 'aktif' : 'nonaktif' }} / Approved Reporting {{ $approvedReporting ? 'aktif' : 'nonaktif' }} / project beranggaran saja {{ $filterOnlyBudgeted === '1' ? 'aktif' : 'nonaktif' }} / selisih saja {{ $selisihBudget ? 'aktif' : 'nonaktif' }}</td></tr>
    @foreach(['cash'=>'Cash sudah diambil', 'non_cash'=>'Pengajuan non-Cash (bukan total sudah ditransfer)', 'lpj'=>'Realisasi nota LPJ', 'event_honor'=>'Pengajuan honor event', 'ekskur'=>'Honor ekstrakurikuler setelah resolusi transport', 'central_honor'=>'Honor terpusat Bina Prestasi & PM', 'total'=>'Total sebelum rekonsiliasi Cash In/Defisit'] as $key=>$label)
        @if(array_key_exists($key,$phaseBreakdown))
        <tr><td colspan="3">{{ $label }}</td><td data-type="n" style="mso-number-format: '#,##0.##';">{{ $phaseBreakdown[$key] }}</td></tr>
        @endif
    @endforeach
    <tr><td colspan="9">Samakan tahun, unit, sumber, status project dan approval frekuensi saat membandingkan menu. Honor bukan nota LPJ; pengajuan non-Cash belum tentu sudah dibayar.</td></tr>
</table>
@endif
@if(isset($budgetReconciliation))
@if(isset($budgetReconciliation['planning_excluded']))
<table>
    <tr><th>Planning berjalan tidak menghitung event Non Active</th><th>Nominal riwayat (tidak termasuk Planning)</th></tr>
    <tr><td>Anggaran {{ $budgetReconciliation['planning_excluded']['event_count'] }} event nonaktif</td><td>{{ $budgetReconciliation['planning_excluded']['total'] }}</td></tr>
    <tr><td>Total sebelum pengecualian event nonaktif</td><td>{{ $budgetReconciliation['planning']['total'] + $budgetReconciliation['planning_excluded']['total'] }}</td></tr>
    @foreach($budgetReconciliation['planning_excluded']['events'] as $event)
    <tr><td>Event #{{ $event['event_id'] }} - {{ $event['name'] }}; baris anggaran {{ implode(', ', $event['budget_line_ids']) }}</td><td>{{ $event['amount'] }}</td></tr>
    @endforeach
    <tr><td colspan="2">Samakan approval project, tahun, unit, sumber dana/investasi, pencarian dan Approved Planning ketika membandingkan angka antarhalaman. Riwayat nonaktif tidak masuk Planning berjalan.</td></tr>
</table>
@endif

<table>
    <thead><tr><th>Rekonsiliasi sesuai filter</th><th>Design</th><th>Planning</th><th>Approved Planning</th></tr></thead>
    <tbody>
        @foreach(['non_investasi' => 'Non-investasi', 'investasi' => 'Investasi'] as $category => $categoryLabel)
            @foreach(['spp' => 'SPP (non-BOS)', 'bos' => 'BOS'] as $source => $sourceLabel)
                <tr><td>{{ $categoryLabel }} / {{ $sourceLabel }}</td><td style="mso-number-format: '#,##0.##';">{{ $budgetReconciliation['design'][$category][$source] }}</td><td style="mso-number-format: '#,##0.##';">{{ $budgetReconciliation['planning'][$category][$source] }}</td><td style="mso-number-format: '#,##0.##';">{{ $budgetReconciliation['approved_planning'][$category][$source] }}</td></tr>
            @endforeach
        @endforeach
        <tr><td>Total empat bagian</td><td>{{ $budgetReconciliation['design']['total'] }}</td><td>{{ $budgetReconciliation['planning']['total'] }}</td><td>{{ $budgetReconciliation['approved_planning']['total'] }}</td></tr>
        <tr><td colspan="9">SPP = seluruh non-BOS, termasuk sumber belum diisi. BOS pada investasi dihitung satu kali. Design berasal dari snapshot per sumber BOS/non-BOS atau pos Design aktif bila sumber itu belum disnapshot; Planning berasal dari anggaran terkini.</td></tr>
    </tbody>
</table>
@endif
