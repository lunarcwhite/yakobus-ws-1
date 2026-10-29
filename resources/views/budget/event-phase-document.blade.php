<!doctype html>
<html lang="id"><head><meta charset="utf-8"><title>Rincian Budget {{ ucfirst($data['phase']) }}</title>
@if (!$excel)
<style>
    @page { margin:24px; }
    body { font-family:DejaVu Sans,sans-serif; font-size:9pt; color:#111827; }
    h1 { font-size:15pt; } h3 { margin:16px 0 8px; font-size:11pt; page-break-after:avoid; }
    table { width:100%; border-collapse:collapse; margin-bottom:12px; table-layout:fixed; }
    th,td { border:1px solid #cbd5e1; padding:6px; vertical-align:top; overflow-wrap:break-word; }
    th { background:#eef2f6; text-align:left; } .budget-phase-money { text-align:right; }
    thead { display:table-header-group; } tr { page-break-inside:avoid; }
</style>
@endif
</head><body>
<h1>Rincian Budget {{ ucfirst($data['phase']) }}</h1>
<p>{{ $data['event']->nama_kegiatan }} · Event #{{ $data['event']->id }}</p>
@include('budget.event-phase-scope')
@include('budget.event-phase-rows')
@include('budget.event-phase-reconciliation')
</body></html>
