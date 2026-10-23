@php
    $record = $record ?? (isset($getRecord) && is_callable($getRecord) ? $getRecord() : null);
    if (!isset($rekap)) {
        $rekap = $record ? $record->rincianPeserta()
            ->select('id_kategori_aktor', 'jenjang')
            ->selectRaw('count(*) as target')
            ->selectRaw('sum(case when kehadiran = 1 then 1 else 0 end) as aktual')
            ->groupBy('id_kategori_aktor', 'jenjang')
            ->with('kategoriAktor')
            ->get() : collect([]);
    }
    $hasProof = $record && !empty($record->bukti_kehadiran);
    $sasaranPesertas = $record ? $record->sasaranPeserta()->with('jenjang')->get() : collect([]);
    $hasSasaranPeserta = $sasaranPesertas->isNotEmpty();
    $hasRealisasiSasaran = $hasSasaranPeserta && $sasaranPesertas->whereNotNull('realisasi_peserta')->isNotEmpty();

    $totalSasaranTarget = $sasaranPesertas->sum('jumlah_peserta');
    $totalSasaranRealisasi = $sasaranPesertas->sum(fn($s) => $s->realisasi_peserta ?? 0);
    $persenSasaranTotal = $totalSasaranTarget > 0 && $hasRealisasiSasaran 
        ? round(($totalSasaranRealisasi / $totalSasaranTarget) * 100) 
        : null;
@endphp

