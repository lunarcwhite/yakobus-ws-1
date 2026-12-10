@push('styles')
<style>
    .binsus-summary-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:16px;margin:20px 0}
    .binsus-card,.binsus-panel{background:#fff;border:1px solid #e5e7eb;border-radius:12px}
    .binsus-card{padding:20px 16px;text-align:center}
    .binsus-card-value{font-size:36px;font-weight:800;line-height:1;color:#0d9488}
    .binsus-card-label{margin-top:7px;color:#6b7280;font-size:12px}
    .binsus-panel{overflow:hidden}
    .binsus-panel-head{display:flex;align-items:center;justify-content:space-between;gap:16px;flex-wrap:wrap;padding:18px 20px;border-bottom:1px solid #f3f4f6}
    .binsus-title{margin:0;color:#111827;font-size:15px;font-weight:700}
    .binsus-subtitle{margin:3px 0 0;color:#6b7280;font-size:12px}
    .binsus-count{padding:3px 10px;border-radius:999px;background:#f3f4f6;color:#6b7280;font-size:11px}
    .binsus-table-wrap{overflow-x:auto}
    .binsus-table{width:100%;border-collapse:collapse;font-size:12.5px}
    .binsus-table th{padding:10px 12px;background:#f9fafb;border-bottom:2px solid #e5e7eb;color:#6b7280;font-size:10.5px;font-weight:700;letter-spacing:.35px;text-align:left;text-transform:uppercase;white-space:nowrap}
    .binsus-table td{padding:11px 12px;border-bottom:1px solid #f3f4f6;color:#374151;vertical-align:middle}
    .binsus-table tr:last-child td{border-bottom:0}
    .binsus-table tbody tr:hover td{background:#f9fafb}
    .binsus-table .binsus-right{text-align:right}
    .binsus-table .binsus-center{text-align:center}
    .binsus-unit{display:inline-block;padding:3px 9px;border-radius:999px;background:#ccfbf1;color:#0f766e;font-size:11px;font-weight:600;white-space:nowrap}
    .binsus-count-badge{display:inline-block;padding:3px 9px;border-radius:999px;background:#dcfce7;color:#15803d;font-weight:700}
    .binsus-fee{color:#0f766e;font-weight:700;white-space:nowrap}
    .binsus-fee-empty{color:#9ca3af;font-size:11px;font-style:italic;white-space:nowrap}
    .binsus-link{display:inline-flex;align-items:center;gap:4px;color:#0d9488;font-size:11.5px;font-weight:600;text-decoration:underline;text-underline-offset:2px;white-space:nowrap}
    .binsus-link:hover{color:#0f766e}
    .binsus-detail-btn{display:inline-block;padding:4px 8px;border:0;border-radius:6px;background:#f0fdfa;color:#0f766e;cursor:pointer;font-size:11px;font-weight:600}
    .binsus-detail-btn:hover{background:#ccfbf1}
    .binsus-empty{padding:60px 20px;color:#9ca3af;font-size:13px;text-align:center}
    .binsus-modal-overlay{display:none;position:fixed;inset:0;z-index:9999;align-items:center;justify-content:center;padding:20px;background:rgba(0,0,0,.45)}
    .binsus-modal-overlay.open{display:flex}
    .binsus-modal{width:100%;max-width:680px;max-height:85vh;display:flex;flex-direction:column;overflow:hidden;border-radius:14px;background:#fff;box-shadow:0 20px 60px rgba(0,0,0,.2)}
    .binsus-modal-head{display:flex;align-items:flex-start;justify-content:space-between;padding:18px 20px 14px;border-bottom:1px solid #f3f4f6}
    .binsus-modal-title{margin:0 0 2px;color:#111827;font-size:15px;font-weight:700}
    .binsus-modal-subtitle{margin:0;color:#6b7280;font-size:12px}
    .binsus-modal-close{padding:4px;border:0;border-radius:6px;background:transparent;color:#9ca3af;cursor:pointer;font-size:20px;line-height:1}
    .binsus-modal-close:hover{background:#f3f4f6;color:#374151}
    .binsus-modal-body{overflow-y:auto;padding:16px 20px 20px}
    .binsus-detail-table{width:100%;border-collapse:collapse;font-size:12.5px}
    .binsus-detail-table th,.binsus-detail-table td{padding:9px 10px;border-bottom:1px solid #f3f4f6;text-align:left}
    .binsus-detail-table th{background:#f9fafb;color:#6b7280;font-size:11px}
    .binsus-status{font-weight:700}
    .binsus-status-pending{color:#2563eb}.binsus-status-resubmitted{color:#d97706}.binsus-status-approved{color:#16a34a}.binsus-status-rejected{color:#dc2626}
    @media(max-width:700px){.binsus-summary-grid{grid-template-columns:1fr}.binsus-panel-head{align-items:flex-start;flex-direction:column}.binsus-panel-head .fi-btn{width:100%}}
    .dark .binsus-card,.dark .binsus-panel,.dark .binsus-modal{background:#18181b;border-color:#374151}
    .dark .binsus-title,.dark .binsus-modal-title{color:#f3f4f6}.dark .binsus-subtitle,.dark .binsus-modal-subtitle{color:#9ca3af}
    .dark .binsus-table th,.dark .binsus-detail-table th{background:#111827;color:#9ca3af;border-color:#374151}
    .dark .binsus-table td,.dark .binsus-detail-table td{color:#d1d5db;border-color:#1f2937}.dark .binsus-table tbody tr:hover td{background:#1f2937}
</style>
@endpush

<x-filament-panels::page>
    <div wire:ignore.self>
        <div class="binsus-panel">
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
            <div class="binsus-summary-grid">
                <div class="binsus-card"><div class="binsus-card-value">{{ $summary['total_guru'] ?? 0 }}</div><div class="binsus-card-label">Total Guru / Pengajar</div></div>
                <div class="binsus-card"><div class="binsus-card-value">{{ $summary['total_baris'] ?? 0 }}</div><div class="binsus-card-label">Total Baris Data</div></div>
                <div class="binsus-card"><div class="binsus-card-value">{{ $summary['total_pertemuan'] ?? 0 }}</div><div class="binsus-card-label">Total Pertemuan</div></div>
            </div>
        @endif

        @if ($hasFetched)
            <div class="binsus-panel">
                <div class="binsus-panel-head">
                    <div><p class="binsus-title">Laporan Bimbingan Khusus</p><p class="binsus-subtitle">{{ $this->bulan ? \App\Enums\Bulan::fromInt((int) $this->bulan) : '-' }} {{ $this->tahun }}</p></div>
                    <div style="display:flex;align-items:center;gap:12px;margin-left:auto;">
                        <span class="binsus-count">{{ count($laporanData) }} data</span>
                        @if (auth()->user()?->hasRole(['KEUANGAN', 'SUPER_ADMIN']))
                            <x-filament::button color="success" icon="heroicon-o-arrow-path" wire:click="syncKeKeuangan" wire:loading.attr="disabled" wire:target="syncKeKeuangan">Tarik & Simpan Data</x-filament::button>
                        @endif
                    </div>
                </div>

                @if (count($laporanData) === 0)
                    <div class="binsus-empty">Tidak ada data untuk filter yang dipilih.</div>
                @else
                    <div class="binsus-table-wrap">
                        <table class="binsus-table">
                            <thead><tr><th>Unit</th><th>Kegiatan Bimbingan Khusus</th><th>Kelas</th><th>Guru / Pengajar</th><th class="binsus-center">Pertemuan</th><th class="binsus-right">Fee / Pertemuan</th><th class="table-action-heading">Aksi</th></tr></thead>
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
                                        <td><span class="binsus-unit">{{ $unitName }}</span></td>
                                        <td class="table-readable-text" style="font-weight:600;">{{ $row['nama_binsus'] ?? $row['bimbingan_khusus'] ?? $row['nama_kegiatan'] ?? '-' }}</td>
                                        <td class="table-readable-text">{{ $row['nama_kelas'] ?? '-' }}</td>
                                        <td class="table-readable-text" style="font-weight:500;">{{ $guruName }}</td>
                                        <td class="binsus-center"><span class="binsus-count-badge">{{ count($detailPertemuan) }}</span></td>
                                        <td class="binsus-right">
                                            @if ($fee !== null)
                                                <span class="binsus-fee">Rp {{ number_format($fee, 0, ',', '.') }}</span>
                                            @else
                                                <span class="binsus-fee-empty">Belum diset</span>
                                            @endif
                                        </td>
                                        <td class="table-action-cell">
                                            <x-table-row-actions>
                                                <button type="button" class="binsus-detail-btn" onclick="openBinsusDetail(this)" data-nama="{{ $guruName }}" data-binsus="{{ $row['nama_binsus'] ?? $row['bimbingan_khusus'] ?? $row['nama_kegiatan'] ?? '-' }}" data-detail="{{ $detailJson }}">Lihat Detail ({{ count($detailPertemuan) }})</button>
                                                @if ($firstAbsensi)
                                                    <a href="{{ $firstAbsensi }}" target="_blank" rel="noopener noreferrer" class="binsus-link">Lihat Absensi</a>
                                                @endif
                                            </x-table-row-actions>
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
    <div id="binsusModalOverlay" class="binsus-modal-overlay" onclick="if(event.target===this)closeBinsusDetail()">
        <div class="binsus-modal">
            <div class="binsus-modal-head">
                <div>
                    <p class="binsus-modal-title" id="binsusModalTitle">Detail Pertemuan</p>
                    <p class="binsus-modal-subtitle" id="binsusModalSubtitle">-</p>
                </div>
                <button type="button" class="binsus-modal-close" onclick="closeBinsusDetail()">&times;</button>
            </div>
            <div class="binsus-modal-body">
                <table class="binsus-detail-table">
                    <thead><tr><th>Tanggal</th><th>Monitoring ID</th><th>Status</th><th>Approved KU</th></tr></thead>
                    <tbody id="binsusModalTableBody"></tbody>
                </table>
            </div>
        </div>
    </div>
</x-filament-panels::page>

@push('scripts')
<script>
    function openBinsusDetail(btn) {
        var nama = btn.getAttribute('data-nama') || '-';
        var pm = btn.getAttribute('data-binsus') || '-';
        var raw = btn.getAttribute('data-detail') || '[]';
        var details = [];
        try { details = JSON.parse(raw); } catch(e) { details = []; }

        document.getElementById('binsusModalTitle').textContent = nama;
        document.getElementById('binsusModalSubtitle').textContent = pm + ' (' + details.length + ' Pertemuan)';

        var tbody = document.getElementById('binsusModalTableBody');
        tbody.innerHTML = '';

        if (details.length === 0) {
            tbody.innerHTML = '<tr><td colspan="4" style="text-align:center;color:#9ca3af;padding:20px;">Tidak ada rincian pertemuan</td></tr>';
        } else {
            details.forEach(function(d) {
                var tr = document.createElement('tr');
                var statusClass = 'binsus-status-pending';
                var st = (d.approval_status || '').toLowerCase();
                if (st === 'approve_finance' || st === 'approved') statusClass = 'binsus-status-approved';
                else if (st === 'reject_finance' || st === 'rejected') statusClass = 'binsus-status-rejected';
                else if (st === 'resubmitted') statusClass = 'binsus-status-resubmitted';

                tr.innerHTML = '<td>' + (d.tanggal || '-') + '</td>' +
                    '<td style="font-family:monospace;font-size:11px;">' + (d.monitoring_id || '-') + '</td>' +
                    '<td><span class="binsus-status ' + statusClass + '">' + (d.approval_status || 'Pending') + '</span></td>' +
                    '<td>' + (d.approved_kepala_unit_at || '-') + '</td>';
                tbody.appendChild(tr);
            });
        }

        document.getElementById('binsusModalOverlay').classList.add('open');
    }

    function closeBinsusDetail() {
        document.getElementById('binsusModalOverlay').classList.remove('open');
    }
</script>
@endpush
