@push('styles')
<style>
    .pm-summary-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:16px;margin:20px 0}
    .pm-card,.pm-panel{background:#fff;border:1px solid #e5e7eb;border-radius:12px}
    .pm-card{padding:20px 16px;text-align:center}
    .pm-card-value{font-size:36px;font-weight:800;line-height:1;color:#0d9488}
    .pm-card-label{margin-top:7px;color:#6b7280;font-size:12px}
    .pm-panel{overflow:hidden}
    .pm-panel-head{display:flex;align-items:center;justify-content:space-between;gap:16px;flex-wrap:wrap;padding:18px 20px;border-bottom:1px solid #f3f4f6}
    .pm-title{margin:0;color:#111827;font-size:15px;font-weight:700}
    .pm-subtitle{margin:3px 0 0;color:#6b7280;font-size:12px}
    .pm-count{padding:3px 10px;border-radius:999px;background:#f3f4f6;color:#6b7280;font-size:11px}
    .pm-table-wrap{overflow-x:auto}
    .pm-table{width:100%;border-collapse:collapse;font-size:12.5px}
    .pm-table th{padding:10px 12px;background:#f9fafb;border-bottom:2px solid #e5e7eb;color:#6b7280;font-size:10.5px;font-weight:700;letter-spacing:.35px;text-align:left;text-transform:uppercase;white-space:nowrap}
    .pm-table td{padding:11px 12px;border-bottom:1px solid #f3f4f6;color:#374151;vertical-align:middle}
    .pm-table tr:last-child td{border-bottom:0}
    .pm-table tbody tr:hover td{background:#f9fafb}
    .pm-table .pm-right{text-align:right}
    .pm-table .pm-center{text-align:center}
    .pm-unit{display:inline-block;padding:3px 9px;border-radius:999px;background:#ccfbf1;color:#0f766e;font-size:11px;font-weight:600;white-space:nowrap}
    .pm-count-badge{display:inline-block;padding:3px 9px;border-radius:999px;background:#dcfce7;color:#15803d;font-weight:700}
    .pm-fee{color:#0f766e;font-weight:700;white-space:nowrap}
    .pm-fee-empty{color:#9ca3af;font-size:11px;font-style:italic;white-space:nowrap}
    .pm-link{display:inline-flex;align-items:center;gap:4px;color:#0d9488;font-size:11.5px;font-weight:600;text-decoration:underline;text-underline-offset:2px;white-space:nowrap}
    .pm-link:hover{color:#0f766e}
    .pm-detail-btn{display:inline-block;padding:4px 8px;border:0;border-radius:6px;background:#f0fdfa;color:#0f766e;cursor:pointer;font-size:11px;font-weight:600}
    .pm-detail-btn:hover{background:#ccfbf1}
    .pm-empty{padding:60px 20px;color:#9ca3af;font-size:13px;text-align:center}
    .pm-modal-overlay{display:none;position:fixed;inset:0;z-index:9999;align-items:center;justify-content:center;padding:20px;background:rgba(0,0,0,.45)}
    .pm-modal-overlay.open{display:flex}
    .pm-modal{width:100%;max-width:680px;max-height:85vh;display:flex;flex-direction:column;overflow:hidden;border-radius:14px;background:#fff;box-shadow:0 20px 60px rgba(0,0,0,.2)}
    .pm-modal-head{display:flex;align-items:flex-start;justify-content:space-between;padding:18px 20px 14px;border-bottom:1px solid #f3f4f6}
    .pm-modal-title{margin:0 0 2px;color:#111827;font-size:15px;font-weight:700}
    .pm-modal-subtitle{margin:0;color:#6b7280;font-size:12px}
    .pm-modal-close{padding:4px;border:0;border-radius:6px;background:transparent;color:#9ca3af;cursor:pointer;font-size:20px;line-height:1}
    .pm-modal-close:hover{background:#f3f4f6;color:#374151}
    .pm-modal-body{overflow-y:auto;padding:16px 20px 20px}
    .pm-detail-table{width:100%;border-collapse:collapse;font-size:12.5px}
    .pm-detail-table th,.pm-detail-table td{padding:9px 10px;border-bottom:1px solid #f3f4f6;text-align:left}
    .pm-detail-table th{background:#f9fafb;color:#6b7280;font-size:11px}
    .pm-status{font-weight:700}
    .pm-status-pending{color:#2563eb}.pm-status-resubmitted{color:#d97706}.pm-status-approved{color:#16a34a}.pm-status-rejected{color:#dc2626}
    @media(max-width:700px){.pm-summary-grid{grid-template-columns:1fr}.pm-panel-head{align-items:flex-start;flex-direction:column}.pm-panel-head .fi-btn{width:100%}}
    .dark .pm-card,.dark .pm-panel,.dark .pm-modal{background:#18181b;border-color:#374151}
    .dark .pm-title,.dark .pm-modal-title{color:#f3f4f6}.dark .pm-subtitle,.dark .pm-modal-subtitle{color:#9ca3af}
    .dark .pm-table th,.dark .pm-detail-table th{background:#111827;color:#9ca3af;border-color:#374151}
    .dark .pm-table td,.dark .pm-detail-table td{color:#d1d5db;border-color:#1f2937}.dark .pm-table tbody tr:hover td{background:#1f2937}
</style>
@endpush

<x-filament-panels::page>
    <div wire:ignore.self>
        <div class="pm-panel">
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
            <div class="pm-summary-grid">
                <div class="pm-card"><div class="pm-card-value">{{ $summary['total_guru'] ?? 0 }}</div><div class="pm-card-label">Total Guru / Pengajar</div></div>
                <div class="pm-card"><div class="pm-card-value">{{ $summary['total_baris'] ?? 0 }}</div><div class="pm-card-label">Total Baris Data</div></div>
                <div class="pm-card"><div class="pm-card-value">{{ $summary['total_pertemuan'] ?? 0 }}</div><div class="pm-card-label">Total Pertemuan</div></div>
            </div>
        @endif

        @if ($hasFetched)
            <div class="pm-panel">
                <div class="pm-panel-head">
                    <div><p class="pm-title">Laporan Pendalaman Materi</p><p class="pm-subtitle">{{ $this->bulan ? \App\Enums\Bulan::fromInt((int) $this->bulan) : '-' }} {{ $this->tahun }}</p></div>
                    <div style="display:flex;align-items:center;gap:12px;margin-left:auto;">
                        <span class="pm-count">{{ count($laporanData) }} data</span>
                        @if (auth()->user()?->hasRole(['KEUANGAN', 'SUPER_ADMIN']))
                            <x-filament::button color="success" icon="heroicon-o-arrow-path" wire:click="syncKeKeuangan" wire:loading.attr="disabled" wire:target="syncKeKeuangan">Tarik & Simpan Data</x-filament::button>
                        @endif
                    </div>
                </div>

                @if (count($laporanData) === 0)
                    <div class="pm-empty">Tidak ada data untuk filter yang dipilih.</div>
                @else
                    <div class="pm-table-wrap">
                        <table class="pm-table">
                            <thead><tr><th>Unit</th><th>Mata Pelajaran / PM</th><th>Kelas</th><th>Guru / Pengajar</th><th class="pm-center">Pertemuan</th><th class="pm-right">Fee / Pertemuan</th><th class="pm-center">Detail</th><th class="pm-center">Absensi</th></tr></thead>
                            <tbody>
                                @foreach ($laporanData as $row)
                                    @php
                                        $unitName = is_array($row['unit'] ?? null) ? ($row['unit']['name'] ?? $row['unit']['nama'] ?? $row['unit']['code'] ?? '-') : ($row['unit'] ?? '-');
                                        $fee = $this->getFee($row);
                                        $guruName = is_array($row['guru'] ?? null) ? ($row['guru']['nama_guru'] ?? $row['guru']['nama'] ?? '-') : ($row['nama_guru'] ?? $row['nama_pelatih'] ?? '-');
                                        $detailPertemuan = $row['detail_pertemuan'] ?? [];
                                        $detailJson = htmlspecialchars(json_encode($detailPertemuan), ENT_QUOTES, 'UTF-8');
                                        $firstAbsensi = collect($detailPertemuan)->pluck('link_absensi')->filter()->first();
                                    @endphp
                                    <tr>
                                        <td><span class="pm-unit">{{ $unitName }}</span></td>
                                        <td style="font-weight:600;">{{ $row['nama_pm'] ?? $row['nama_kegiatan'] ?? '-' }}</td>
                                        <td>{{ $row['nama_kelas'] ?? '-' }}</td>
                                        <td style="font-weight:500;">{{ $guruName }}</td>
                                        <td class="pm-center"><span class="pm-count-badge">{{ count($detailPertemuan) }}</span></td>
                                        <td class="pm-right">
                                            @if ($fee !== null)
                                                <span class="pm-fee">Rp {{ number_format($fee, 0, ',', '.') }}</span>
                                            @else
                                                <span class="pm-fee-empty">Belum diset</span>
                                            @endif
                                        </td>
                                        <td class="pm-center">
                                            <button type="button" class="pm-detail-btn" onclick="openPmDetail(this)" data-nama="{{ $guruName }}" data-pm="{{ $row['nama_pm'] ?? $row['nama_kegiatan'] ?? '-' }}" data-detail="{{ $detailJson }}">Lihat ({{ count($detailPertemuan) }})</button>
                                        </td>
                                        <td class="pm-center">
                                            @if ($firstAbsensi)
                                                <a href="{{ $firstAbsensi }}" target="_blank" rel="noopener noreferrer" class="pm-link">Lihat Absensi</a>
                                            @else
                                                <span style="color:#9ca3af;">-</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        @endif
    </div>

    {{-- Modal Detail Pertemuan --}}
    <div id="pmModalOverlay" class="pm-modal-overlay" onclick="if(event.target===this)closePmDetail()">
        <div class="pm-modal">
            <div class="pm-modal-head">
                <div>
                    <p class="pm-modal-title" id="pmModalTitle">Detail Pertemuan</p>
                    <p class="pm-modal-subtitle" id="pmModalSubtitle">-</p>
                </div>
                <button type="button" class="pm-modal-close" onclick="closePmDetail()">&times;</button>
            </div>
            <div class="pm-modal-body">
                <table class="pm-detail-table">
                    <thead><tr><th>Tanggal</th><th>Monitoring ID</th><th>Status</th><th>Approved KU</th></tr></thead>
                    <tbody id="pmModalTableBody"></tbody>
                </table>
            </div>
        </div>
    </div>
</x-filament-panels::page>

@push('scripts')
<script>
    function openPmDetail(btn) {
        var nama = btn.getAttribute('data-nama') || '-';
        var pm = btn.getAttribute('data-pm') || '-';
        var raw = btn.getAttribute('data-detail') || '[]';
        var details = [];
        try { details = JSON.parse(raw); } catch(e) { details = []; }

        document.getElementById('pmModalTitle').textContent = nama;
        document.getElementById('pmModalSubtitle').textContent = pm + ' (' + details.length + ' Pertemuan)';

        var tbody = document.getElementById('pmModalTableBody');
        tbody.innerHTML = '';

        if (details.length === 0) {
            tbody.innerHTML = '<tr><td colspan="4" style="text-align:center;color:#9ca3af;padding:20px;">Tidak ada rincian pertemuan</td></tr>';
        } else {
            details.forEach(function(d) {
                var tr = document.createElement('tr');
                var statusClass = 'pm-status-pending';
                var st = (d.approval_status || '').toLowerCase();
                if (st === 'approve_finance' || st === 'approved') statusClass = 'pm-status-approved';
                else if (st === 'reject_finance' || st === 'rejected') statusClass = 'pm-status-rejected';
                else if (st === 'resubmitted') statusClass = 'pm-status-resubmitted';

                tr.innerHTML = '<td>' + (d.tanggal || '-') + '</td>' +
                    '<td style="font-family:monospace;font-size:11px;">' + (d.monitoring_id || '-') + '</td>' +
                    '<td><span class="pm-status ' + statusClass + '">' + (d.approval_status || 'Pending') + '</span></td>' +
                    '<td>' + (d.approved_kepala_unit_at || '-') + '</td>';
                tbody.appendChild(tr);
            });
        }

        document.getElementById('pmModalOverlay').classList.add('open');
    }

    function closePmDetail() {
        document.getElementById('pmModalOverlay').classList.remove('open');
    }
</script>
@endpush
