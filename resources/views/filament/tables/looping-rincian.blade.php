<style>
    /* Scope khusus agar tidak merusak tabel Filament lainnya */
    .vanilla-rincian-wrapper {
        padding: 1rem !important;
        /* Perbaikan Krusial: Ambil seluruh lebar yang tersedia */
        width: 100% !important;
        /* Memaksa kontainer Flexbox induk (induk Panel Filament) untuk melebarkan kita */
        flex-grow: 1 !important;
        /* Memastikan konten di dalamnya berada di baris baru */
        display: block !important;
    }

    .vanilla-rincian-table {
        width: 100% !important;
        border-collapse: collapse !important;
        text-align: left !important;
        font-family: inherit !important;
        font-size: 0.875rem !important;
        border: 1px solid #e5e7eb !important;
        border-radius: 0.5rem !important;
        overflow: hidden !important;
    }

    /* Mengembalikan padding yang dihilangkan oleh Tailwind Preflight */
    .vanilla-rincian-table th,
    .vanilla-rincian-table td {
        padding: 0.75rem 1rem !important;
    }

    .vanilla-rincian-table thead {
        background-color: #f9fafb !important;
    }

    .vanilla-rincian-table th {
        border-bottom: 1px solid #e5e7eb !important;
        font-weight: 600 !important;
        color: #111827 !important;
    }

    .vanilla-rincian-table td {
        border-bottom: 1px solid #e5e7eb !important;
        color: #4b5563 !important;
        vertical-align: top !important;
        /* Mempertahankan baris baru dari textarea */
        white-space: pre-line !important;
    }

    /* Menghilangkan garis bawah pada baris terakhir */
    .vanilla-rincian-table tbody tr:last-child td {
        border-bottom: none !important;
    }

    /* CSS murni untuk Badge Status */
    .vanilla-badge {
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        padding: 0.25rem 0.5rem !important;
        font-size: 0.75rem !important;
        font-weight: bold !important;
        border-radius: 0.375rem !important;
    }

    .vanilla-badge-siap {
        background-color: #d1fae5 !important;
        color: #047857 !important;
    }

    .vanilla-badge-belum {
        background-color: #fef3c7 !important;
        color: #b45309 !important;
    }

    /* Dukungan Dark Mode Bawaan Filament */
    .dark .vanilla-rincian-table {
        border-color: rgba(255, 255, 255, 0.1) !important;
    }

    .dark .vanilla-rincian-table thead {
        background-color: rgba(255, 255, 255, 0.05) !important;
    }

    .dark .vanilla-rincian-table th {
        border-bottom-color: rgba(255, 255, 255, 0.1) !important;
        color: #f9fafb !important;
    }

    .dark .vanilla-rincian-table td {
        border-bottom-color: rgba(255, 255, 255, 0.05) !important;
        color: #d1d5db !important;
    }

    .dark .vanilla-badge-siap {
        background-color: rgba(16, 185, 129, 0.2) !important;
        color: #34d399 !important;
    }

    .dark .vanilla-badge-belum {
        background-color: rgba(245, 158, 11, 0.2) !important;
        color: #fbbf24 !important;
    }
</style>

<div class="vanilla-rincian-wrapper">
    @php
    $rincian = $getRecord()->rincianKebutuhanEventPersiapan;
    @endphp

    @if($rincian->isEmpty())
    <div style="font-size: 0.875rem; color: #6b7280; font-style: italic;">
        Belum ada rincian kebutuhan.
    </div>
    @else
    <table class="vanilla-rincian-table">
        <thead>
            <tr>
                <th style="width: 10%;">Jumlah</th>
                <th style="width: 50%;">Item Kebutuhan</th>
                <th style="width: 20%;">Durasi</th>
                <th style="width: 20%;">Status Kesiapan</th>
            </tr>
        </thead>
        <tbody>
            @foreach($rincian as $item)
            <tr>
                <td>{{ $item->jumlah }}</td>
                <td>{{ $item->item_kebutuhan }}</td>
                <td>{{ $item->durasi }} Hari</td>
                <td>
                    @if($item->status_kesiapan)
                    <span class="vanilla-badge vanilla-badge-siap">Siap</span>
                    @else
                    <span class="vanilla-badge vanilla-badge-belum">Belum siap</span>
                    @endif
                </td>
            </tr>
            @endforeach
        </tbody>
    </table>
    @endif
</div>