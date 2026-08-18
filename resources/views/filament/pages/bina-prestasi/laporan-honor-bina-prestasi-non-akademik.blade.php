@push('styles')
<style>
    .bp-summary-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:16px;margin:20px 0}
    .bp-card,.bp-panel{background:#fff;border:1px solid #e5e7eb;border-radius:12px}
    .bp-card{padding:20px 16px;text-align:center}
    .bp-card-value{font-size:36px;font-weight:800;line-height:1;color:#16a34a}
    .bp-card-label{margin-top:7px;color:#6b7280;font-size:12px}
    .bp-panel{overflow:hidden}
    .bp-panel-head{display:flex;align-items:center;justify-content:space-between;gap:16px;flex-wrap:wrap;padding:18px 20px;border-bottom:1px solid #f3f4f6}
    .bp-title{margin:0;color:#111827;font-size:15px;font-weight:700}
    .bp-subtitle{margin:3px 0 0;color:#6b7280;font-size:12px}
    .bp-count{padding:3px 10px;border-radius:999px;background:#f3f4f6;color:#6b7280;font-size:11px}
    .bp-table-wrap{overflow-x:auto}
    .bp-table{width:100%;border-collapse:collapse;font-size:12.5px}
    .bp-table th{padding:10px 12px;background:#f9fafb;border-bottom:2px solid #e5e7eb;color:#6b7280;font-size:10.5px;font-weight:700;letter-spacing:.35px;text-align:left;text-transform:uppercase;white-space:nowrap}
    .bp-table td{padding:11px 12px;border-bottom:1px solid #f3f4f6;color:#374151;vertical-align:middle}
    .bp-table tr:last-child td{border-bottom:0}
    .bp-table tbody tr:hover td{background:#f9fafb}
    .bp-table .bp-right{text-align:right}
    .bp-table .bp-center{text-align:center}
    .bp-unit{display:inline-block;padding:3px 9px;border-radius:999px;background:#dbeafe;color:#1d4ed8;font-size:11px;font-weight:600;white-space:nowrap}
    .bp-count-badge{display:inline-block;padding:3px 9px;border-radius:999px;background:#dcfce7;color:#15803d;font-weight:700}
    .bp-fee{color:#15803d;font-weight:700;white-space:nowrap}
    .bp-fee-empty{color:#9ca3af;font-size:11px;font-style:italic;white-space:nowrap}
    .bp-link{display:inline-flex;align-items:center;gap:4px;color:#16a34a;font-size:11.5px;font-weight:600;text-decoration:underline;text-underline-offset:2px;white-space:nowrap}
    .bp-link:hover{color:#15803d}
    .bp-detail-btn{display:inline-block;padding:4px 8px;border:0;border-radius:6px;background:#f0fdf4;color:#15803d;cursor:pointer;font-size:11px;font-weight:600}
    .bp-detail-btn:hover{background:#dcfce7}
    .bp-empty{padding:60px 20px;color:#9ca3af;font-size:13px;text-align:center}
    .bp-modal-overlay{display:none;position:fixed;inset:0;z-index:9999;align-items:center;justify-content:center;padding:20px;background:rgba(0,0,0,.45)}
    .bp-modal-overlay.open{display:flex}
    .bp-modal{width:100%;max-width:680px;max-height:85vh;display:flex;flex-direction:column;overflow:hidden;border-radius:14px;background:#fff;box-shadow:0 20px 60px rgba(0,0,0,.2)}
    .bp-modal-head{display:flex;align-items:flex-start;justify-content:space-between;padding:18px 20px 14px;border-bottom:1px solid #f3f4f6}
    .bp-modal-title{margin:0 0 2px;color:#111827;font-size:15px;font-weight:700}
    .bp-modal-subtitle{margin:0;color:#6b7280;font-size:12px}
    .bp-modal-close{padding:4px;border:0;border-radius:6px;background:transparent;color:#9ca3af;cursor:pointer;font-size:20px;line-height:1}
    .bp-modal-close:hover{background:#f3f4f6;color:#374151}
    .bp-modal-body{overflow-y:auto;padding:16px 20px 20px}
    .bp-detail-table{width:100%;border-collapse:collapse;font-size:12.5px}
    .bp-detail-table th,.bp-detail-table td{padding:9px 10px;border-bottom:1px solid #f3f4f6;text-align:left}
    .bp-detail-table th{background:#f9fafb;color:#6b7280;font-size:11px}
    .bp-status{font-weight:700}
    .bp-status-pending{color:#2563eb}.bp-status-resubmitted{color:#d97706}.bp-status-approved{color:#16a34a}.bp-status-rejected{color:#dc2626}
    @media(max-width:700px){.bp-summary-grid{grid-template-columns:1fr}.bp-panel-head{align-items:flex-start;flex-direction:column}.bp-panel-head .fi-btn{width:100%}}
    .dark .bp-card,.dark .bp-panel,.dark .bp-modal{background:#18181b;border-color:#374151}
    .dark .bp-title,.dark .bp-modal-title{color:#f3f4f6}.dark .bp-subtitle,.dark .bp-modal-subtitle{color:#9ca3af}
    .dark .bp-table th,.dark .bp-detail-table th{background:#111827;color:#9ca3af;border-color:#374151}
    .dark .bp-table td,.dark .bp-detail-table td{color:#d1d5db;border-color:#1f2937}.dark .bp-table tbody tr:hover td{background:#1f2937}
</style>
@endpush

<x-filament-panels::page>
    <div wire:ignore.self>
        <div class="bp-panel">
            <div style="padding:20px;">
                <form wire:submit.prevent="fetchLaporan">
                    {{ $this->form }}
                    <div style="display:flex;justify-content:flex-end;margin-top:16px;">
                        <x-filament::button type="submit" icon="heroicon-o-magnifying-glass" wire:loading.attr="disabled" wire:target="fetchLaporan">
                            <span wire:loading.remove wire:target="fetchLaporan">Tampilkan Laporan</span>
                            <span wire:loading wire:target="fetchLaporan">Memuat...</span>
                        </x-filament::button>
                    </div>
                </form>
            </div>
        </div>

        @if ($hasFetched && $summary)
            <div class="bp-summary-grid">
                <div class="bp-card"><div class="bp-card-value">{{ $summary['total_pelatih'] ?? 0 }}</div><div class="bp-card-label">Total Pelatih</div></div>
                <div class="bp-card"><div class="bp-card-value">{{ $summary['total_baris'] ?? 0 }}</div><div class="bp-card-label">Total Baris Data</div></div>
                <div class="bp-card"><div class="bp-card-value">{{ $summary['total_pertemuan'] ?? 0 }}</div><div class="bp-card-label">Total Pertemuan</div></div>
            </div>
        @endif

        @if ($hasFetched)
            <div class="bp-panel">
                <div class="bp-panel-head">
                    <div><p class="bp-title">Laporan Bina Prestasi Non-Akademik</p><p class="bp-subtitle">{{ $this->bulan ? \App\Enums\Bulan::fromInt((int) $this->bulan) : '-' }} {{ $this->tahun }}</p></div>
                    <div style="display:flex;align-items:center;gap:12px;margin-left:auto;">
                        <span class="bp-count">{{ count($laporanData) }} data</span>
                        @if (auth()->user()?->hasRole('KEUANGAN'))
                            <x-filament::button color="success" icon="heroicon-o-arrow-path" wire:click="syncKeKeuangan" wire:loading.attr="disabled" wire:target="syncKeKeuangan">Tarik & Simpan Data</x-filament::button>
                        @endif
                    </div>
                </div>

                @if (count($laporanData) === 0)
                    <div class="bp-empty">Tidak ada data untuk filter yang dipilih.</div>
                @else
                    <div class="bp-table-wrap">
                        <table class="bp-table">
                            <thead><tr><th>Unit</th><th>Kegiatan</th><th>Kelas</th><th>Pelatih</th><th class="bp-center">Pertemuan</th><th class="bp-right">Fee / Pertemuan</th><th class="bp-center">Detail</th><th class="bp-center">Absensi</th></tr></thead>
                            <tbody>
                                @foreach ($laporanData as $row)
                                    @php
                                        $unitName = is_array($row['unit'] ?? null) ? ($row['unit']['name'] ?? $row['unit']['nama'] ?? $row['unit']['code'] ?? '-') : ($row['unit'] ?? '-');
                                        $fee = $this->getFee($row);
                                    @endphp
                                    <tr>
                                        <td><span class="bp-unit">{{ $unitName }}</span></td>
                                        <td style="font-weight:600;white-space:nowrap;">{{ $row['bina_prestasi_non_akademik'] ?? $row['bina_prestasi'] ?? $row['nama_program'] ?? '-' }}</td>
                                        <td style="white-space:nowrap;color:#6b7280;">{{ $row['nama_kelas'] ?? '-' }}</td>
                                        <td style="white-space:nowrap;">{{ $row['guru_aktor_pendukung'] ?? data_get($row, 'pelatih.nama_pelatih', '-') }}</td>
                                        <td class="bp-center"><span class="bp-count-badge">{{ $row['total_pertemuan'] ?? 0 }}x</span></td>
                                        <td class="bp-right">@if ($fee !== null)<span class="bp-fee">Rp {{ number_format($fee, 0, ',', '.') }}</span>@else<span class="bp-fee-empty">belum diset</span>@endif</td>
                                        <td class="bp-center"><button type="button" class="bp-detail-btn" onclick="bpOpenModal(this)" data-title="{{ $row['bina_prestasi_non_akademik'] ?? 'Bina Prestasi Non-Akademik' }}" data-subtitle="{{ ($row['nama_kelas'] ?? '-') . ' · ' . ($row['guru_aktor_pendukung'] ?? data_get($row, 'pelatih.nama_pelatih', '-')) }}" data-details='@json($row['detail_pertemuan'] ?? [])'>Lihat</button></td>
                                        <td class="bp-center">@if (!empty($row['link_absensi']))<a class="bp-link" href="{{ $row['link_absensi'] }}" target="_blank">Lihat</a>@else<span class="bp-fee-empty">-</span>@endif</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        @endif

        <div id="bpModalOverlay" class="bp-modal-overlay" onclick="bpCloseOnOverlay(event)">
            <div class="bp-modal" role="dialog" aria-modal="true" aria-labelledby="bpModalTitle">
                <div class="bp-modal-head"><div><p class="bp-modal-title" id="bpModalTitle">Detail Pertemuan</p><p class="bp-modal-subtitle" id="bpModalSubtitle"></p></div><button type="button" class="bp-modal-close" onclick="bpCloseModal()" aria-label="Tutup">&times;</button></div>
                <div class="bp-modal-body" id="bpModalContent"></div>
            </div>
        </div>
    </div>
</x-filament-panels::page>

@push('scripts')
<script>
    function bpEsc(value){return String(value ?? '').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;').replace(/'/g,'&#039;');}
    function bpStatus(value){const s=String(value ?? '');const c=s==='pending'?'bp-status-pending':s==='resubmitted'?'bp-status-resubmitted':s==='approve_finance'?'bp-status-approved':s==='reject_finance'?'bp-status-rejected':'';return '<span class="bp-status '+c+'">'+bpEsc(s || '-')+'</span>';}
    function bpOpenModal(button){let details=[];try{details=JSON.parse(button.dataset.details||'[]');}catch(e){}document.getElementById('bpModalTitle').textContent=button.dataset.title||'Detail Pertemuan';document.getElementById('bpModalSubtitle').textContent=button.dataset.subtitle||'';let html='<table class="bp-detail-table"><thead><tr><th>Pertemuan</th><th>Tanggal</th><th>Jam</th><th>Status</th><th>Absensi</th></tr></thead><tbody>';if(!details.length){html+='<tr><td colspan="5" style="text-align:center;color:#9ca3af;">Tidak ada detail pertemuan.</td></tr>';}details.forEach(function(d){html+='<tr><td>'+bpEsc(d.pertemuan_ke||'-')+'</td><td>'+bpEsc(d.tanggal||'-')+'</td><td>'+bpEsc((d.jam_mulai||'-')+' - '+(d.jam_selesai||'-'))+'</td><td>'+bpStatus(d.approval_status)+'</td><td>'+(d.link_absensi?'<a class="bp-link" href="'+bpEsc(d.link_absensi)+'" target="_blank">Lihat</a>':'-')+'</td></tr>';});html+='</tbody></table>';document.getElementById('bpModalContent').innerHTML=html;document.getElementById('bpModalOverlay').classList.add('open');document.body.style.overflow='hidden';}
    function bpCloseModal(){document.getElementById('bpModalOverlay').classList.remove('open');document.body.style.overflow='';}
    function bpCloseOnOverlay(event){if(event.target===document.getElementById('bpModalOverlay'))bpCloseModal();}
    document.addEventListener('keydown',function(event){if(event.key==='Escape')bpCloseModal();});
</script>
@endpush
