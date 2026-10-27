<div class="budget-reconciliation">
    <style>
        .budget-reconciliation { --br-bg: #fff; --br-text: #334155; --br-border: #e2e8f0; color: var(--br-text); font-size: 12px; }
        .dark .budget-reconciliation { --br-bg: #18181b; --br-text: #e2e8f0; --br-border: #3f3f46; }
        .budget-reconciliation .br-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 12px; margin: 8px 0; }
        .budget-reconciliation .br-panel { background: var(--br-bg); border: 1px solid var(--br-border); border-radius: 8px; padding: 12px; overflow-x: auto; }
        .budget-reconciliation table { width: 100%; border-collapse: collapse; font-size: 12px; }
        .budget-reconciliation th, .budget-reconciliation td { padding: 6px; border-bottom: 1px solid var(--br-border); text-align: right; white-space: nowrap; }
        .budget-reconciliation th:first-child, .budget-reconciliation td:first-child { text-align: left; }
        .budget-reconciliation .planning-inactive-note { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px; padding: 12px 16px; margin: 12px 0; border: 1px solid var(--br-border); border-radius: 8px; background: var(--br-bg); color: var(--br-text); overflow-wrap: anywhere; }
        .budget-reconciliation .planning-inactive-note-main { flex: 1 1 320px; }
        .budget-reconciliation .planning-inactive-note-metric { font-variant-numeric: tabular-nums; border-left: 1px solid var(--br-border); padding-left: 16px; }
        .budget-reconciliation .planning-inactive-note-caption { opacity: .85; }
        .budget-reconciliation .planning-inactive-note-metric strong { display: block; font-size: 16px; }
        .budget-reconciliation .planning-inactive-note summary { cursor: pointer; font-weight: 600; }
        .budget-reconciliation p { margin: 5px 0; line-height: 1.5; }
    </style>
    <p>{{ $scope }}</p>
    <div class="br-grid">
        @foreach(['design' => 'Design', 'planning' => 'Planning', 'approved_planning' => 'Approved Planning'] as $phase => $label)
            <div class="br-panel">
                <strong>Total {{ $label }}: {{ \App\Utils\Formater\FormatAngkaJadiMataUang::rupiah($summary[$phase]['total']) }}</strong>

                <table>
                    <thead><tr><th>Project</th><th>SPP (non-BOS)</th><th>BOS</th></tr></thead>
                    <tbody>
                        @foreach(['non_investasi' => 'Non-investasi', 'investasi' => 'Investasi'] as $category => $name)
                            <tr><td>{{ $name }}</td><td>{{ \App\Utils\Formater\FormatAngkaJadiMataUang::rupiah($summary[$phase][$category]['spp']) }}</td><td>{{ \App\Utils\Formater\FormatAngkaJadiMataUang::rupiah($summary[$phase][$category]['bos']) }}</td></tr>
                        @endforeach
                    </tbody>
                </table>
                @if($summary[$phase]['display_rounding'] != 0)
                    <p>Selisih pembulatan tampilan: {{ \App\Utils\Formater\FormatAngkaJadiMataUang::rupiah($summary[$phase]['display_rounding']) }}. Total dihitung dari nilai asli.</p>
                @endif
            </div>
        @endforeach
    </div>
    @include('filament.widgets.anggaran.planning-inactive-note', ['summary' => $summary])
    <p>SPP = seluruh non-BOS, termasuk sumber yang belum diisi. Total = empat sel; BOS pada project investasi dihitung satu kali.</p>
    <p>Design: snapshot anggaran awal per sumber BOS/non-BOS; jika sumber itu belum memiliki snapshot, memakai pos Design aktif. Planning: anggaran terkini{{ ($strictPlanning ?? false) ? ', hanya proposal disetujui' : '' }}. Approved Planning: bagian Planning dengan proposal disetujui, mengikuti kriteria toggle dashboard. Pos tambahan Planning tidak masuk Design.</p>
</div>
