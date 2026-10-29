@if(isset($budgetReconciliation))
    @include('filament.widgets.anggaran.planning-inactive-note', ['summary' => $budgetReconciliation, 'printMode' => true])
    <div style="margin: 12px 0; color: #1e293b; font-size: 8pt; page-break-inside: avoid;">
        <strong>Rekonsiliasi Design / Planning sesuai filter cetak</strong>
        <table style="width: 100%; border-collapse: collapse; margin-top: 5px;">
            <thead><tr><th style="text-align: left;">Bagian anggaran</th><th>Design</th><th>Planning</th><th>Approved Planning</th></tr></thead>
            <tbody>
                @foreach(['non_investasi' => 'Non-investasi', 'investasi' => 'Investasi'] as $category => $categoryLabel)
                    @foreach(['spp' => 'SPP (non-BOS)', 'bos' => 'BOS'] as $source => $sourceLabel)
                        <tr><td>{{ $categoryLabel }} / {{ $sourceLabel }}</td><td style="text-align: right;">{{ \App\Utils\Formater\FormatAngkaJadiMataUang::rupiah($budgetReconciliation['design'][$category][$source]) }}</td><td style="text-align: right;">{{ \App\Utils\Formater\FormatAngkaJadiMataUang::rupiah($budgetReconciliation['planning'][$category][$source]) }}</td><td style="text-align: right;">{{ \App\Utils\Formater\FormatAngkaJadiMataUang::rupiah($budgetReconciliation['approved_planning'][$category][$source]) }}</td></tr>
                    @endforeach
                @endforeach
                <tr><th>Total empat bagian</th><th>{{ \App\Utils\Formater\FormatAngkaJadiMataUang::rupiah($budgetReconciliation['design']['total']) }}</th><th>{{ \App\Utils\Formater\FormatAngkaJadiMataUang::rupiah($budgetReconciliation['planning']['total']) }}</th><th>{{ \App\Utils\Formater\FormatAngkaJadiMataUang::rupiah($budgetReconciliation['approved_planning']['total']) }}</th></tr>
            </tbody>
        </table>
        @foreach(['design' => 'Design', 'planning' => 'Planning', 'approved_planning' => 'Approved Planning'] as $phase => $label)
            @if($budgetReconciliation[$phase]['display_rounding'] != 0)
                <p>Selisih pembulatan tampilan {{ $label }}: {{ \App\Utils\Formater\FormatAngkaJadiMataUang::rupiah($budgetReconciliation[$phase]['display_rounding']) }}. Total memakai nilai asli.</p>
            @endif
        @endforeach
        <p>SPP = seluruh non-BOS, termasuk sumber belum diisi. BOS pada investasi dihitung satu kali. Design memakai snapshot awal per sumber BOS/non-BOS (pos Design aktif bila sumber itu belum disnapshot); Planning memakai anggaran aktif{{ ($strictPlanning ?? false) ? ' dari proposal disetujui' : '' }}.</p>
    </div>
@endif
