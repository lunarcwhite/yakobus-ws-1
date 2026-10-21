# Audit awal Pola 5 — struktur tabel, navigasi dan cetak

## 1. Metadata

- Tanggal: 21 Oktober 2026, Asia/Jakarta.
- Pemicu: permintaan melanjutkan pembahasan Pola 5 satu per satu sebelum perubahan kode.
- Status: menunggu klarifikasi layar dan keputusan kebutuhan; belum ada perubahan aplikasi.
- Sumber: [tab keluhan](https://docs.google.com/document/d/1BaRnWkrlA57ri0Pbw1PbY-CrcV6mZ9y6qsFR0EfoDro/edit?tab=t.7nr8spn6ljek).
- Kondisi awal: branch `dev`, HEAD `52b6b9e3`, working tree bersih sebelum pencatatan ini.

## 2. Ringkasan eksekutif

Usulan pembahasan pertama adalah urutan tanggal event karena kebutuhan paling awal ke paling akhir relatif sederhana. Namun kode daftar Event sudah mengurutkan tanggal naik; keluhan historis belum dapat dinyatakan masih terjadi atau selesai tanpa mengetahui layar yang dimaksud.

Keluhan kolom kanan berlaku luas dan penting, tetapi bukan perubahan satu tabel: daftar Event saat ini sudah menempatkan aksi sebelum kolom. Karena itu perubahan global perlu inventarisasi dan reproduksi tampilan terlebih dahulu.

## 3. Entitas dan objek

- [Daftar Event](../../app/Filament/Resources/TanggalPelaksanaanKegiatans/Tables/TanggalPelaksanaanKegiatansTable.php): query memakai `orderBy('tanggal_mulai_kegiatan', 'asc')`; aksi memakai `RecordActionsPosition::BeforeColumns`.
- [Jadwal & Event dalam Project](../../app/Filament/Resources/ProgramKerjas/RelationManagers/TanggalPelaksanaanKegiatanRelationManager.php): tidak mendefinisikan urutan tanggal eksplisit; menampilkan Planned Date dan Actual Date.
- [Daftar periode event](../../app/Filament/Resources/TanggalFrekuensiPelaksanaanProjects/Tables/TanggalFrekuensiPelaksanaanProjectsTable.php): tanggal dapat di-sort, tetapi konfigurasi tabel tidak menetapkan default sort tanggal; default grouping berdasarkan nama event.
- [Monitoring tanggal](../../app/Filament/Pages/Event/MonitoringTanggalPelaksanaan.php): menetapkan `defaultSort('tanggal_mulai', 'asc')`.
- Tidak ada ID record atau unit produksi yang diperiksa.

## 4. Kronologi dan audit trail

Sesi membaca AGENTS.md, backlog Pola 2–4, indeks laporan, laporan rekonsiliasi budget terbaru dan tab sumber, kemudian memeriksa konfigurasi empat layar terkait. Tidak membaca activity log atau mengubah data produksi. Keluhan sumber bertanggal 2 Juni merupakan laporan historis, bukan bukti reproduksi saat ini.

## 5. Analisis awal

Perbedaan konfigurasi urutan antar-layar merupakan kandidat penyebab, belum RCA terverifikasi. Ketiadaan default sort pada satu konfigurasi juga belum membuktikan urutan query runtime, karena scope relasi, grouping dan state tabel dapat memengaruhinya.

## 6. Usulan dan batas cakupan

Konfirmasikan layar yang dikeluhkan terlebih dahulu. Usulkan urutan default tanggal mulai paling awal ke paling akhir, tanggal sama memakai ID sebagai penentu urutan stabil; kebutuhan tanggal kosong serta urutan global versus per kelompok event perlu ditetapkan bila relevan. Untuk tabel yang menampilkan Design dan Planning, tentukan tanggal acuannya sebelum implementasi. Telusuri PDF/Excel terkait setelah layar target jelas.

Lima item lain tetap terbuka: akses kolom/aksi kanan, project beserta event dalam satu penelusuran budget, pengganti informasi 10 besar per unit/divisi, alur simpan/PIC berulang, dan paritas preview/PDF. Belum ada kesimpulan akar masalah untuk item tersebut. Laporan rekonsiliasi terbaru mencatat halaman kosong tambahan pada contoh template gabungan; itu tidak membuktikan penyebab keluhan cover sumber.

Pola 1–4 selesai tidak dibuka ulang. JP menunggu aturan baru, warna kalender merah/akhir pekan, P4-03 token/cache dan Panduan Persekolahan tetap ditunda. Redesain Dashboard Finance tetap terpisah.

## 7. Verifikasi

Pemeriksaan statis repository dan pembacaan sumber melalui Google Drive. Belum menjalankan aplikasi, interaksi browser, baseline, suite atau render PDF pada sesi ini; tidak ada klaim reproduksi runtime maupun kompatibilitas database produksi. Perubahan hanya dokumentasi; tautan lokal diperiksa dan `git diff --check` dijalankan sebelum commit.
