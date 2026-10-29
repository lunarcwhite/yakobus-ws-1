<div class="monitoring-phase-details">
    <style>
        .monitoring-phase-details { --phase-bg:#fff; --phase-soft:#f1f5f9; --phase-text:#172033; --phase-border:#cbd5e1; color:var(--phase-text); }
        .dark .monitoring-phase-details { --phase-bg:#111827; --phase-soft:#1f2937; --phase-text:#f1f5f9; --phase-border:#475569; }
        .monitoring-phase-details .phase-heading { display:flex; flex-wrap:wrap; align-items:start; justify-content:space-between; gap:1rem; margin-bottom:1rem; }
        .monitoring-phase-details h3 { font-weight:600; margin:1.25rem 0 .5rem; }
        .monitoring-phase-details p { margin:.5rem 0; line-height:1.6; }
        .monitoring-phase-details details { border:1px solid var(--phase-border); padding:.6rem; border-radius:.5rem; background:var(--phase-bg); }
        .monitoring-phase-details summary { cursor:pointer; font-weight:600; }
        .monitoring-phase-details .phase-downloads { display:flex; flex-wrap:wrap; gap:1rem; padding-top:.75rem; }
        .monitoring-phase-details a { text-decoration:underline; }
        .monitoring-phase-details .budget-phase-table-scroll { max-width:100%; overflow-x:auto; border:1px solid var(--phase-border); border-radius:.5rem; }
        .monitoring-phase-details table { width:100%; border-collapse:collapse; background:var(--phase-bg); }
        .monitoring-phase-details th, .monitoring-phase-details td { padding:.75rem; vertical-align:top; text-align:left; border-bottom:1px solid var(--phase-border); overflow-wrap:anywhere; }
        .monitoring-phase-details th { background:var(--phase-soft); white-space:normal; }
        .monitoring-phase-details .budget-phase-money { text-align:right; white-space:nowrap; font-variant-numeric:tabular-nums; }
        .monitoring-phase-details .budget-phase-total { margin-top:1rem; border:1px solid var(--phase-border); }
    </style>
    <div class="phase-heading">
        <div><strong>{{ $data['event']->nama_kegiatan }}</strong><p>Fase {{ ucfirst($data['phase']) }} · Total mengikuti filter Monitoring Budget.</p></div>
        <details><summary>Ekspor / Cetak</summary><div class="phase-downloads">
            @foreach (['pdf' => 'Cetak PDF', 'excel' => 'Export Excel'] as $format => $label)
                <a href="{{ route('budget.event.details.export', [...$data['filters'], 'record' => $data['event']->id, 'phase' => $data['phase'], 'format' => $format]) }}" target="_blank" rel="noopener">{{ $label }}</a>
            @endforeach
        </div></details>
    </div>
    @include('budget.event-phase-scope')
    @include('budget.event-phase-rows')
    @include('budget.event-phase-reconciliation')
</div>
