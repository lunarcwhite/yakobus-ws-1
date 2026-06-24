@php
// Akses record parent
$record = $getRecord();
// Ambil data child dari relasi dan urutkan berdasarkan jam mulai
$events = $record->rundownEventPersiapan()->orderBy('jam_mulai')->get();
@endphp

<style>
    /* Scope khusus agar tidak merusak tabel Filament lainnya */
    .vanilla-rundown-wrapper {
        padding: 1rem !important;
        width: 100% !important;
        flex-grow: 1 !important;
        display: block !important;
    }

    .vanilla-rundown-table {
        width: 100% !important;
        border-collapse: collapse !important;
        text-align: left !important;
        font-family: inherit !important;
        font-size: 0.875rem !important;
        border: 1px solid #e5e7eb !important;
        border-radius: 0.5rem !important;
        overflow: hidden !important;
        background-color: #fff !important;
    }

    .vanilla-rundown-table th,
    .vanilla-rundown-table td {
        padding: 0.75rem 1rem !important;
    }

    .vanilla-rundown-table thead {
        background-color: #f9fafb !important;
    }

    .vanilla-rundown-table th {
        border-bottom: 1px solid #e5e7eb !important;
        font-weight: 600 !important;
        color: #111827 !important;
        white-space: nowrap !important;
    }

    .vanilla-rundown-table td {
        border-bottom: 1px solid #e5e7eb !important;
        color: #4b5563 !important;
        vertical-align: middle !important;
        white-space: pre-line !important;
    }

    .vanilla-rundown-table tbody tr:last-child td {
        border-bottom: none !important;
    }

    .vanilla-rundown-time {
        font-family: monospace !important;
        font-weight: 500 !important;
        color: #111827 !important;
        white-space: nowrap !important;
    }

    .dark .vanilla-rundown-table {
        border-color: rgba(255, 255, 255, 0.1) !important;
        background-color: #111827 !important;
    }

    .dark .vanilla-rundown-table thead {
        background-color: rgba(255, 255, 255, 0.05) !important;
    }

    .dark .vanilla-rundown-table th {
        border-bottom-color: rgba(255, 255, 255, 0.1) !important;
        color: #f9fafb !important;
    }

    .dark .vanilla-rundown-table td {
        border-bottom-color: rgba(255, 255, 255, 0.05) !important;
        color: #d1d5db !important;
    }

    .dark .vanilla-rundown-time {
        color: #f9fafb !important;
    }
</style>

<div class="vanilla-rundown-wrapper">
    @if($events->isEmpty())
    <div style="font-size: 0.875rem; color: #6b7280; font-style: italic; text-align: center;">
        Belum ada aktivitas rundown untuk tanggal ini.
    </div>
    @else
    <table class="vanilla-rundown-table">
        <thead>
            <tr>
                <th style="width: 12%;">Target Mulai</th>
                <th style="width: 12%;">Target Selesai</th>
                <th style="width: 25%;">Aktivitas</th>
                <th style="width: 20%;">Materi</th>
                <th style="width: 12%;">Aktual Mulai</th>
                <th style="width: 12%;">Aktual Selesai</th>
                <th style="width: 7%; text-align: center;">Materi Tersampaikan</th>
            </tr>
        </thead>
        <tbody>
            @foreach($events as $item)
            @php
            $targetStart = $item->jam_mulai ? \Carbon\Carbon::parse($item->jam_mulai)->format('H:i') : '-';
            $targetEnd = $item->jam_selesai ? \Carbon\Carbon::parse($item->jam_selesai)->format('H:i') : '-';
            $aktualStart = $item->aktual_mulai ? \Carbon\Carbon::parse($item->aktual_mulai)->format('H:i') : $targetStart;
            $aktualEnd = $item->aktual_selesai ? \Carbon\Carbon::parse($item->aktual_selesai)->format('H:i') : $targetEnd;
            @endphp
            <tr>
                <td>
                    <div class="vanilla-rundown-time">{{ $targetStart }}</div>
                </td>
                <td>
                    <div class="vanilla-rundown-time">{{ $targetEnd }}</div>
                </td>
                <td>
                    <div style="font-weight: 500; color: #111827;">{{ $item->aktivitas }}</div>
                    @if($item->PIC || $item->lokasi)
                        <div style="font-size: 0.75rem; color: #6b7280; margin-top: 2px;">
                            @if($item->PIC) <span>PIC: {{ $item->PIC }}</span> @endif
                            @if($item->PIC && $item->lokasi) <span> | </span> @endif
                            @if($item->lokasi) <span>Lokasi: {{ $item->lokasi }}</span> @endif
                        </div>
                    @endif
                </td>
                <td>
                    {{ $item->daftarMateriPersiapan->materi ?? '-' }}
                </td>
                <td>
                    <div class="vanilla-rundown-time">{{ $aktualStart }}</div>
                </td>
                <td>
                    <div class="vanilla-rundown-time">{{ $aktualEnd }}</div>
                </td>
                <td style="text-align: center;">
                    @if($item->materi_tersampaikan)
                        <span style="color: #10b981; font-size: 1.25rem; font-weight: bold;">✓</span>
                    @else
                        <span style="color: #d1d5db; font-size: 1.25rem;">-</span>
                    @endif
                </td>
            </tr>
            @endforeach
        </tbody>
    </table>
    @endif
</div>
