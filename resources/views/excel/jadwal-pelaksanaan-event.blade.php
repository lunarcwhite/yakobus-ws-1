@use(App\Utils\Event\DisplayJadwalPelaksanaan)
<table>
    <thead>
        <tr>
            <th colspan="10" style="text-align: center; font-weight: bold; font-size: 14pt;">YAYASAN SANTO YAKOBUS</th>
        </tr>
        <tr>
            <th colspan="10" style="text-align: center; font-weight: bold; font-size: 12pt;">JADWAL PELAKSANAAN EVENT — RINGKASAN</th>
        </tr>
        <tr>
            <th colspan="10" style="text-align: center; font-weight: bold;">UNIT: {{ $orgName }}</th>
        </tr>
        <tr></tr>
        <tr>
            <th style="font-weight: bold; border: 1px solid #000000; background-color: #f2f2f2;">No</th>
            <th style="font-weight: bold; border: 1px solid #000000; background-color: #f2f2f2;">Unit / Divisi</th>
            <th style="font-weight: bold; border: 1px solid #000000; background-color: #f2f2f2;">Nama Project</th>
            <th style="font-weight: bold; border: 1px solid #000000; background-color: #f2f2f2;">Nama Event</th>
            <th style="font-weight: bold; border: 1px solid #000000; background-color: #f2f2f2;">Frekuensi</th>
            <th style="font-weight: bold; border: 1px solid #000000; background-color: #f2f2f2;">PIC</th>
            <th style="font-weight: bold; border: 1px solid #000000; background-color: #f2f2f2;">Status Aktif</th>
            <th style="font-weight: bold; border: 1px solid #000000; background-color: #f2f2f2;">Lokasi</th>
            <th style="font-weight: bold; border: 1px solid #000000; background-color: #f2f2f2;">Sub Kegiatan</th>
            <th style="font-weight: bold; border: 1px solid #000000; background-color: #f2f2f2;">Jadwal Pelaksanaan</th>
        </tr>
    </thead>
    <tbody>
        @foreach($events as $index => $event)
        @php
            $jadwal = DisplayJadwalPelaksanaan::fetch($event);
        @endphp
        <tr>
            <td style="border: 1px solid #000000; text-align: center;">{{ $index + 1 }}</td>
            <td style="border: 1px solid #000000;">{{ $event->programKerja?->organization?->nama_organization ?? '-' }}</td>
            <td style="border: 1px solid #000000;">{{ $event->programKerja?->nama_program_kerja ?? '-' }}</td>
            <td style="border: 1px solid #000000;">{{ $event->nama_kegiatan ?? '-' }}</td>
            <td style="border: 1px solid #000000;">{{ $event->frekuensi?->getLabel() ?? '-' }}</td>
            <td style="border: 1px solid #000000;">{{ $event->employee?->nama ?? '-' }}</td>
            <td style="border: 1px solid #000000; text-align: center;">{{ $event->is_active?->getLabel() ?? '-' }}</td>
            <td style="border: 1px solid #000000;">{{ $event->lokasi_kegiatan ?? '-' }}</td>
            <td style="border: 1px solid #000000;">{{ $event->nama_sub_kegiatan ?? '-' }}</td>
            <td style="border: 1px solid #000000; white-space: pre-wrap;">{{ implode('; ', $jadwal) }}</td>
        </tr>
        @endforeach
    </tbody>
</table>
