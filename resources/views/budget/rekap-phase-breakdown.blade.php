@if(isset($phaseBreakdown))
<section class="rekap-phase-breakdown">
    <style>
        .rekap-phase-breakdown { color:#172033; background:#fff; border:1px solid #cbd5e1; padding:14px; margin:16px 0; }
        .rekap-phase-breakdown h3 { margin:0 0 8px; font-size:inherit; }
        .rekap-phase-breakdown p { margin:8px 0; line-height:1.5; }
        .rekap-phase-breakdown table { width:100%; border-collapse:collapse; }
        .rekap-phase-breakdown th,.rekap-phase-breakdown td { padding:6px; border-bottom:1px solid #cbd5e1; text-align:left; }
        .rekap-phase-breakdown .amount { text-align:right; white-space:nowrap; font-variant-numeric:tabular-nums; }
        @if(!($forPdf ?? false))
        .rekap-phase-breakdown { --rekap-bg:#fff; --rekap-text:#172033; --rekap-border:#cbd5e1; background:var(--rekap-bg); color:var(--rekap-text); border-color:var(--rekap-border); }
        .dark .rekap-phase-breakdown { --rekap-bg:#111827; --rekap-text:#f1f5f9; --rekap-border:#475569; }
        .rekap-phase-breakdown th,.rekap-phase-breakdown td { border-color:var(--rekap-border); }
        @endif
    </style>
    <h3>Komponen {{ $filterBudgetPhase === 'preparation' ? 'Preparation' : 'Reporting' }} sesuai filter</h3>
    <p>Filter aktif: {{ $tahunAjaran }} · {{ $selectedOrganizationLabel }} · {{ $selectedBudgetSourceLabel }} · Status project: {{ $filterStatus === 'all' ? 'Semua status' : $statusApproval[$filterStatus] }}.
        @if($filterBudgetPhase === 'preparation')
            Approved Preparation {{ $approvedPreparation ? 'aktif' : 'nonaktif' }}. Cash mengikuti pengambilan; non-Cash mengikuti pengajuan, termasuk yang belum dibayar.
        @else
            Approved Reporting {{ $approvedReporting ? 'aktif' : 'nonaktif' }}. LPJ mengikuti status frekuensi; honor mengikuti approval pengajuan honor.
        @endif
    </p>
    <p>Project beranggaran saja: {{ $filterOnlyBudgeted === '1' ? 'aktif' : 'nonaktif' }}. Selisih Design/Planning saja: {{ $selisihBudget ? 'aktif' : 'nonaktif' }}.</p>
    <table class="table-readable-headings">
        <thead><tr><th>Komponen</th><th class="amount">Nominal</th></tr></thead>
        <tbody>
        @foreach(['cash'=>'Cash sudah diambil', 'non_cash'=>'Pengajuan non-Cash (bukan total sudah ditransfer)', 'lpj'=>'Realisasi nota LPJ', 'event_honor'=>'Pengajuan honor event', 'ekskur'=>'Honor ekstrakurikuler setelah resolusi transport', 'central_honor'=>'Honor terpusat Bina Prestasi & PM'] as $key=>$label)
            @if(array_key_exists($key,$phaseBreakdown))
            <tr><td class="table-readable-text">{{ $label }}</td><td class="amount">{{ \App\Utils\Formater\FormatAngkaJadiMataUang::rupiah($phaseBreakdown[$key]) }}</td></tr>
            @endif
        @endforeach
        <tr><th>Total sebelum rekonsiliasi Cash In/Defisit</th><th class="amount">{{ \App\Utils\Formater\FormatAngkaJadiMataUang::rupiah($phaseBreakdown['total']) }}</th></tr>
        </tbody>
    </table>
    <p>Bandingkan realisasi nota dengan Approval LPJ pada frekuensi/status yang sama. Honor terpisah dari nota LPJ. Cash In dan Defisit ditampilkan pada rekonsiliasi arus kas.</p>
</section>
@endif
