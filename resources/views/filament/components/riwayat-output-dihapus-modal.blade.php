@php
    $deleted = $deleted ?? [];
    $event = $event ?? null;
@endphp

<div class="rod-modal-root">
    <style>
        .rod-modal-root {
            --rod-bg: #ffffff;
            --rod-card-bg: #f8fafc;
            --rod-border: #e2e8f0;
            --rod-text: #1e293b;
            --rod-text-muted: #64748b;
            --rod-danger: #b91c1c;
            --rod-danger-bg: #fef2f2;
            --rod-danger-border: #fecaca;
            --rod-primary: #1d4ed8;
            --rod-primary-bg: #eff6ff;

            display: flex;
            flex-direction: column;
            gap: 1rem;
            color: var(--rod-text);
            font-family: inherit;
        }

        .dark .rod-modal-root {
            --rod-bg: #0f172a;
            --rod-card-bg: #1e293b;
            --rod-border: #334155;
            --rod-text: #f8fafc;
            --rod-text-muted: #94a3b8;
            --rod-danger: #f87171;
            --rod-danger-bg: rgba(220, 38, 38, 0.15);
            --rod-danger-border: rgba(239, 68, 68, 0.3);
            --rod-primary: #60a5fa;
            --rod-primary-bg: rgba(37, 99, 235, 0.15);
        }

        .rod-banner {
            background-color: var(--rod-danger-bg);
            border: 1px solid var(--rod-danger-border);
            border-left: 4px solid var(--rod-danger);
            border-radius: 0.65rem;
            padding: 0.75rem 1rem;
            display: flex;
            flex-direction: column;
            gap: 0.35rem;
            font-size: 0.8rem;
        }

        .rod-banner-title {
            font-weight: 700;
            color: var(--rod-danger);
            display: flex;
            align-items: center;
            gap: 0.4rem;
            font-size: 0.85rem;
        }

        .rod-banner-desc {
            color: var(--rod-text);
            line-height: 1.4;
        }

        .rod-meta-row {
            display: flex;
            flex-wrap: wrap;
            gap: 0.5rem;
            margin-top: 0.25rem;
            font-size: 0.75rem;
        }

        .rod-badge {
            display: inline-flex;
            align-items: center;
            padding: 0.2rem 0.55rem;
            border-radius: 9999px;
            font-size: 0.72rem;
            font-weight: 600;
            background: rgba(0, 0, 0, 0.05);
            color: var(--rod-text);
        }
        .dark .rod-badge {
            background: rgba(255, 255, 255, 0.1);
        }

        .rod-table-wrapper {
            border: 1px solid var(--rod-border);
            border-radius: 0.65rem;
            overflow-x: auto;
            background-color: var(--rod-bg);
        }

        .rod-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.8rem;
            text-align: left;
        }

        .rod-table th {
            background-color: var(--rod-card-bg);
            border-bottom: 1px solid var(--rod-border);
            padding: 0.65rem 0.85rem;
            font-weight: 700;
            color: var(--rod-text);
            font-size: 0.75rem;
            text-transform: uppercase;
            letter-spacing: 0.03em;
        }

        .rod-table td {
            padding: 0.65rem 0.85rem;
            border-bottom: 1px solid var(--rod-border);
            vertical-align: top;
        }

        .rod-table tr:hover td {
            background-color: rgba(0, 0, 0, 0.02);
        }
        .dark .rod-table tr:hover td {
            background-color: rgba(255, 255, 255, 0.03);
        }

        .rod-output-title {
            font-weight: 700;
            color: var(--rod-danger);
            display: flex;
            align-items: baseline;
            gap: 0.35rem;
        }

        .rod-target-sub {
            font-size: 0.72rem;
            color: var(--rod-text-muted);
            margin-top: 0.15rem;
        }

        .rod-date-time {
            font-family: monospace;
            font-size: 0.75rem;
            color: var(--rod-text);
        }

        .rod-user-tag {
            font-weight: 600;
            font-size: 0.75rem;
            color: var(--rod-text);
        }

        .rod-empty-box {
            text-align: center;
            padding: 2rem 1rem;
            color: var(--rod-text-muted);
            font-size: 0.85rem;
        }
    </style>

    <div class="rod-banner">
        <div class="rod-banner-title">
            <span>🗑️</span>
            <span>Audit Log Output Kunci Dihapus Pasca-Desain</span>
        </div>
        <div class="rod-banner-desc">
            Output kunci di bawah ini sebelumnya terdaftar dalam fase perencanaan kegiatan, namun telah dihapus. Rekaman ini dipertahankan secara permanen melalui <strong>Activity Log</strong> untuk menjamin transparansi akuntabilitas dan rekonsiliasi evaluasi kinerja kuartal.
        </div>
        @if($event)
            <div class="rod-meta-row">
                <span class="rod-badge">Event: <strong>{{ $event->nama_kegiatan }}</strong></span>
                <span class="rod-badge">Program Kerja: <strong>{{ $event->programKerja?->nama_program_kerja ?? '-' }}</strong></span>
                <span class="rod-badge">Unit: <strong>{{ $event->programKerja?->organization?->nama_organization ?? '-' }}</strong></span>
            </div>
        @endif
    </div>

    @if(!empty($deleted))
        <div class="rod-table-wrapper">
            <table class="rod-table">
                <thead>
                    <tr>
                        <th style="width: 2.75rem; text-align: center;">No</th>
                        <th>Nama Output Kunci yang Dihapus</th>
                        <th style="width: 10rem;">Target Awal</th>
                        <th style="width: 11rem;">Waktu Penghapusan</th>
                        <th style="width: 10rem;">Dihapus Oleh</th>
                        <th style="width: 8rem; text-align: center;">Status</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($deleted as $index => $item)
                        <tr>
                            <td style="text-align: center; color: var(--rod-text-muted);">{{ $index + 1 }}</td>
                            <td>
                                <div class="rod-output-title">
                                    <span>🗑️</span>
                                    <span>{{ $item['nama_output'] }}</span>
                                </div>
                                <div class="rod-target-sub">Log ID: #{{ $item['id'] }}</div>
                            </td>
                            <td>
                                <span style="font-weight: 600;">{{ $item['target'] }}</span>
                            </td>
                            <td>
                                <span class="rod-date-time">{{ $item['deleted_at'] }}</span>
                            </td>
                            <td>
                                <span class="rod-user-tag">{{ $item['causer_name'] }}</span>
                            </td>
                            <td style="text-align: center;">
                                <span style="display: inline-block; padding: 0.15rem 0.5rem; border-radius: 9999px; font-size: 0.7rem; font-weight: 700; background: var(--rod-danger-bg); color: var(--rod-danger); border: 1px solid var(--rod-danger-border);">
                                    Dihapus
                                </span>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @else
        <div class="rod-empty-box">
            <span>Tidak ada riwayat output kunci yang dihapus untuk event ini.</span>
        </div>
    @endif
</div>
