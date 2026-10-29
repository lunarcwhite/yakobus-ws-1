@if(isset($recapDetails))
<style>
    .recap-project-table { --recap-event:#e2e8f0; --recap-scope:#f1f5f9; --recap-text:#172033; }
    .recap-project-table .recap-event { background:#e2e8f0; font-weight:bold; }
    .recap-project-table .recap-frequency { background:#f1f5f9; font-weight:bold; }
    .recap-project-table .recap-child-label { white-space:normal; overflow-wrap:anywhere; }
    .recap-project-table .recap-amount { text-align:right; white-space:nowrap; font-variant-numeric:tabular-nums; }
    .recap-project-table tr { page-break-inside:avoid; }
    @if(!($forPdf ?? false))
    @media screen {
        .dark .recap-project-table { --recap-event:#334155; --recap-scope:#1f2937; --recap-text:#f1f5f9; }
        .recap-project-table .recap-event { background:var(--recap-event); color:var(--recap-text); }
        .recap-project-table .recap-frequency { background:var(--recap-scope); color:var(--recap-text); }
    }
    @endif
</style>
<p>Rincian {{ \App\Services\Budget\RekapBudgetDetails::LEVELS[$detailLevel] }} tampil di bawah setiap Project dalam tabel yang sama. Baris Project, Event, dan Frekuensi merupakan subtotal bertingkat; jangan dijumlahkan kembali sebagai transaksi. Pembagian sumber dana tersedia pada baris Project.</p>
@if(in_array($filterBudgetPhase,['design','planning'],true))
<p>RAB berada pada tingkat event; nominal tidak dibagi atau dikalikan dengan jumlah frekuensi.</p>
@endif
@if($recapDetails['projects']->isEmpty())
<p>Tidak ada project pada filter aktif.</p>
@endif
@endif
