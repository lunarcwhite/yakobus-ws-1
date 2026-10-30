# Status minggu pembelajaran: event pengganggu merah

## Konteks dan prinsip bisnis

Kalender terautentikasi menampilkan event merah dan biru. Penentuan warna **minggu** memiliki tujuan berbeda: mendeteksi gangguan nyata pada pembelajaran. Karena itu hanya event **MERAH - Blocking** dari kategori priority 2, 3, atau 4 yang menjadi kandidat pengganggu. Biru, kuning, abu-abu, dan null tidak memicu gangguan maupun tambahan demand mingguan.

Jadwal belajar kelas dan event priority 1 tetap menjadi baseline supply/dasar pembelajaran menurut perhitungan yang sudah ada, termasuk event priority 1 berwarna biru. Event merah harus aktif, tidak dikecualikan dari hitungan JP, memiliki peserta sesuai jenjang kelas, dan benar-benar beririsan dengan jadwal yang diperiksa. Filter approval yang tersedia tetap berlaku.

## Diagram alur

```mermaid
flowchart TD
    A[API status minggu atau widget JP mingguan] --> B[JpCalculator]
    B --> C[Supply: jadwal kelas, priority 1, custom JP]
    B --> D[Pilih event priority 2-4: merah, aktif, peserta sesuai, tidak dikecualikan]
    D --> E[Expand occurrence; lewati sesi nonaktif]
    E --> F[Hitung irisan dengan occurrence priority 1 untuk tambahan demand]
    E --> G[Cek irisan dengan jam belajar efektif untuk flag gangguan]
    C --> H[Demand = supply + tambahan JP irisan]
    F --> H
    G --> I{Demand lebih besar dari supply ATAU ada gangguan?}
    H --> I
    I -->|Ya| J[orange]
    I -->|Tidak| K[hijau]
```

## Formula dan helper

- `hitungJpSupplyPerKelasPerMinggu()`: rumus baseline tidak berubah.
- `hitungJpDemandPerKelasPerMinggu()`: supply ditambah menit irisan priority 1 dengan **event pengganggu merah** dibagi durasi per JP; pembulatan tetap dua desimal.
- `adaGangguanPembelajaranPerMinggu()`: true jika occurrence merah beririsan lebih dari nol menit dengan rentang jam belajar efektif yang diperiksa. Sekadar bersentuhan dengan batas jam tidak dianggap gangguan.
- `getGangguanPembelajaranPerMinggu()`: daftar nama kegiatan merah yang benar-benar menyebabkan irisan, untuk tooltip widget. Nama diambil dari `TanggalPelaksanaanKegiatan.nama_kegiatan`, bukan atribut kegiatan yang tidak tersedia pada model program kerja.
- `applyWeeklyDisruptingEventFilter()`: menyatukan syarat merah/aktif/peserta/pengecualian untuk query keberadaan dan eager loading, agar kegiatan saudara yang berbeda jenjang atau warna tidak ikut masuk.
- `MingguStatus::generateStatusPerMinggu()` tetap memakai `demand > supply || adaGangguan`; payload tidak berubah.

## Model, lifecycle, dan cache

Status event diambil dari relasi `TanggalPelaksanaanKegiatan.statusWarnaKegiatan` melalui FK fisik `id_status_warna_kegiatan` menuju `status_warna_kegiatans.status`. Nilai yang diperiksa adalah label resmi seeder `MERAH - Blocking`, tanpa asumsi ID master tertentu.

Ketiga cache mingguan yang dipengaruhi event pengganggu memakai namespace baru `red_v1` dan memasukkan versi cache project, selain versi organisasi serta filter approval. Perubahan warna dari bulk import menaikkan versi project sehingga flag gangguan, demand, dan rincian tidak memakai nilai lama. Tidak ada flush cache global.

## Kanal hilir dan batas cakupan

- API terautentikasi `GET /api/minggu-status/{idKelas}` menerima hasil baru melalui kalkulator yang sama.
- Widget `JpMingguanTableWidget` mengikuti aturan yang sama pada badge gangguan, demand, kecukupan JP, dan tooltip. Angka supply tetap mengikuti baseline.
- API daftar kalender tetap menampilkan merah dan biru; biru boleh tampil tanpa membuat minggu oranye.
- Metode hitungan JP tahunan/bulanan, export/import data warna, PDF/Excel, kontrak payload API, algoritma ekspansi occurrence, serta batas minggu tidak diubah oleh fitur ini.
- Batas perhitungan tetap Senin–Minggu menurut konfigurasi saat ini, sementara rentang respons MingguStatus tetap Senin–Jumat. Penanganan occurrence lintas hari tetap mengikuti implementasi sebelumnya; tidak ada perubahan aturan ini dalam pekerjaan warna.

## Pengujian

`MingguStatusRedEventsTest` memakai migration produksi dan query database nyata, termasuk endpoint terautentikasi serta evaluasi closure Filament asli. Cakupan: seluruh empat warna dan null, baseline priority 1 biru, priority 2–4 merah, event di luar jam, batas jam bersentuhan, peserta berbeda dalam program yang sama, sesi nonaktif, pengecualian JP, dan import null → merah → biru setelah cache terisi. Ada juga skenario demand sama dengan supply tetapi flag gangguan merah tetap menghasilkan oranye.
