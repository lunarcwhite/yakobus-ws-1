@php
    $request = $getRecord();
    $service = app(\App\Services\Event\PengajuanEventTambahanService::class);
    $current = $service->input($request);
@endphp
<div class="event-addition">
    <style>
        .event-addition { --ea-bg:#fff; --ea-text:#172033; --ea-border:#d7dce3; --ea-badge:#e0efff; color:var(--ea-text); display:grid; gap:1rem; }
        .dark .event-addition { --ea-bg:#18212f; --ea-text:#f1f5f9; --ea-border:#465267; --ea-badge:#233d60; }
        .event-addition section,.event-addition details { background:var(--ea-bg); border:1px solid var(--ea-border); padding:1rem; border-radius:.6rem; }
        .event-addition .ea-badge { display:inline-block; background:var(--ea-badge); padding:.3rem .6rem; border-radius:1rem; }
        .event-addition dl { display:grid; grid-template-columns:repeat(auto-fit,minmax(220px,1fr)); gap:.8rem; margin:1rem 0; }
        .event-addition dt { font-weight:600; } .event-addition dd { white-space:pre-wrap; overflow-wrap:anywhere; }
        .event-addition .ea-scroll { overflow-x:auto; max-width:100%; }
        .event-addition table { border-collapse:collapse; width:100%; } .event-addition th,.event-addition td { text-align:left; padding:.6rem; border-bottom:1px solid var(--ea-border); vertical-align:top; }
        .event-addition summary { cursor:pointer; font-weight:600; } .event-addition h3 { font-weight:600; margin:.8rem 0; }
    </style>
    <section>
        <span class="ea-badge">Event Tambahan</span>
        <h3>{{ $request->status->label() }}</h3>
        <p>Project: {{ $request->programKerja?->nama_program_kerja }} · Unit: {{ $request->programKerja?->organization?->nama_organization }}</p>
        <p>Pengaju: {{ $request->pengaju?->name }} · Versi {{ $request->version }}</p>
        <p>Persetujuan ini mengizinkan penambahan event. Proposal event tetap diproses terpisah.</p>
        @include('filament.event-tambahan-snapshot', ['snapshot' => $current])
    </section>
    <section>
        <h3>Riwayat pengajuan dan keputusan</h3>
        @foreach($request->riwayat()->with('actor')->orderByDesc('id')->get() as $history)
            <details>
                <summary>{{ $history->created_at->format('d M Y H:i') }} · {{ $history->actor?->name }} · {{ str_replace('_', ' ', $history->aksi) }} · Versi {{ $history->version }}</summary>
                <p>{{ $history->catatan }}</p>
                <p>{{ \App\Enums\StatusPengajuanEventTambahan::from($history->status_sesudah)->label() }}</p>
                @include('filament.event-tambahan-snapshot', ['snapshot' => $history->snapshot])
            </details>
        @endforeach
    </section>
</div>
