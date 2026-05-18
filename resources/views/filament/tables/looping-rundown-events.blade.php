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
        /* Perbaikan Krusial: Ambil seluruh lebar yang tersedia */
        width: 100% !important;
        /* Memaksa kontainer Flexbox induk (induk Panel Filament) untuk melebarkan kita */
        flex-grow: 1 !important;
        /* Memastikan konten di dalamnya berada di baris baru */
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
        /* Background putih bersih */
    }

    /* Mengembalikan padding yang dihilangkan oleh reset Tailwind Preflight */
    .vanilla-rundown-table th,
    .vanilla-rundown-table td {
        padding: 0.75rem 1rem !important;
    }

    .vanilla-rundown-table thead {
        background-color: #f9fafb !important;
        /* Background abu-abu muda */
    }

    .vanilla-rundown-table th {
        border-bottom: 1px solid #e5e7eb !important;
        font-weight: 600 !important;
        color: #111827 !important;
        white-space: nowrap !important;
        /* Header tidak patah baris */
    }

    .vanilla-rundown-table td {
        border-bottom: 1px solid #e5e7eb !important;
        color: #4b5563 !important;
        vertical-align: top !important;
        /* Mempertahankan baris baru jika ada di input Textarea */
        white-space: pre-line !important;
    }

    /* Menghilangkan garis bawah pada baris terakhir */
    .vanilla-rundown-table tbody tr:last-child td {
        border-bottom: none !important;
    }

    /* Styling khusus untuk Kolom Waktu */
    .vanilla-rundown-time {
        font-family: monospace !important;
        font-weight: 500 !important;
        color: #111827 !important;
        white-space: nowrap !important;
    }

    /* Styling untuk meta-data kecil (PIC, Lokasi, Materi) */
    .vanilla-rundown-metadata {
        font-size: 0.75rem !important;
        color: #6b7280 !important;
        margin-top: 0.25rem !important;
    }

    .vanilla-rundown-metadata strong {
        color: #4b5563 !important;
    }

    /* Dukungan Dark Mode Bawaan Filament */
    .dark .vanilla-rundown-table {
        border-color: rgba(255, 255, 255, 0.1) !important;
        background-color: #111827 !important;
        /* Background gelap */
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

    .dark .vanilla-rundown-metadata strong {
        color: #d1d5db !important;
    }

    .dark .vanilla-rundown-metadata {
        color: rgba(209, 213, 219, 0.8) !important;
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
                <th style="width: 15%;">Waktu</th>
                <th style="width: 30%;">Aktivitas</th>
                <th style="width: 20%;">PIC</th>
                <th style="width: 20%;">Lokasi</th>
                <th style="width: 30%;">Materi</th>
            </tr>
        </thead>
        <tbody>
            @foreach($events as $item)
            @php
            // Format jam agar rapi
            $start = \Carbon\Carbon::parse($item->jam_mulai)->format('H:i');
            $end = \Carbon\Carbon::parse($item->jam_selesai)->format('H:i');
            @endphp
            <tr>
                <td>
                    <div class="vanilla-rundown-time">{{ $start }} - {{ $end }}</div>
                </td>
                <td>
                    <div style="font-weight: 500; color: #111827;">{{ $item->aktivitas }}</div>
                </td>
                <td>
                    {{ $item->PIC ?? '-' }}
                </td>
                <td>
                    {{ $item->lokasi ?? '-' }}

                </td>
                <td>
                    {{ $item->daftarMateriPersiapan->materi ?? '-' }}
                </td>
            </tr>
            @endforeach
        </tbody>
    </table>
    @endif
</div>