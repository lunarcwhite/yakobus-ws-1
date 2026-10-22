@push('styles')
<style>
    .lkp-summary-grid{display:grid;grid-template-columns:repeat(auto-fit, minmax(200px, 1fr));gap:16px;margin-bottom:20px}
    .lkp-card{background:#fff;border:1px solid #e5e7eb;border-radius:12px;padding:20px 16px;text-align:center}
    .lkp-card-val{font-size:36px;font-weight:800;color:#16a34a;line-height:1}
    .lkp-card-lbl{font-size:12px;color:#6b7280;margin-top:6px}
    .lkp-table-wrap{background:#fff;border:1px solid #e5e7eb;border-radius:12px;overflow:hidden}
    .lkp-table-header{display:flex;align-items:center;justify-content:space-between;padding:16px 20px;border-bottom:1px solid #f3f4f6}
    .lkp-table-title{font-size:15px;font-weight:700;color:#111827;margin:0}
    .lkp-table-subtitle{font-size:12px;color:#6b7280;margin-top:2px}
    .lkp-count-badge{font-size:11px;color:#6b7280;background:#f3f4f6;padding:3px 10px;border-radius:999px}
    .lkp-table{width:100%;border-collapse:collapse;font-size:12.5px}
    .lkp-table thead th{background:#f9fafb;padding:9px 12px;text-align:left;font-size:10.5px;font-weight:700;color:#6b7280;text-transform:uppercase;letter-spacing:.4px;border-bottom:2px solid #e5e7eb;white-space:nowrap}
    .lkp-table thead th.center{text-align:center}
    .lkp-table thead th.right{text-align:right}
    .lkp-table tbody td{padding:9px 12px;border-bottom:1px solid #f3f4f6;color:#374151;vertical-align:middle}
    .lkp-table tbody tr:last-child td{border-bottom:none}
    .lkp-table tbody tr:hover td{background:#f9fafb}
    .lkp-table tfoot td{padding:11px 12px;background:#f0fdf4;border-top:2px solid #bbf7d0;font-weight:700;font-size:13px}
    .lkp-badge-unit{display:inline-block;padding:2px 9px;border-radius:999px;font-size:11px;font-weight:600;background:#dbeafe;color:#1d4ed8;white-space:nowrap}
    .lkp-badge-count{display:inline-block;padding:2px 10px;border-radius:999px;font-size:12px;font-weight:700;background:#dcfce7;color:#15803d}
    .lkp-badge-siswa{display:inline-block;padding:1px 7px;border-radius:999px;font-size:10px;font-weight:600;background:#d1fae5;color:#065f46;margin-top:2px}
    .lkp-p-cell{text-align:center;white-space:nowrap}
    .lkp-p-date{font-size:10.5px;color:#6b7280;line-height:1.3}
    .lkp-p-empty{color:#d1d5db}
    .lkp-p-cell-clickable{cursor:pointer;transition:background .15s;border-radius:6px;padding:4px 6px;display:inline-block}
    .lkp-p-cell-clickable:hover{background:#f0fdf4;outline:1.5px solid #86efac}
    .lkp-fee-total{font-weight:700;color:#15803d}
    .lkp-fee-unset{font-size:11px;color:#d1d5db;font-style:italic}
    .lkp-empty{padding:60px 20px;text-align:center;color:#9ca3af;font-size:13px}
    .lkp-empty svg{margin:0 auto 12px;display:block;opacity:.4}
    .lkp-link{display:inline-flex;align-items:center;gap:4px;font-size:11.5px;font-weight:600;color:#16a34a;text-decoration:underline;text-underline-offset:2px}
    .lkp-link:hover{color:#15803d}
    .lkp-modal-overlay{display:none;position:fixed;inset:0;background:rgba(0,0,0,.45);z-index:9999;align-items:center;justify-content:center;padding:20px}
    .lkp-modal-overlay.open{display:flex}
    .lkp-modal{background:#fff;border-radius:14px;box-shadow:0 20px 60px rgba(0,0,0,.2);width:100%;max-width:680px;max-height:85vh;display:flex;flex-direction:column;overflow:hidden;animation:lkpIn .18s ease-out}
    @keyframes lkpIn{from{transform:scale(.95) translateY(8px);opacity:0}to{transform:scale(1) translateY(0);opacity:1}}
    .lkp-modal-head{display:flex;align-items:flex-start;justify-content:space-between;padding:18px 20px 14px;border-bottom:1px solid #f3f4f6;flex-shrink:0}
    .lkp-modal-head-title{font-size:15px;font-weight:700;color:#111827;margin:0 0 2px}
    .lkp-modal-head-sub{font-size:12px;color:#6b7280}
    .lkp-modal-close{background:none;border:none;cursor:pointer;color:#9ca3af;padding:4px;border-radius:6px;line-height:1;flex-shrink:0;margin-left:12px}
    .lkp-modal-close:hover{background:#f3f4f6;color:#374151}
    .lkp-modal-body{overflow-y:auto;padding:16px 20px 20px;flex:1}
    .lkp-detail-table{width:100%;border-collapse:collapse;font-size:12.5px}
    .lkp-detail-table thead th{background:#f9fafb;padding:8px 12px;text-align:left;font-size:10.5px;font-weight:700;color:#6b7280;text-transform:uppercase;letter-spacing:.4px;border-bottom:2px solid #e5e7eb;white-space:nowrap}
    .lkp-detail-table tbody td{padding:9px 12px;border-bottom:1px solid #f3f4f6;color:#374151;vertical-align:middle}
    .lkp-detail-table tbody tr:last-child td{border-bottom:none}
    .lkp-detail-table tbody tr:hover td{background:#f9fafb}
    .lkp-status-hadir{display:inline-block;padding:2px 9px;border-radius:999px;font-size:11px;font-weight:600;background:#dcfce7;color:#15803d}
    .lkp-status-absen{display:inline-block;padding:2px 9px;border-radius:999px;font-size:11px;font-weight:600;background:#fee2e2;color:#991b1b}
    .lkp-status-other{display:inline-block;padding:2px 9px;border-radius:999px;font-size:11px;font-weight:600;background:#fef3c7;color:#92400e}
    .dark .lkp-card{background:#18181b;border-color:#374151}
    .dark .lkp-card-lbl{color:#9ca3af}
    .dark .lkp-table-wrap{background:#18181b;border-color:#374151}
    .dark .lkp-table-header{border-bottom-color:#374151}
    .dark .lkp-table-title{color:#f3f4f6}
    .dark .lkp-table-subtitle,.dark .lkp-count-badge{color:#9ca3af}
    .dark .lkp-count-badge{background:#374151}
    .dark .lkp-table thead th{background:#111827;color:#9ca3af;border-bottom-color:#374151}
    .dark .lkp-table tbody td{border-bottom-color:#1f2937;color:#d1d5db}
    .dark .lkp-table tbody tr:hover td{background:#1f2937}
    .dark .lkp-table tfoot td{background:#052e16;border-top-color:#166534;color:#bbf7d0}
    .dark .lkp-badge-unit{background:#1e3a5f;color:#93c5fd}
    .dark .lkp-badge-count{background:#052e16;color:#86efac}
    .dark .lkp-badge-siswa{background:#052e16;color:#6ee7b7}
    .dark .lkp-p-date{color:#9ca3af}
    .dark .lkp-p-empty{color:#374151}
    .dark .lkp-fee-total{color:#86efac}
    .dark .lkp-fee-unset{color:#374151}
    .dark .lkp-empty{color:#6b7280}
    .dark .lkp-link{color:#86efac}
    .dark .lkp-link:hover{color:#4ade80}
    .dark .lkp-p-cell-clickable:hover{background:#052e16;outline-color:#166534}
    .dark .lkp-modal{background:#18181b;box-shadow:0 20px 60px rgba(0,0,0,.5)}
    .dark .lkp-modal-head{border-bottom-color:#374151}
    .dark .lkp-modal-head-title{color:#f3f4f6}
    .dark .lkp-modal-head-sub{color:#9ca3af}
    .dark .lkp-modal-close{color:#6b7280}
    .dark .lkp-modal-close:hover{background:#374151;color:#d1d5db}
    .dark .lkp-detail-table thead th{background:#111827;color:#9ca3af;border-bottom-color:#374151}
    .dark .lkp-detail-table tbody td{border-bottom-color:#1f2937;color:#d1d5db}
    .dark .lkp-detail-table tbody tr:hover td{background:#1f2937}
    .dark .lkp-status-hadir{background:#052e16;color:#86efac}
    .dark .lkp-status-absen{background:#450a0a;color:#fca5a5}
    .dark .lkp-status-other{background:#451a03;color:#fcd34d}
</style>
@endpush

<x-filament-panels::page>
<div wire:ignore.self>

    {{-- Filter Form --}}
    <x-filament::section>
        <form wire:submit.prevent="fetchLaporan">
            {{ $this->form }}
            <div style="margin-top:16px;display:flex;justify-content:flex-end;">
                <x-filament::button type="submit" icon="heroicon-o-magnifying-glass"
                    wire:loading.attr="disabled" wire:target="fetchLaporan" size="md">
                    <span wire:loading.remove wire:target="fetchLaporan">Tampilkan Laporan</span>
                    <span wire:loading wire:target="fetchLaporan">Memuat…</span>
                </x-filament::button>
            </div>
        </form>
    </x-filament::section>

    {{-- Summary Cards --}}
    @if ($this->hasFetched && $this->summary)
        <div class="lkp-summary-grid" style="margin-top:20px;">
            <div class="lkp-card">
                <div class="lkp-card-val">{{ $this->summary['total_pelatih'] ?? 0 }}</div>
                <div class="lkp-card-lbl">Total Pelatih</div>
            </div>
            <div class="lkp-card">
                <div class="lkp-card-val">{{ $this->summary['total_baris'] ?? 0 }}</div>
                <div class="lkp-card-lbl">Total Baris Data</div>
            </div>
            <div class="lkp-card">
                <div class="lkp-card-val">{{ $this->summary['total_pertemuan'] ?? 0 }}</div>
                <div class="lkp-card-lbl">Total Pertemuan</div>
            </div>
            <div class="lkp-card">
                <div class="lkp-card-val" style="font-size: 24px;">Rp {{ number_format($this->summary['total_estimasi_honor'] ?? 0, 0, ',', '.') }}</div>
                <div class="lkp-card-lbl">Total Estimasi Honor</div>
            </div>
        </div>
    @endif

    {{-- Tabel Laporan --}}
    @if ($this->hasFetched)
        <div class="lkp-table-wrap">
            <div class="lkp-table-header" style="gap: 16px; flex-wrap: wrap;">
                <div>
                    <p class="lkp-table-title">Laporan Kehadiran Pelatih</p>
                    <p class="lkp-table-subtitle">{{ \App\Enums\Bulan::fromInt($this->bulan) }} {{ $this->tahun }}</p>
                </div>
                <div style="display:flex; align-items:center; gap:12px; margin-left: auto;">
                    @if ($this->submissionStatus)
                        <span style="display:inline-flex; align-items:center; gap:6px; font-size:12px; font-weight:600; padding:4px 12px; border-radius:999px; background: {{ $this->submissionStatus->getColor() == 'success' ? '#dcfce7' : ($this->submissionStatus->getColor() == 'danger' ? '#fee2e2' : '#dbeafe') }}; color: {{ $this->submissionStatus->getColor() == 'success' ? '#15803d' : ($this->submissionStatus->getColor() == 'danger' ? '#991b1b' : '#1d4ed8') }}">
                            Status: {{ $this->submissionStatus->getLabel() }}
                        </span>
                    @else
                        <span style="display:inline-flex; align-items:center; gap:6px; font-size:12px; font-weight:600; padding:4px 12px; border-radius:999px; background:#f3f4f6; color:#374151;">
                            Status: Draft (Belum Diajukan)
                        </span>
                    @endif

                    @if (auth()->user()?->hasRole('KEUANGAN'))
                        <x-filament::button 
                            x-on:click="if (confirm('Apakah Anda yakin ingin menarik & menyimpan data laporan honor ekskur bulan ini?')) { $wire.ajukanKeKeuangan() }"
                            icon="heroicon-o-arrow-path" color="success" size="sm" wire:loading.attr="disabled" wire:target="ajukanKeKeuangan">
                            Tarik & Simpan Data
                        </x-filament::button>
                    @endif
                    
                    <span class="lkp-count-badge">{{ count($this->laporanData) }} data</span>
                </div>
            </div>

            @if (count($this->laporanData) === 0)
                <div class="lkp-empty">
                    <svg width="40" height="40" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4"/>
                    </svg>
                    Tidak ada data untuk filter yang dipilih.
                </div>
            @else
                <div style="overflow-x:auto;">
                    <table class="lkp-table">
                        <thead>
                            <tr>
                                <th style="padding-left:20px;width:36px;">#</th>
                                <th>Unit</th>
                                <th>Ekstrakurikuler</th>
                                <th>Kelas</th>
                                <th>Pelatih / Guru Pendukung</th>
                                @foreach (range(1, 7) as $p)
                                    <th class="center">P{{ $p }}</th>
                                @endforeach
                                <th class="center">Total Pertemuan</th>
                                <th class="right">Fee / Pertemuan</th>
                                <th class="right" style="padding-right:20px;">Total Fee</th>
                                <th class="table-action-heading">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($this->laporanData as $row)
                                @php
                                    $ekskurLokal  = $this->getEkskurLokal($row['ekskul_id'] ?? '', $row['ekstrakurikuler'] ?? '', $row['unit'] ?? null);
                                    $feePertemuan = $ekskurLokal['fee_pertemuan'] ?? null;
                                    $totalFee     = $this->hitungTotalFee($row);
                                @endphp
                                <tr>
                                    <td style="padding-left:20px;color:#9ca3af;font-size:11px;">{{ $row['no'] ?? $loop->iteration }}</td>
                                    <td><span class="lkp-badge-unit">{{ $row['unit'] ?? '-' }}</span></td>
                                    <td class="table-readable-text" style="font-weight:600;">{{ $row['ekstrakurikuler'] ?? '-' }}</td>
                                    <td class="table-readable-text" style="font-size:11.5px;color:#6b7280;">{{ $row['nama_kelas'] ?? '-' }}</td>
                                    <td class="table-readable-text" style="">{{ $row['guru_aktor_pendukung'] ?? '-' }}</td>

                                    @foreach (range(1, 7) as $p)
                                        @php
                                            $tanggalJam      = $row["tanggal_jam_p{$p}"] ?? null;
                                            $siswaHadir      = $row["siswa_hadir_p{$p}"] ?? null;
                                            $detailPertemuan = collect($row['detail_pertemuan'] ?? [])->firstWhere('pertemuan_ke', $p);
                                        @endphp
                                        <td class="lkp-p-cell">
                                            @if ($tanggalJam)
                                                <div class="lkp-p-cell-clickable"
                                                    onclick="lkpOpenModal(this)"
                                                    data-title="Pertemuan {{ $p }} — {{ $row['ekstrakurikuler'] ?? '' }}"
                                                    data-subtitle="{{ $row['nama_kelas'] ?? '' }} · {{ $row['guru_aktor_pendukung'] ?? '' }}"
                                                    data-detail='@json($detailPertemuan ?? [])'
                                                    title="Klik untuk detail">
                                                    <div class="lkp-p-date">{{ $tanggalJam }}</div>
                                                    <span class="lkp-badge-siswa">{{ $siswaHadir ?? 0 }} siswa</span>
                                                </div>
                                            @else
                                                <span class="lkp-p-empty">—</span>
                                            @endif
                                        </td>
                                    @endforeach

                                    <td style="text-align:center;">
                                        <span class="lkp-badge-count">{{ $row['total_pertemuan'] ?? 0 }}×</span>
                                    </td>
                                    <td style="text-align:right;white-space:nowrap;">
                                        @if ($feePertemuan !== null)
                                            Rp {{ number_format($feePertemuan, 0, ',', '.') }}
                                        @else
                                            <span class="lkp-fee-unset">belum diset</span>
                                        @endif
                                    </td>
                                    <td style="text-align:right;white-space:nowrap;padding-right:20px;">
                                        @if ($totalFee !== null && $totalFee > 0)
                                            <span class="lkp-fee-total">Rp {{ number_format($totalFee, 0, ',', '.') }}</span>
                                        @else
                                            <span class="lkp-p-empty">—</span>
                                        @endif
                                    </td>
                                    <td class="table-action-cell">
                                        @if (!empty($row['link_absensi']))
                                            <x-table-row-actions><a href="{{ $row['link_absensi'] }}" target="_blank" class="lkp-link">
                                                <svg width="12" height="12" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/>
                                                </svg>
                                                Lihat
                                            </a></x-table-row-actions>
                                        @else
                                            <span class="lkp-p-empty">—</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                        @php $grandTotalFee = collect($this->laporanData)->sum(fn($r) => $this->hitungTotalFee($r) ?? 0); @endphp
                        @if ($grandTotalFee > 0)
                            <tfoot>
                                <tr>
                                    <td colspan="14" style="text-align:right;color:#374151;">Grand Total Fee</td>
                                    <td style="text-align:right;padding-right:20px;color:#15803d;">Rp {{ number_format($grandTotalFee, 0, ',', '.') }}</td>
                                    <td></td>
                                </tr>
                            </tfoot>
                        @endif
                    </table>
                </div>
            @endif
        </div>
    @endif

    {{-- Modal --}}
    <div id="lkpModalOverlay" class="lkp-modal-overlay" onclick="lkpCloseOnOverlay(event)">
        <div class="lkp-modal" role="dialog" aria-modal="true" aria-labelledby="lkpModalTitle">
            <div class="lkp-modal-head">
                <div>
                    <p class="lkp-modal-head-title" id="lkpModalTitle">Detail Pertemuan</p>
                    <p class="lkp-modal-head-sub" id="lkpModalSubtitle"></p>
                </div>
                <button class="lkp-modal-close" onclick="lkpCloseModal()" aria-label="Tutup">
                    <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>
            <div class="lkp-modal-body"><div id="lkpModalContent"></div></div>
        </div>
    </div>

</div>
</x-filament-panels::page>

@push('scripts')
<script>
    function lkpOpenModal(el){
        const title=el.dataset.title||'Detail Pertemuan',subtitle=el.dataset.subtitle||'';
        let d={};try{d=JSON.parse(el.dataset.detail||'{}')}catch(e){}
        document.getElementById('lkpModalTitle').textContent=title;
        document.getElementById('lkpModalSubtitle').textContent=subtitle;
        document.getElementById('lkpModalContent').innerHTML=lkpBuildDetail(d);
        document.getElementById('lkpModalOverlay').classList.add('open');
        document.body.style.overflow='hidden';
    }
    function lkpCloseModal(){
        document.getElementById('lkpModalOverlay').classList.remove('open');
        document.body.style.overflow='';
    }
    function lkpCloseOnOverlay(e){if(e.target===document.getElementById('lkpModalOverlay'))lkpCloseModal();}
    document.addEventListener('keydown',e=>{if(e.key==='Escape')lkpCloseModal();});
    function lkpEsc(s){if(!s)return'';return String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');}
    function lkpStatusBadge(s){
        if(!s)return'<span style="color:#d1d5db">—</span>';
        const v=s.toLowerCase();
        if(v==='hadir')return'<span class="lkp-status-hadir">Hadir</span>';
        if(v==='absen'||v==='tidak hadir')return'<span class="lkp-status-absen">Absen</span>';
        return`<span class="lkp-status-other">${lkpEsc(s)}</span>`;
    }
    function lkpBuildDetail(d){
        if(!d||!Object.keys(d).length)return'<p style="text-align:center;color:#9ca3af;padding:32px 0;font-size:13px;">Tidak ada data detail.</p>';
        
        let approvalLabel = d.approval_status ?? '—';
        if(d.approval_status === 'resubmitted'){
            approvalLabel = '<span style="color:#d97706; font-weight:bold;">🔄 Resubmitted (Pengajuan Ulang)</span>';
        } else if(d.approval_status === 'pending'){
            approvalLabel = '<span style="color:#2563eb; font-weight:bold;">Pending</span>';
        } else if(d.approval_status === 'approve_finance'){
            approvalLabel = '<span style="color:#16a34a; font-weight:bold;">Approved by Finance</span>';
        } else if(d.approval_status === 'reject_finance'){
            approvalLabel = '<span style="color:#dc2626; font-weight:bold;">Rejected by Finance</span>';
        }

        const rows=[
            ['Pertemuan ke',d.pertemuan_ke??'—'],['Tanggal',d.tanggal??'—'],['Hari',d.hari??'—'],
            ['Jam Mulai',d.jam_mulai??'—'],['Jam Selesai',d.jam_selesai??'—'],['Tanggal & Jam',d.tanggal_jam??'—'],
            ['Siswa Hadir',d.siswa_hadir!=null?`<span class="lkp-badge-siswa" style="font-size:12px;">${d.siswa_hadir} siswa</span>`:'—'],
            ['Status Pelatih',lkpStatusBadge(d.status_pelatih)],['Guru Piket',lkpEsc(d.guru_piket_nama)||'—'],
            ['Status Approval WS-2', approvalLabel],
        ];

        if(d.catatan_reject){
            rows.push(['Alasan Tolak Sebelumnya', `<span style="color:#dc2626; font-style:italic; font-weight:bold;">${lkpEsc(d.catatan_reject)}</span>`]);
        }

        let html=`<table class="lkp-detail-table" style="margin-bottom:20px;"><thead><tr><th style="width:40%;">Keterangan</th><th>Nilai</th></tr></thead><tbody>${rows.map(([k,v])=>`<tr><td style="color:#6b7280;font-weight:600;">${lkpEsc(k)}</td><td>${v}</td></tr>`).join('')}</tbody></table>`;
        if(d.link_absensi)html+=`<div style="padding-top:4px;"><a href="${lkpEsc(d.link_absensi)}" target="_blank" class="lkp-link" style="font-size:13px;"><svg width="13" height="13" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>Lihat Absensi Siswa</a></div>`;
        return html;
    }
</script>
@endpush
