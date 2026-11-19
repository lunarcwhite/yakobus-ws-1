@php
    $record = $getRecord();
    $rekap = \App\Models\RundownEventFrekuensiPersiapan::query()
        ->join('rundown_tanggal_frekuensi_persiapans', 'rundown_event_frekuensi_persiapans.id_tanggal_rundown_persiapan', '=', 'rundown_tanggal_frekuensi_persiapans.id')
        ->where('rundown_tanggal_frekuensi_persiapans.id_tgl_frekuensi', $record->id)
        ->select('rundown_tanggal_frekuensi_persiapans.tanggal as tanggal_rundown')
        ->selectRaw('count(*) as total_kegiatan')
        ->selectRaw('sum(case when materi_tersampaikan = 1 then 1 else 0 end) as aktual_selesai')
        ->groupBy('rundown_tanggal_frekuensi_persiapans.tanggal')
        ->get();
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
            color: #f59e0b;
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
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
            Rekap Realisasi Rundown (Materi Tersampaikan)
        </h3>
        @if(isset($this) && method_exists($this, 'viewDetailPelaksanaanAction'))
            <button type="button" 
                class="rekap-action-btn"
                x-on:click="$wire.mountAction('viewDetailPelaksanaan', { tab: 'rundown' })"
                title="Lihat rincian realisasi rundown">
                <svg class="rekap-action-btn-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                </svg>
                <span>Detail</span>
            </button>
        @endif
    </div>

    @if($rekap->isEmpty())
        <p class="rekap-empty">Belum ada data rundown untuk menghitung rekap.</p>
    @else
        <div class="rekap-table-wrapper">
            <table class="rekap-table table-readable-headings">
                <thead>
                    <tr>
                        <th>Hari / Tanggal</th>
                        <th style="text-align: center;">Total Kegiatan</th>
                        <th style="text-align: center;">Materi Tersampaikan</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($rekap as $item)
                        <tr>
                            <td style="font-weight: 500; color: inherit;">
                                {{ \Carbon\Carbon::parse($item->tanggal_rundown)->format('l, d F Y') }}
                            </td>
                            <td style="text-align: center; font-weight: 600;">{{ $item->total_kegiatan }}</td>
                            <td style="text-align: center;">
                                <span class="rekap-badge {{ $item->aktual_selesai == $item->total_kegiatan ? 'badge-success' : 'badge-primary' }}">
                                    {{ \App\Utils\Event\PelaksanaanDetailHelper::formatPenyampaianMateri((int) $item->aktual_selesai, (int) $item->total_kegiatan) }}
                                </span>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
