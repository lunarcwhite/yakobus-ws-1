@php
    $request = $getRecord();
    $service = app(\App\Services\Event\PengajuanEventTambahanService::class);
    $current = $service->input($request);
    $rejection = $request->latestRejection();
@endphp
<div class="event-addition">
    <style>
        .event-addition { --ea-bg:#fff; --ea-text:#172033; --ea-muted:#64748b; --ea-border:#e2e8f0; --ea-soft:#f8fafc; --ea-badge:#e0efff; --ea-accent:#1d4ed8; color:var(--ea-text); display:grid; gap:1.5rem; min-width:0; }
        .dark .event-addition { --ea-bg:#18212f; --ea-text:#f1f5f9; --ea-muted:#b0bdd0; --ea-border:#38465b; --ea-soft:#202d40; --ea-badge:#233d60; --ea-accent:#93c5fd; }
        .event-addition section,.event-addition details { background:var(--ea-bg); border:1px solid var(--ea-border); padding:1.5rem; border-radius:.85rem; min-width:0; }
        .event-addition .ea-heading { display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:.75rem; margin-bottom:1.25rem; }
        .event-addition .ea-badge { display:inline-block; background:var(--ea-badge); color:var(--ea-accent); padding:.35rem .75rem; border-radius:1rem; font-weight:600; }
        .event-addition .ea-status { background:var(--ea-status-bg); color:var(--ea-status-text); }
        .event-addition .ea-status[data-color="gray"] { --ea-status-bg:#f1f5f9; --ea-status-text:#475569; }
        .event-addition .ea-status[data-color="warning"] { --ea-status-bg:#fef3c7; --ea-status-text:#92400e; }
        .event-addition .ea-status[data-color="danger"] { --ea-status-bg:#ffe4e6; --ea-status-text:#9f1239; }
        .event-addition .ea-status[data-color="success"] { --ea-status-bg:#dcfce7; --ea-status-text:#166534; }
        .dark .event-addition .ea-status[data-color="gray"] { --ea-status-bg:#334155; --ea-status-text:#e2e8f0; }
        .dark .event-addition .ea-status[data-color="warning"] { --ea-status-bg:#493311; --ea-status-text:#fde68a; }
        .dark .event-addition .ea-status[data-color="danger"] { --ea-status-bg:#4c1828; --ea-status-text:#fecdd3; }
        .dark .event-addition .ea-status[data-color="success"] { --ea-status-bg:#153c2a; --ea-status-text:#bbf7d0; }
        .event-addition .ea-meta,.event-addition .ea-grid { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:1rem 2rem; }
        .event-addition .ea-meta { grid-template-columns:repeat(3,minmax(0,1fr)); margin:0 0 1.25rem; }
        .event-addition dl { margin:0; }
        .event-addition dt,.event-addition .ea-muted { color:var(--ea-muted); }
        .event-addition dt { margin-bottom:.3rem; font-weight:500; }
        .event-addition dd { margin:0; white-space:pre-wrap; overflow-wrap:anywhere; font-weight:500; }
        .event-addition .ea-note { background:var(--ea-soft); border-left:3px solid var(--ea-accent); padding:.85rem 1rem; border-radius:.4rem; line-height:1.6; }
        .event-addition .ea-snapshot { display:grid; gap:1.5rem; margin-top:1.5rem; }
        .event-addition .ea-block { border-top:1px solid var(--ea-border); padding-top:1.25rem; min-width:0; }
        .event-addition h3,.event-addition h4 { font-weight:650; margin:0 0 1rem; }
        .event-addition .ea-event-name { font-size:1.125rem; margin-bottom:.75rem; overflow-wrap:anywhere; }
        .event-addition .ea-reason { white-space:pre-wrap; overflow-wrap:anywhere; line-height:1.7; margin-top:.35rem; }
        .event-addition .ea-scroll { overflow-x:auto; max-width:100%; border:1px solid var(--ea-border); border-radius:.6rem; }
        .event-addition table { border-collapse:collapse; width:100%; min-width:740px; }
        .event-addition th,.event-addition td { text-align:left; padding:.9rem 1rem; border-bottom:1px solid var(--ea-border); vertical-align:top; line-height:1.6; }
        .event-addition th { background:var(--ea-soft); font-weight:600; }
        .event-addition tbody tr:last-child td { border-bottom:0; }
        .event-addition .ea-money { text-align:right; white-space:nowrap; font-variant-numeric:tabular-nums; }
        .event-addition .ea-item { min-width:210px; }
        .event-addition .ea-calculation { min-width:130px; }
        .event-addition .ea-calculation span { display:block; }
        .event-addition .ea-total { display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:1rem; padding:1.1rem 1.25rem; background:var(--ea-soft); border:1px solid var(--ea-border); border-radius:.6rem; margin-top:1rem; }
        .event-addition .ea-total strong { font-size:1.2rem; color:var(--ea-accent); font-variant-numeric:tabular-nums; }
        .event-addition .ea-participants { display:grid; gap:.6rem; list-style:none; padding:0; margin:0; }
        .event-addition .ea-participants li { display:flex; justify-content:space-between; gap:1rem; padding:.85rem 1rem; background:var(--ea-soft); border-radius:.5rem; }
        .event-addition summary { cursor:pointer; font-weight:600; line-height:1.7; }
        .event-addition details + details { margin-top:.75rem; }
        .event-addition .ea-history-note { margin-top:.75rem; white-space:pre-wrap; }
        @media(max-width:760px) { .event-addition .ea-meta,.event-addition .ea-grid { grid-template-columns:1fr; } .event-addition section,.event-addition details { padding:1rem; } }
        .event-addition .ea-rejection { --ea-reject-bg:#fff1f2; --ea-reject-text:#9f1239; --ea-reject-border:#fda4af; padding:1rem 1.25rem; margin-top:1.25rem; background:var(--ea-reject-bg); color:var(--ea-reject-text); border:1px solid var(--ea-reject-border); border-radius:.6rem; line-height:1.7; }
        .dark .event-addition .ea-rejection { --ea-reject-bg:#3b1320; --ea-reject-text:#fecdd3; --ea-reject-border:#9f1239; }
    </style>
    <section>
        <div class="ea-heading">
            <span class="ea-badge">Event Tambahan</span>
            <span class="ea-badge ea-status" data-color="{{ $request->status->color() }}">{{ $request->status->label() }}</span>
        </div>
        <dl class="ea-meta">
            <div><dt>Project</dt><dd>{{ $request->programKerja?->nama_program_kerja }}</dd></div>
            <div><dt>Unit</dt><dd>{{ $request->programKerja?->organization?->nama_organization }}</dd></div>
            <div><dt>Pengaju · Versi {{ $request->version }}</dt><dd>{{ $request->pengaju?->name }}</dd></div>
        </dl>
        <p class="ea-note">Persetujuan ini mengizinkan penambahan event. Proposal event tetap diproses terpisah.</p>
        @if ($rejection !== null)
            <div class="ea-rejection" role="note">
                <strong>Alasan penolakan</strong>
                <p class="ea-muted">{{ $request->status->label() }} · {{ $rejection->actor?->name }} · {{ $rejection->created_at->translatedFormat('d F Y H:i') }}</p>
                <p class="ea-reason">{{ $rejection->catatan }}</p>
                <p>Perbaiki rincian melalui Ubah / Ajukan, lalu ajukan kembali ke Kepala Unit.</p>
            </div>
        @endif
        @include('filament.event-tambahan-snapshot', ['snapshot' => $current])
    </section>
    <section>
        <h3>Riwayat pengajuan dan keputusan</h3>
        @foreach($request->riwayat()->with('actor')->orderByDesc('id')->get() as $history)
            <details>
                <summary>{{ $history->created_at->format('d M Y H:i') }} · {{ $history->actor?->name }} · {{ str_replace('_', ' ', $history->aksi) }} · Versi {{ $history->version }}</summary>
                <p class="ea-history-note">{{ $history->catatan }}</p>
                <p><span class="ea-badge ea-status" data-color="{{ \App\Enums\StatusPengajuanEventTambahan::from($history->status_sesudah)->color() }}">{{ \App\Enums\StatusPengajuanEventTambahan::from($history->status_sesudah)->label() }}</span></p>
                @include('filament.event-tambahan-snapshot', ['snapshot' => $history->snapshot])
            </details>
        @endforeach
    </section>
</div>
