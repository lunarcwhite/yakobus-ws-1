@use(Carbon\Carbon)
<table>
    <thead>
        <tr>
            <th colspan="12" style="text-align: center; font-weight: bold; font-size: 14pt;">YAYASAN SANTO YAKOBUS</th>
        </tr>
        <tr>
            <th colspan="12" style="text-align: center; font-weight: bold; font-size: 12pt;">JADWAL PELAKSANAAN EVENT — DETAIL TANGGAL</th>
        </tr>
        <tr>
            <th colspan="12" style="text-align: center; font-weight: bold;">UNIT: {{ $orgName }}</th>
        </tr>
        <tr></tr>
        <tr>
            <th style="font-weight: bold; border: 1px solid #000000; background-color: #f2f2f2;">No</th>
            <th style="font-weight: bold; border: 1px solid #000000; background-color: #f2f2f2;">Unit / Divisi</th>
            <th style="font-weight: bold; border: 1px solid #000000; background-color: #f2f2f2;">Nama Project</th>
            <th style="font-weight: bold; border: 1px solid #000000; background-color: #f2f2f2;">Nama Event</th>
            <th style="font-weight: bold; border: 1px solid #000000; background-color: #f2f2f2;">Sub Kegiatan</th>
            <th style="font-weight: bold; border: 1px solid #000000; background-color: #f2f2f2;">Tanggal Mulai</th>
            <th style="font-weight: bold; border: 1px solid #000000; background-color: #f2f2f2;">Tanggal Selesai</th>
            <th style="font-weight: bold; border: 1px solid #000000; background-color: #f2f2f2;">Jam Mulai</th>
            <th style="font-weight: bold; border: 1px solid #000000; background-color: #f2f2f2;">Jam Selesai</th>
            <th style="font-weight: bold; border: 1px solid #000000; background-color: #f2f2f2;">Lokasi</th>
            <th style="font-weight: bold; border: 1px solid #000000; background-color: #f2f2f2;">PIC</th>
            <th style="font-weight: bold; border: 1px solid #000000; background-color: #f2f2f2;">Status Aktif</th>
        </tr>
    </thead>
    <tbody>
        @php
            $no = 0;
            $formatTanggal = fn($date) => $date ? Carbon::parse($date)->translatedFormat('d M Y') : '-';
            $formatJam = fn($time) => $time ? Carbon::parse($time)->format('H:i') : '-';
        @endphp
        @foreach($events as $event)
            @php
                $frekuensis = $event->tanggalFrekuensiPelaksanaanProject;
                if (! $frekuensis || $frekuensis->isEmpty()) {
                    continue;
                }
            @endphp
            @foreach($frekuensis as $f)
                @php
                    $no++;
                @endphp
                <tr>
                    <td style="border: 1px solid #000000; text-align: center;">{{ $no }}</td>
                    <td style="border: 1px solid #000000;">{{ $event->programKerja?->organization?->nama_organization ?? '-' }}</td>
                    <td style="border: 1px solid #000000;">{{ $event->programKerja?->nama_program_kerja ?? '-' }}</td>
                    <td style="border: 1px solid #000000;">{{ $event->nama_kegiatan ?? '-' }}</td>
                    <td style="border: 1px solid #000000;">{{ $f->nama_sub_kegiatan ?? '-' }}</td>
                    <td style="border: 1px solid #000000; text-align: center;">{{ $formatTanggal($f->tanggal_mulai) }}</td>
                    <td style="border: 1px solid #000000; text-align: center;">{{ $formatTanggal($f->tanggal_selesai) }}</td>
                    <td style="border: 1px solid #000000; text-align: center;">{{ $formatJam($f->jam_mulai) }}</td>
                    <td style="border: 1px solid #000000; text-align: center;">{{ $formatJam($f->jam_selesai) }}</td>
                    <td style="border: 1px solid #000000;">{{ $f->lokasi_kegiatan ?? '-' }}</td>
                    <td style="border: 1px solid #000000;">{{ $f->employee?->nama ?? $event->employee?->nama ?? '-' }}</td>
                    <td style="border: 1px solid #000000; text-align: center;">{{ $f->is_active ? 'Aktif' : 'Nonaktif' }}</td>
                </tr>
            @endforeach
        @endforeach
        @if($no === 0)
        <tr>
            <td colspan="12" style="border: 1px solid #000000; text-align: center; font-style: italic;">Belum ada data tanggal pelaksanaan untuk unit ini.</td>
        </tr>
        @endif
    </tbody>
</table>
