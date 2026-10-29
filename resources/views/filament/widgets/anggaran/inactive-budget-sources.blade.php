<div class="inactive-budget-sources">
    <style>
        .inactive-budget-sources { --ibs-bg: #fff; --ibs-text: #334155; --ibs-border: #e2e8f0; --ibs-head: #f1f5f9; color: var(--ibs-text); min-width: 0; }
        .dark .inactive-budget-sources { --ibs-bg: #18181b; --ibs-text: #e2e8f0; --ibs-border: #3f3f46; --ibs-head: #27272a; }
        .inactive-budget-sources h3 { font-size: 1.1rem; font-weight: 600; }
        .inactive-budget-sources p { margin: .5rem 0 1rem; line-height: 1.6; }
        .inactive-budget-sources-scroll { max-width: 100%; overflow-x: auto; border: 1px solid var(--ibs-border); border-radius: .5rem; }
        .inactive-budget-sources table { width: 100%; min-width: 42rem; border-collapse: collapse; }
        .inactive-budget-sources th, .inactive-budget-sources td { padding: .75rem; text-align: left; border-bottom: 1px solid var(--ibs-border); vertical-align: top; }
        .inactive-budget-sources th { background: var(--ibs-head); }
        .inactive-budget-sources .ibs-money { white-space: nowrap; text-align: right; font-variant-numeric: tabular-nums; }
    </style>
    <h3>{{ $event['name'] }} · Event #{{ $event['event_id'] }}</h3>
    <p>{{ $event['project'] }} · {{ $event['unit'] }}. Anggaran ini tetap tersimpan sebagai riwayat dan tidak masuk Planning berjalan.</p>
    <div class="inactive-budget-sources-scroll"><table class="table-readable-headings">
        <thead><tr><th>Baris Anggaran</th><th>Item / Keterangan</th><th>Sumber Dana</th><th>Nominal Tersimpan</th></tr></thead>
        <tbody>@foreach($lines as $line)<tr><td>#{{ $line->id }}</td><td class="table-readable-text">{{ $line->itemAnggaran?->nama_item_anggaran }}<br>{{ $line->keterangan }}</td><td>{{ $line->sumberDana?->sumber_dana ?? 'Belum diisi' }}</td><td class="ibs-money">{{ \App\Utils\Formater\FormatAngkaJadiMataUang::rupiah($line->total_budget_line) }}</td></tr>@endforeach</tbody>
        <tfoot><tr><th colspan="3">Total riwayat nonaktif</th><th class="ibs-money">{{ \App\Utils\Formater\FormatAngkaJadiMataUang::rupiah($event['amount']) }}</th></tr></tfoot>
    </table></div>
</div>
