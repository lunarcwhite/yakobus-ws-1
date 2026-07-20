@use(Carbon\Carbon)
@php
    $formatJam = fn($time) => $time ? Carbon::parse($time)->format('H:i') : '-';
    $formatTanggal = fn($date) => $date ? Carbon::parse($date)->translatedFormat('d M Y') : '-';
    $daftarJam = function ($items) use ($formatJam) {
        if (! $items || $items->isEmpty()) {
            return '-';
        }
        return $items->sortBy('jam_mulai')
            ->map(fn($item) => $formatJam($item->jam_mulai) . '-' . $formatJam($item->jam_selesai))
            ->implode('; ');
    };
    $no = 0;
@endphp
<table>
    <thead>
        <tr>
            <th colspan="12" style="text-align: center; font-weight: bold; font-size: 14pt;">YAYASAN SANTO YAKOBUS</th>
        </tr>
        <tr>
            <th colspan="12" style="text-align: center; font-weight: bold; font-size: 12pt;">JADWAL EFEKTIF KELAS — PER TANGGAL</th>
        </tr>
        <tr>
            <th colspan="12" style="text-align: center; font-weight: bold;">KELAS: {{ $kelas->nama_kelas }}</th>
        </tr>
        <tr>
            <th colspan="12" style="text-align: center;">
                Unit: {{ $kelas->organization?->nama_organization ?? '-' }} |
                Jenjang: {{ $kelas->jenjang?->jenjang ?? '-' }}
            </th>
        </tr>
        <tr></tr>
        <tr>
            <th style="font-weight: bold; border: 1px solid #000000; background-color: #f2f2f2;">No</th>
            <th style="font-weight: bold; border: 1px solid #000000; background-color: #f2f2f2;">Tanggal</th>
            <th style="font-weight: bold; border: 1px solid #000000; background-color: #f2f2f2;">Hari</th>
            <th style="font-weight: bold; border: 1px solid #000000; background-color: #f2f2f2;">Status</th>
            <th style="font-weight: bold; border: 1px solid #000000; background-color: #f2f2f2;">Jam Mulai Sekolah</th>
            <th style="font-weight: bold; border: 1px solid #000000; background-color: #f2f2f2;">Jam Selesai Sekolah</th>
            <th style="font-weight: bold; border: 1px solid #000000; background-color: #f2f2f2;">Jam Efektif Mulai</th>
            <th style="font-weight: bold; border: 1px solid #000000; background-color: #f2f2f2;">Jam Efektif Selesai</th>
            <th style="font-weight: bold; border: 1px solid #000000; background-color: #f2f2f2;">Durasi JP (jam)</th>
            <th style="font-weight: bold; border: 1px solid #000000; background-color: #f2f2f2;">Jml JP</th>
            <th style="font-weight: bold; border: 1px solid #000000; background-color: #f2f2f2;">Daftar Jam Pelajaran</th>
            <th style="font-weight: bold; border: 1px solid #000000; background-color: #f2f2f2;">Daftar Jam Istirahat</th>
        </tr>
    </thead>
    <tbody>
        @foreach($efektifKelas as $item)
            @php
                $no++;
            @endphp
            <tr>
                <td style="border: 1px solid #000000; text-align: center;">{{ $no }}</td>
                <td style="border: 1px solid #000000; text-align: center;">{{ $formatTanggal($item->penjadwalanEfektif?->tanggal_mulai) }}</td>
                <td style="border: 1px solid #000000;">{{ $item->penjadwalanKelas?->nama_hari ?? '-' }}</td>
                <td style="border: 1px solid #000000; text-align: center;">{{ $item->status ? 'Aktif' : 'Nonaktif' }}</td>
                <td style="border: 1px solid #000000; text-align: center;">{{ $formatJam($item->jam_mulai_sekolah) }}</td>
                <td style="border: 1px solid #000000; text-align: center;">{{ $formatJam($item->jam_selesai_sekolah) }}</td>
                <td style="border: 1px solid #000000; text-align: center;">{{ $formatJam($item->jam_efektif_mulai_pembelajaran) }}</td>
                <td style="border: 1px solid #000000; text-align: center;">{{ $formatJam($item->jam_efektif_selesai_pembelajaran) }}</td>
                <td style="border: 1px solid #000000; text-align: center;">{{ $item->durasi_jp ?? '-' }}</td>
                <td style="border: 1px solid #000000; text-align: center;">{{ $item->jamPelajaranEfektifKelas?->count() ?? 0 }}</td>
                <td style="border: 1px solid #000000; white-space: pre-wrap;">{{ $daftarJam($item->jamPelajaranEfektifKelas) }}</td>
                <td style="border: 1px solid #000000; white-space: pre-wrap;">{{ $daftarJam($item->jamIstirahatEfektifKelas) }}</td>
            </tr>
        @endforeach
        @if($no === 0)
        <tr>
            <td colspan="12" style="border: 1px solid #000000; text-align: center; font-style: italic;">Belum ada data jadwal efektif untuk kelas ini.</td>
        </tr>
        @endif
    </tbody>
</table>
