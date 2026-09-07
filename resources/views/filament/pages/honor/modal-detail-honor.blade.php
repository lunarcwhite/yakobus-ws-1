<div class="honor-detail-container">
    <style>
        .honor-detail-container {
            display: flex;
            flex-direction: column;
            gap: 1.25rem;
            font-size: 0.875rem;
            color: var(--text-color, #1f2937);
        }
        :root.dark .honor-detail-container, .dark .honor-detail-container {
            color: var(--text-color-dark, #f3f4f6);
        }
        .honor-grid-2 {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 0.875rem;
        }
        .honor-card {
            background-color: var(--bg-card, #f9fafb);
            border: 1px solid var(--border-card, #e5e7eb);
            border-radius: 0.75rem;
            padding: 0.875rem 1rem;
        }
        :root.dark .honor-card, .dark .honor-card {
            background-color: var(--bg-card-dark, #1f2937);
            border-color: var(--border-card-dark, #374151);
        }
        .honor-label {
            font-size: 0.75rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: #6b7280;
            margin-bottom: 0.25rem;
            font-weight: 600;
        }
        :root.dark .honor-label, .dark .honor-label {
            color: #9ca3af;
        }
        .honor-value {
            font-size: 0.95rem;
            font-weight: 600;
        }
        .honor-badge {
            display: inline-flex;
            align-items: center;
            padding: 0.2rem 0.6rem;
            border-radius: 9999px;
            font-size: 0.75rem;
            font-weight: 600;
        }
        .honor-badge-info { background-color: #dbeafe; color: #1e40af; }
        .honor-badge-success { background-color: #dcfce7; color: #166534; }
        .honor-badge-warning { background-color: #fef3c7; color: #92400e; }
        .honor-badge-danger { background-color: #fee2e2; color: #991b1b; }
        .honor-badge-purple { background-color: #f3e8ff; color: #6b21a8; }
        .honor-badge-teal { background-color: #ccfbf1; color: #115e59; }
        :root.dark .honor-badge-info { background-color: #1e3a8a; color: #bfdbfe; }
        :root.dark .honor-badge-success { background-color: #14532d; color: #bbf7d0; }
        :root.dark .honor-badge-warning { background-color: #78350f; color: #fde68a; }
        :root.dark .honor-badge-danger { background-color: #7f1d1d; color: #fecaca; }
        :root.dark .honor-badge-purple { background-color: #581c87; color: #e9d5ff; }
        :root.dark .honor-badge-teal { background-color: #134e4a; color: #99f6e4; }
        .honor-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.8125rem;
        }
        .honor-table th {
            text-align: left;
            padding: 0.5rem 0.75rem;
            background-color: var(--th-bg, #f3f4f6);
            color: #4b5563;
            font-weight: 600;
            border-bottom: 1px solid #e5e7eb;
        }
        :root.dark .honor-table th {
            background-color: #374151;
            color: #d1d5db;
            border-color: #4b5563;
        }
        .honor-table td {
            padding: 0.5rem 0.75rem;
            border-bottom: 1px solid #e5e7eb;
        }
        :root.dark .honor-table td {
            border-color: #374151;
        }
        .honor-alert {
            padding: 0.75rem 1rem;
            border-radius: 0.5rem;
            font-size: 0.8125rem;
        }
        .honor-alert-amber {
            background-color: #fffbeb;
            border: 1px solid #fef3c7;
            color: #92400e;
        }
        :root.dark .honor-alert-amber {
            background-color: #451a03;
            border-color: #78350f;
            color: #fde68a;
        }
        .honor-alert-red {
            background-color: #fef2f2;
            border: 1px solid #fee2e2;
            color: #991b1b;
        }
        :root.dark .honor-alert-red {
            background-color: #450a0a;
            border-color: #7f1d1d;
            color: #fecaca;
        }
    </style>

    {{-- Main Info Cards --}}
    <div class="honor-grid-2">
        <div class="honor-card">
            <div class="honor-label">Pegawai / Pelatih</div>
            <div class="honor-value">{{ $record->nama_employee ?? '-' }}</div>
            <div style="font-size: 0.75rem; color: #6b7280; margin-top: 0.25rem;">
                Unit: <span class="font-semibold">{{ $record->unit ?? '-' }}</span> | Bulan: <span class="font-semibold">{{ \App\Enums\Bulan::fromInt((int)$record->bulan) }}</span>
            </div>
        </div>

        <div class="honor-card">
            <div class="honor-label">Kegiatan & Sumber Data</div>
            <div class="honor-value">{{ $record->kegiatan ?? '-' }}</div>
            <div style="margin-top: 0.35rem;">
                @php
                    $sourceBadgeClass = match($record->source) {
                        'Ekskur' => 'honor-badge-warning',
                        'Bina Prestasi Akademik' => 'honor-badge-success',
                        'Bina Prestasi Non-Akademik' => 'honor-badge-purple',
                        'Pendalaman Materi' => 'honor-badge-teal',
                        default => 'honor-badge-info',
                    };
                    $sourceLabel = match($record->source) {
                        'Ekskur' => 'Ekskul (WS-2)',
                        'Bina Prestasi Akademik' => 'Binpres Akademik (WS-2)',
                        'Bina Prestasi Non-Akademik' => 'Binpres Non-Akademik (WS-2)',
                        'Pendalaman Materi' => 'Pendalaman Materi (WS-2)',
                        default => 'Non-Ekskur (Internal)',
                    };
                @endphp
                <span class="honor-badge {{ $sourceBadgeClass }}">{{ $sourceLabel }}</span>
            </div>
        </div>
    </div>

    {{-- Financial Breakdown Card --}}
    <div class="honor-card">
        <div class="honor-label">Rincian Keuangan</div>
        <div class="honor-grid-2" style="margin-top: 0.5rem;">
            <div>
                <span style="color: #6b7280; font-size: 0.8rem;">Tanggal Pertemuan:</span>
                <div style="font-weight: 600; display: flex; align-items: center; gap: 0.5rem; flex-wrap: wrap;">
                    <span>{{ $record->tanggal ?? '-' }}</span>
                    @if ($record->honorable && $record->honorable->waktu_pertemuan)
                        <span class="honor-badge honor-badge-info" style="font-size: 0.75rem;">
                            🕒 {{ $record->honorable->waktu_pertemuan }}
                        </span>
                    @endif
                </div>
            </div>
            <div>
                <span style="color: #6b7280; font-size: 0.8rem;">Honor Pokok:</span>
                <div style="font-weight: 600;">Rp {{ number_format($record->fee, 0, ',', '.') }}</div>
            </div>
            <div>
                <span style="color: #6b7280; font-size: 0.8rem;">Uang Transport:</span>
                <div style="font-weight: 600;">
                    @if ($record->transport)
                        <span class="honor-badge honor-badge-success">+ Rp 60.000</span>
                    @else
                        <span style="color: #9ca3af;">Rp 0 (Tidak ada)</span>
                    @endif
                </div>
            </div>
            <div>
                <span style="color: #6b7280; font-size: 0.8rem;">Total Pembayaran:</span>
                <div style="font-weight: 700; font-size: 1.1rem; color: #16a34a;">
                    Rp {{ number_format($record->total_amount, 0, ',', '.') }}
                </div>
            </div>
        </div>
    </div>

    {{-- Sibling Coaches (Multi-coach Session) --}}
    @if ($siblings->count() > 1)
        <div class="honor-card">
            <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 0.5rem;">
                <div class="honor-label" style="margin-bottom: 0;">👥 Pelatih Pada Sesi Ini ({{ $siblings->count() }} Orang)</div>
                <span class="honor-badge honor-badge-warning">Sesi Bersama</span>
            </div>
            <p style="font-size: 0.75rem; color: #6b7280; margin-bottom: 0.75rem;">
                Bukti presensi berlaku bersama untuk seluruh pelatih pada sesi ini. Persetujuan atau penolakan Keuangan akan otomatis berlaku serentak.
            </p>
            <div style="overflow-x: auto; border: 1px solid #e5e7eb; border-radius: 0.5rem;">
                <table class="honor-table">
                    <thead>
                        <tr>
                            <th>Nama Pelatih</th>
                            <th>Honor</th>
                            <th>Transport</th>
                            <th>Total</th>
                            <th>Status Approval</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($siblings as $sib)
                            <tr style="{{ $sib->id === $record->id ? 'background-color: rgba(59, 130, 246, 0.08); font-weight: 600;' : '' }}">
                                <td>
                                    {{ $sib->nama_employee ?? '-' }}
                                    @if ($sib->id === $record->id)
                                        <span style="font-size: 0.7rem; color: #2563eb;">(Record Ini)</span>
                                    @endif
                                </td>
                                <td>Rp {{ number_format($sib->fee, 0, ',', '.') }}</td>
                                <td>{{ $sib->transport ? '+Rp 60.000' : '-' }}</td>
                                <td style="color: #16a34a; font-weight: 600;">Rp {{ number_format($sib->total_amount, 0, ',', '.') }}</td>
                                <td>
                                    @php
                                        $sibStatusLabel = is_object($sib->status_approval) ? $sib->status_approval->getLabel() : $sib->status_approval;
                                    @endphp
                                    <span style="font-size: 0.75rem;">{{ $sibStatusLabel }}</span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    {{-- Rejection History / Note --}}
    @if ($record->catatan || ($record->honorable && $record->honorable->catatan_reject_api))
        <div class="honor-alert honor-alert-red">
            <div style="font-weight: 700; margin-bottom: 0.25rem;">⚠️ Catatan / Alasan Penolakan:</div>
            <div>{{ $record->catatan ?? $record->honorable->catatan_reject_api }}</div>
        </div>
    @endif

    {{-- Evidence Section --}}
    @php
        $buktiUrl = null;
        if ($record->source === 'Non-Ekskur') {
            $bukti = $record->honorable?->bukti;
            $buktiUrl = $bukti ? \Illuminate\Support\Facades\Storage::url($bukti) : null;
        } else {
            $link = $record->honorable?->link_absensi;
            if (!empty($link)) {
                if (str_starts_with($link, 'http://') || str_starts_with($link, 'https://')) {
                    $buktiUrl = $link;
                } else {
                    $baseUrl = rtrim(config('app.ws2_url'), '/');
                    if (str_ends_with($baseUrl, '/api')) {
                        $baseUrl = substr($baseUrl, 0, -4);
                    }
                    $buktiUrl = $baseUrl . '/' . ltrim($link, '/');
                }
            }
        }
    @endphp

    <div class="honor-card" style="display: flex; align-items: center; justify-content: space-between;">
        <div>
            <div class="honor-label">Bukti Presensi / Kehadiran</div>
            <div style="font-size: 0.8125rem; color: #6b7280;">
                {{ $buktiUrl ? 'Dokumen/foto presensi tersedia.' : 'Tidak ada link/file bukti yang dilampirkan.' }}
            </div>
        </div>
        @if ($buktiUrl)
            <a href="{{ $buktiUrl }}" target="_blank" rel="noopener noreferrer" 
               style="display: inline-flex; align-items: center; gap: 0.35rem; padding: 0.45rem 0.85rem; background-color: #2563eb; color: #ffffff; border-radius: 0.5rem; font-size: 0.8rem; font-weight: 600; text-decoration: none;">
                <svg xmlns="http://www.w3.org/2000/svg" style="width: 1rem; height: 1rem;" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" />
                </svg>
                Buka Bukti Presensi
            </a>
        @endif
    </div>
</div>
