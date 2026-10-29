# Audit awal Pola 5 — struktur tabel, navigasi dan cetak

## 1. Metadata

- Tanggal: 21 Oktober 2026, Asia/Jakarta.
- Pemicu: permintaan melanjutkan pembahasan Pola 5 satu per satu sebelum perubahan kode.
- Status: urutan tanggal di-skip pengguna; aksi kanan disetujui dan ditindaklanjuti dalam [laporan perbaikan](2026-10-21-perbaikan-pola-5-aksi-tabel-kanan.md). Bagian audit awal di bawah merekam kondisi sebelum implementasi.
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

## 8. Tindak lanjut — kolom kanan dan tombol aksi

Pengguna membatalkan rencana penyamaan urutan tanggal sebelum perubahan kode. Baseline sempat dimulai: dua test TanggalPelaksanaanSortTest lulus, kemudian proses dihentikan atas arahan skip; bukan hasil baseline lengkap. Pembahasan kini khusus keluhan kolom kanan tertutup, berlaku untuk ED, PIC dan Head di seluruh tabel.

### Bukti repository

- Daftar Event secara eksplisit menaruh aksi sebelum kolom, sedangkan [RKT Project](../../app/Filament/Resources/ProgramKerjas/Tables/ProgramKerjasTable.php) dan [Monitoring Event](../../app/Filament/Pages/Event/MonitoringEvent.php) tidak menetapkan posisi aksi secara eksplisit.
- Implementasi Filament terpasang (`vendor/filament/tables/src/Table/Concerns/HasRecordActions.php`) memakai AfterColumns untuk tabel standar ketika posisi tidak ditetapkan. Konfigurasi tabel dengan layout konten dapat berbeda.
- CSS tabel Filament memakai `whitespace-nowrap` pada tbody; beberapa kolom aplikasi sudah memakai wrap/toggleable, tetapi belum menjadi aturan konsisten untuk semua tabel.
- [AdminPanelProvider](../../app/Providers/Filament/AdminPanelProvider.php) belum menetapkan maxContentWidth panel; belum ditemukan aturan sticky aksi tabel global pada provider dan komponen yang diperiksa. Ini hasil pemeriksaan statis terbatas, bukan pembuktian semua CSS runtime.
- Ada tabel Blade kustom dengan overflow horizontal, misalnya [history-table](../../resources/views/filament/components/history-table.blade.php); perbaikan Filament saja tidak otomatis mencakup tabel kustom.

### Analisis dan usulan untuk dibahas

Bedakan akses tombol aksi dengan keterbacaan kolom informasi. Memindahkan aksi ke kiri membantu akses awal, tetapi tidak membuat seluruh informasi muat atau menjaga aksi terlihat setelah scroll. Kandidat desain utama: kolom aksi ringkas yang tetap terlihat saat scroll, identitas record tetap mudah dikenali, teks panjang dibungkus, serta kolom sekunder tersedia melalui pilihan kolom/detail. Kolom penting harus disepakati per jenis tabel; jangan menyembunyikannya sepihak. Lebar konten yang lebih luas dapat membantu tetapi tidak menjamin semua kolom muat.

Pilihan posisi yang perlu disepakati: aksi tetap di kanan dan dibuat sticky, atau aksi di kiri dengan identitas record di dekatnya. Sticky pada layar sempit dapat mengurangi ruang baca dan harus diuji pada laptop/tablet, light/dark, dropdown aksi, selection, grouping serta tabel dalam modal. Banyak aksi perlu diringkas secara selektif agar tidak memakan ruang. Scroll horizontal masih mungkin diperlukan untuk data sekunder; jangan menjanjikan seluruh kolom terlihat bersamaan pada semua ukuran layar.

Belum ada perubahan aplikasi atau keputusan desain. Jika disetujui, inventarisasi seluruh tabel Filament dan Blade kustom, validasi contoh ED/PIC/Head, jalankan baseline/targeted/full suite serta pemeriksaan browser. Aturan sticky khusus browser tidak boleh masuk ke layout PDF/Excel. Urutan tanggal, seluruh penundaan dan redesain Finance tetap di luar pekerjaan ini.
