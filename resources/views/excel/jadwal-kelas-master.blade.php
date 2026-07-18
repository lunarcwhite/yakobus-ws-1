@use(Carbon\Carbon)
@php
    $formatJam = fn($time) => $time ? Carbon::parse($time)->format('H:i') : '-';
    $daftarJam = function ($items) use ($formatJam) {
        if (! $items || $items->isEmpty()) {
            return '-';
        }
        return $items->sortBy('jam_mulai')
            ->map(fn($item) => $formatJam($item->jam_mulai) . '-' . $formatJam($item->jam_selesai))
            ->implode('; ');
    };
@endphp
<table>
    <thead>
        <tr>
            <th colspan="10" style="text-align: center; font-weight: bold; font-size: 14pt;">YAYASAN SANTO YAKOBUS</th>
        </tr>
        <tr>
            <th colspan="10" style="text-align: center; font-weight: bold; font-size: 12pt;">JADWAL MINGGUAN KELAS — MASTER BLUEPRINT</th>
        </tr>
        <tr>
            <th colspan="10" style="text-align: center; font-weight: bold;">KELAS: {{ $kelas->nama_kelas }}</th>
        </tr>
        <tr>
            <th colspan="10" style="text-align: center;">
                Unit: {{ $kelas->organization?->nama_organization ?? '-' }} |
                Jenjang: {{ $kelas->jenjang?->jenjang ?? '-' }} |
                Peserta Didik: {{ $kelas->jumlah_peserta_didik ?? 0 }} |
                JP/Minggu: {{ $kelas->jumlah_jp_per_minggu ?? 0 }} |
                Durasi/JP: {{ $kelas->durasi_per_jp ?? 0 }} menit
            </th>
        </tr>
        <tr></tr>
        <tr>
            <th style="font-weight: bold; border: 1px solid #000000; background-color: #f2f2f2;">No</th>
            <th style="font-weight: bold; border: 1px solid #000000; background-color: #f2f2f2;">Hari</th>
            <th style="font-weight: bold; border: 1px solid #000000; background-color: #f2f2f2;">Jam Mulai Sekolah</th>
            <th style="font-weight: bold; border: 1px solid #000000; background-color: #f2f2f2;">Jam Selesai Sekolah</th>
            <th style="font-weight: bold; border: 1px solid #000000; background-color: #f2f2f2;">Jam Efektif Mulai</th>
            <th style="font-weight: bold; border: 1px solid #000000; background-color: #f2f2f2;">Jam Efektif Selesai</th>
            <th style="font-weight: bold; border: 1px solid #000000; background-color: #f2f2f2;">Jml JP</th>
            <th style="font-weight: bold; border: 1px solid #000000; background-color: #f2f2f2;">Jml Istirahat</th>
            <th style="font-weight: bold; border: 1px solid #000000; background-color: #f2f2f2;">Daftar Jam Pelajaran</th>
            <th style="font-weight: bold; border: 1px solid #000000; background-color: #f2f2f2;">Daftar Jam Istirahat</th>
        </tr>
    </thead>
    <tbody>
        @forelse($penjadwalanKelas as $index => $pk)
        <tr>
            <td style="border: 1px solid #000000; text-align: center;">{{ $index + 1 }}</td>
            <td style="border: 1px solid #000000;">{{ $pk->nama_hari ?? '-' }}</td>
            <td style="border: 1px solid #000000; text-align: center;">{{ $formatJam($pk->jam_mulai_sekolah) }}</td>
            <td style="border: 1px solid #000000; text-align: center;">{{ $formatJam($pk->jam_selesai_sekolah) }}</td>
            <td style="border: 1px solid #000000; text-align: center;">{{ $formatJam($pk->jam_efektif_mulai_pembelajaran) }}</td>
            <td style="border: 1px solid #000000; text-align: center;">{{ $formatJam($pk->jam_efektif_selesai_pembelajaran) }}</td>
            <td style="border: 1px solid #000000; text-align: center;">{{ $pk->jamPelajaran?->count() ?? 0 }}</td>
            <td style="border: 1px solid #000000; text-align: center;">{{ $pk->jamIstirahat?->count() ?? 0 }}</td>
            <td style="border: 1px solid #000000; white-space: pre-wrap;">{{ $daftarJam($pk->jamPelajaran) }}</td>
            <td style="border: 1px solid #000000; white-space: pre-wrap;">{{ $daftarJam($pk->jamIstirahat) }}</td>
        </tr>
        @empty
        <tr>
            <td colspan="10" style="border: 1px solid #000000; text-align: center; font-style: italic;">Belum ada data jadwal mingguan untuk kelas ini.</td>
        </tr>
        @endforelse
    </tbody>
</table>