<div class="rekap-container">
    <style>
        .rekap-container {
            padding: 20px;
            background-color: #ffffff;
            border: 1px solid #e5e7eb;
            border-radius: 12px;
            box-shadow: 0 1px 2px 0 rgba(0, 0, 0, 0.05);
            margin-bottom: 24px;
            color: #1f2937;
        }

        .dark .rekap-container {
            background-color: #1f2937;
            border-color: #374151;
            color: #f3f4f6;
        }

        .rekap-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            border-bottom: 1px solid #f3f4f6;
            padding-bottom: 12px;
            margin-bottom: 16px;
        }

        .dark .rekap-header {
            border-bottom-color: #374151;
        }

        .rekap-title {
            font-size: 16px;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .rekap-icon {
            width: 20px;
            height: 20px;
            color: #3b82f6;
        }

        .linimasa-notice {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 10px 14px;
            border-radius: 8px;
            font-size: 13px;
            line-height: 1.4;
            margin-bottom: 16px;
        }

        .linimasa-notice-success {
            background-color: #ecfdf5;
            border: 1px solid #a7f3d0;
            color: #065f46;
        }

        .dark .linimasa-notice-success {
            background-color: rgba(6, 95, 70, 0.2);
            border-color: rgba(167, 243, 208, 0.3);
            color: #6ee7b7;
        }

        .linimasa-notice-info {
            background-color: #eff6ff;
            border: 1px solid #bfdbfe;
            color: #1e40af;
        }

        .dark .linimasa-notice-info {
            background-color: rgba(30, 64, 175, 0.2);
            border-color: rgba(191, 219, 254, 0.3);
            color: #93c5fd;
        }

        .linimasa-notice-icon {
            width: 18px;
            height: 18px;
            flex-shrink: 0;
        }

        .rekap-table-wrapper {
            overflow-x: auto;
        }

        .rekap-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 14px;
            text-align: left;
        }

        .rekap-table th {
            padding: 12px;
            font-weight: 500;
            background-color: rgba(249, 250, 251, 0.5);
            border-bottom: 1px solid #e5e7eb;
            color: #374151;
        }

        .dark .rekap-table th {
            background-color: rgba(17, 24, 39, 0.3);
            border-bottom-color: #374151;
            color: #d1d5db;
        }

        .rekap-table td {
            padding: 12px;
            border-bottom: 1px solid #f3f4f6;
            color: #4b5563;
        }

        .dark .rekap-table td {
            border-bottom-color: #374151;
            color: #9ca3af;
        }

        .rekap-table tfoot td {
            padding: 12px;
            font-weight: 600;
            background-color: rgba(249, 250, 251, 0.7);
            border-top: 2px solid #e5e7eb;
            color: #111827;
        }

        .dark .rekap-table tfoot td {
            background-color: rgba(31, 41, 55, 0.6);
            border-top-color: #4b5563;
            color: #f3f4f6;
        }

        .rekap-table tr:hover {
            background-color: rgba(249, 250, 251, 0.5);
        }

        .dark .rekap-table tr:hover {
            background-color: rgba(55, 65, 81, 0.2);
        }

        .rekap-badge {
            display: inline-flex;
            align-items: center;
            padding: 2px 10px;
            border-radius: 9999px;
            font-size: 12px;
            font-weight: 600;
        }

        .badge-success {
            background-color: #dcfce7;
            color: #166534;
        }

        .dark .badge-success {
            background-color: rgba(22, 101, 52, 0.3);
            color: #4ade80;
        }

        .badge-primary {
            background-color: #dbeafe;
            color: #1e40af;
        }

        .dark .badge-primary {
            background-color: rgba(30, 64, 175, 0.3);
            color: #60a5fa;
        }

        .badge-warning {
            background-color: #fef3c7;
            color: #92400e;
        }

        .dark .badge-warning {
            background-color: rgba(217, 119, 6, 0.2);
            color: #fcd34d;
        }

        .rekap-empty {
            font-size: 14px;
            color: #6b7280;
            font-style: italic;
        }

        .dark .rekap-empty {
            color: #9ca3af;
        }

        .rekap-action-btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 4px 10px;
            font-size: 12px;
            font-weight: 600;
            color: #2563eb;
            background-color: #eff6ff;
            border: 1px solid #bfdbfe;
            border-radius: 6px;
            cursor: pointer;
            transition: all 0.15s ease-in-out;
        }

        .rekap-action-btn:hover {
            background-color: #dbeafe;
            border-color: #93c5fd;
            color: #1d4ed8;
        }

        .dark .rekap-action-btn {
            color: #93c5fd;
            background-color: rgba(37, 99, 235, 0.15);
            border-color: rgba(147, 197, 253, 0.3);
        }

        .dark .rekap-action-btn:hover {
            background-color: rgba(37, 99, 235, 0.25);
            border-color: rgba(147, 197, 253, 0.5);
            color: #bfdbfe;
        }

        .rekap-action-btn-icon {
            width: 14px;
            height: 14px;
        }
    </style>

    <div class="rekap-header">
        <h3 class="rekap-title">
            <svg class="rekap-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01" />
            </svg>
            @if($rekap->isNotEmpty())
                Rekap Jumlah Kehadiran Peserta (Rincian)
            @elseif($hasSasaranPeserta)
                Rekap Target & Realisasi Peserta
            @else
                Rekap Kehadiran Peserta
            @endif
        </h3>
        @if(isset($this) && method_exists($this, 'viewDetailPelaksanaanAction') && $rekap->isNotEmpty())
            <button type="button" 
                class="rekap-action-btn"
                x-on:click="$wire.mountAction('viewDetailPelaksanaan', { tab: 'peserta' })"
                title="Lihat rincian data peserta">
                <svg class="rekap-action-btn-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                </svg>
                <span>Detail</span>
            </button>
        @endif
    </div>

    @if($hasProof)
        <div class="linimasa-notice linimasa-notice-success">
            <svg class="linimasa-notice-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
            <div>
                <strong>Bukti Kehadiran Terunggah:</strong> Kegiatan linimasa <em>"Update kehadiran peserta"</em> telah berstatus <strong>Selesai</strong> (Aktual Selesai: Ya).
            </div>
        </div>
    @elseif($hasRealisasiSasaran)
        <div class="linimasa-notice linimasa-notice-success">
            <svg class="linimasa-notice-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
            <div>
                <strong>Realisasi Peserta Terisi:</strong> Realisasi kehadiran peserta telah dicatat (Total: <strong>{{ number_format($totalSasaranRealisasi, 0, ',', '.') }}</strong> dari <strong>{{ number_format($totalSasaranTarget, 0, ',', '.') }}</strong> peserta). Kegiatan linimasa <em>"Update kehadiran peserta"</em> berstatus <strong>Selesai</strong>.
            </div>
        </div>
    @else
        <div class="linimasa-notice linimasa-notice-info">
            <svg class="linimasa-notice-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
            <div>
                @if($hasSasaranPeserta)
                    <strong>Pencatatan Kehadiran:</strong> Silakan klik tombol <strong>"Input Realisasi Peserta"</strong> atau <strong>"Salin Target ke Realisasi"</strong> di atas untuk mencatat realisasi kehadiran peserta, atau unggah berkas bukti absensi via <strong>"Upload Bukti Kehadiran"</strong> agar kegiatan linimasa selesai.
                @else
                    <strong>Syarat Penyelesaian Linimasa:</strong> Silakan klik tombol <strong>"Upload Bukti Kehadiran"</strong> di atas untuk mengunggah berkas bukti absensi peserta agar kegiatan <em>"Update kehadiran peserta"</em> di linimasa otomatis berstatus <strong>Selesai (Aktual Selesai: Ya)</strong>.
                @endif
            </div>
        </div>
    @endif

    @if($rekap->isNotEmpty())
        {{-- Mode A: Peserta Dirincikan (Detail Nama) --}}
        <div class="rekap-table-wrapper">
            <table class="rekap-table table-readable-headings">
                <thead>
                    <tr>
                        <th>Kategori</th>
                        <th>Jenjang</th>
                        <th style="text-align: center;">Target</th>
                        <th style="text-align: center;">Aktual Kehadiran</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($rekap as $item)
                    <tr>
                        <td class="table-readable-text" style="font-weight: 500; color: inherit;">{{ $item->kategoriAktor?->kategori ?? '-' }}</td>
                        <td class="table-readable-text">{{ $item->jenjang ?? '-' }}</td>
                        <td style="text-align: center; font-weight: 600;">{{ $item->target }}</td>
                        <td style="text-align: center;">
                            <span class="rekap-badge {{ $item->aktual == $item->target ? 'badge-success' : 'badge-primary' }}">
                                {{ $item->aktual }}
                            </span>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @elseif($hasSasaranPeserta)
        {{-- Mode B: Peserta Tidak Dirincikan (Sistem Sasaran Global) --}}
        <div class="rekap-table-wrapper">
            <table class="rekap-table table-readable-headings">
                <thead>
                    <tr>
                        <th>Jenjang Sasaran</th>
                        <th style="text-align: center;">Target Peserta</th>
                        <th style="text-align: center;">Realisasi Kehadiran</th>
                        <th style="text-align: center;">Persentase</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($sasaranPesertas as $sp)
                    @php
                        $hasItemRealisasi = $sp->realisasi_peserta !== null;
                        $itemPersen = $hasItemRealisasi && $sp->jumlah_peserta > 0
                            ? round(($sp->realisasi_peserta / $sp->jumlah_peserta) * 100)
                            : null;
                    @endphp
                    <tr>
                        <td class="table-readable-text" style="font-weight: 500; color: inherit;">
                            Jenjang {{ $sp->jenjang?->jenjang ?? '-' }}
                        </td>
                        <td style="text-align: center; font-weight: 600;">
                            {{ number_format($sp->jumlah_peserta ?? 0, 0, ',', '.') }} Peserta
                        </td>
                        <td style="text-align: center;">
                            @if($hasItemRealisasi)
                                <span class="rekap-badge {{ $sp->realisasi_peserta >= $sp->jumlah_peserta ? 'badge-success' : 'badge-primary' }}">
                                    {{ number_format($sp->realisasi_peserta, 0, ',', '.') }} Peserta
                                </span>
                            @else
                                <span class="rekap-badge badge-warning">
                                    Belum diisi
                                </span>
                            @endif
                        </td>
                        <td style="text-align: center; font-weight: 500;">
                            {{ $itemPersen !== null ? "{$itemPersen}%" : '-' }}
                        </td>
                    </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr>
                        <td>Total Keseluruhan</td>
                        <td style="text-align: center;">{{ number_format($totalSasaranTarget, 0, ',', '.') }} Peserta</td>
                        <td style="text-align: center;">
                            @if($hasRealisasiSasaran)
                                <span class="rekap-badge {{ $totalSasaranRealisasi >= $totalSasaranTarget ? 'badge-success' : 'badge-primary' }}">
                                    {{ number_format($totalSasaranRealisasi, 0, ',', '.') }} Peserta
                                </span>
                            @else
                                <span class="rekap-badge badge-warning">Belum diisi</span>
                            @endif
                        </td>
                        <td style="text-align: center;">
                            {{ $persenSasaranTotal !== null ? "{$persenSasaranTotal}%" : '-' }}
                        </td>
                    </tr>
                </tfoot>
            </table>
        </div>
    @else
        <p class="rekap-empty">Belum ada data sasaran atau rincian peserta untuk event ini.</p>
    @endif
</div>