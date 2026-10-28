@if(isset($recapDetails))
<section class="recap-hierarchy">
    <style>
        .recap-hierarchy { margin:20px 0; color:#172033; background:#fff; }
        .recap-hierarchy h2,.recap-hierarchy h3 { margin:14px 0 8px; font-size:inherit; }
        .recap-hierarchy .hierarchy-project-title { margin:0; }
        .recap-hierarchy p { margin:8px 0; line-height:1.5; }
        .recap-hierarchy .hierarchy-project { margin:18px 0; }
        .recap-hierarchy table { width:100%; border-collapse:collapse; }
        .recap-hierarchy th,.recap-hierarchy td { border:1px solid #cbd5e1; padding:8px; text-align:left; vertical-align:top; overflow-wrap:anywhere; white-space:normal; }
        .recap-hierarchy thead { display:table-header-group; }
        .recap-hierarchy .hierarchy-event { background:#e2e8f0; }
        .recap-hierarchy .hierarchy-scope { background:#f1f5f9; }
        .recap-hierarchy .hierarchy-money { text-align:right; white-space:nowrap; font-variant-numeric:tabular-nums; }
        .recap-hierarchy tr { page-break-inside:avoid; }
        @if(!($forPdf ?? false))
        .recap-hierarchy { --hierarchy-bg:#fff; --hierarchy-text:#172033; --hierarchy-border:#cbd5e1; --hierarchy-event:#e2e8f0; --hierarchy-scope:#f1f5f9; color:var(--hierarchy-text); background:var(--hierarchy-bg); }
        .dark .recap-hierarchy { --hierarchy-bg:#111827; --hierarchy-text:#f1f5f9; --hierarchy-border:#475569; --hierarchy-event:#334155; --hierarchy-scope:#1f2937; }
        .recap-hierarchy th,.recap-hierarchy td { border-color:var(--hierarchy-border); }
        .recap-hierarchy .hierarchy-event { background:var(--hierarchy-event); }
        .recap-hierarchy .hierarchy-scope { background:var(--hierarchy-scope); }
        .recap-hierarchy .hierarchy-scroll { max-width:100%; overflow-x:auto; }
        @endif
    </style>
    <h2>Rincian {{ \App\Services\Budget\RekapBudgetDetails::LEVELS[$detailLevel] }} — {{ ucfirst($filterBudgetPhase === 'realisasi' ? 'reporting' : $filterBudgetPhase) }}</h2>
    <p>{{ $tahunAjaran }} · {{ $selectedOrganizationLabel }} · {{ $selectedBudgetSourceLabel }}. Rincian mengikuti seluruh filter ringkasan project. Perubahan tingkat rincian tidak mengubah total.</p>
    <p>Baris event dan subtotal adalah ringkasan bertingkat, bukan transaksi tambahan.</p>
    @if(in_array($filterBudgetPhase,['design','planning'],true))
    <p>RAB berada pada tingkat event; nominal tidak dibagi atau dikalikan dengan jumlah frekuensi.</p>
    @else
    <p>Cash mengikuti pengambilan; non-Cash mengikuti pengajuan. Honor bulanan/tingkat project tidak dibagikan ke tanggal frekuensi. Cash In dan Defisit tetap pada rekonsiliasi terpisah.</p>
    @endif
    @forelse($recapDetails['projects'] as $project)
    <div class="hierarchy-project">
        <div class="hierarchy-scroll"><table class="table-readable-headings">
            <thead><tr><th><h3 class="hierarchy-project-title">Project #{{ $project['id'] }} — {{ $project['name'] }} · {{ $project['unit'] }}</h3><div>Jenis / referensi transaksi</div></th><th>Status</th><th class="hierarchy-money">Nominal sesuai filter</th></tr></thead>
            <tbody>
            @forelse($project['events'] as $event)
                <tr class="hierarchy-event"><th colspan="2">Project #{{ $project['id'] }} / Event #{{ $event['id'] }} — {{ $event['name'] }}</th><th class="hierarchy-money">{{ \App\Utils\Formater\FormatAngkaJadiMataUang::rupiah($event['total']) }}</th></tr>
                @if($detailLevel === 'frequency')
                    @if(in_array($filterBudgetPhase,['design','planning'],true))
                        <tr><td colspan="3">RAB tingkat event; nominal tidak dibagi atau dikalikan dengan jumlah frekuensi.</td></tr>
                    @else
                        @forelse($event['groups'] as $group)
                            <tr class="hierarchy-scope"><th colspan="3">Project #{{ $project['id'] }} / {{ $group['scope'] }}</th></tr>
                            @foreach($group['rows'] as $row)
                                <tr><td class="table-readable-text">{{ $row['kind'] }}<br>Project #{{ $project['id'] }} / Event #{{ $event['id'] }} / {{ $row['reference'] }}</td><td>{{ $row['status'] }}</td><td class="hierarchy-money">{{ \App\Utils\Formater\FormatAngkaJadiMataUang::rupiah($row['amount']) }}</td></tr>
                            @endforeach
                            <tr><th colspan="2">Subtotal Project #{{ $project['id'] }} / {{ $group['scope'] }}</th><th class="hierarchy-money">{{ \App\Utils\Formater\FormatAngkaJadiMataUang::rupiah($group['total']) }}</th></tr>
                        @empty
                            <tr><td colspan="3">Belum ada transaksi pada filter aktif.</td></tr>
                        @endforelse
                    @endif
                @endif
            @empty
                <tr><td colspan="3">Tidak ada event pada filter aktif.</td></tr>
            @endforelse
            @if($project['project_honor'] != 0)
                <tr><td colspan="2">Project #{{ $project['id'] }} / Honor ekskur tingkat project — di luar frekuensi event</td><td class="hierarchy-money">{{ \App\Utils\Formater\FormatAngkaJadiMataUang::rupiah($project['project_honor']) }}</td></tr>
            @endif
            <tr><th colspan="2">Subtotal Project #{{ $project['id'] }}</th><th class="hierarchy-money">{{ \App\Utils\Formater\FormatAngkaJadiMataUang::rupiah($project['total']) }}</th></tr>
            </tbody>
        </table></div>
    </div>
    @empty
        <p>Tidak ada project pada filter aktif.</p>
    @endforelse
    @if($recapDetails['central']->isNotEmpty())
        <h3>Honor terpusat — di luar project/event</h3>
        <div class="hierarchy-scroll"><table class="table-readable-headings"><thead><tr><th>Periode / sumber</th><th class="hierarchy-money">Nominal</th></tr></thead><tbody>
            @foreach($recapDetails['central'] as $row)
                <tr><td>{{ $row['scope'] }}</td><td class="hierarchy-money">{{ \App\Utils\Formater\FormatAngkaJadiMataUang::rupiah($row['amount']) }}</td></tr>
            @endforeach
        </tbody></table></div>
    @endif
    <p><strong>Grand total rincian: {{ \App\Utils\Formater\FormatAngkaJadiMataUang::rupiah($recapDetails['total']) }}</strong> — sama dengan total fase sebelum rekonsiliasi Cash In/Defisit.</p>
</section>
@endif
