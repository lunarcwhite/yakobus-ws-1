# Audit Pola 3: istilah, bahasa, warna, dan ikon

> Tindak lanjut 21 Oktober 2026: pengguna meminta keluhan warna kalender merah dan akhir pekan dimasukkan ke [backlog](2026-10-21-backlog-tindak-lanjut-pola-2-4-dashboard-finance.md). Investigasi dan perubahan kalender ditunda sampai diminta dilanjutkan; kasus tidak ditandai selesai dan tidak ada verifikasi runtime baru pada pencatatan ini.

## 1. Metadata

- Tanggal: 20 Oktober 2026 (Asia/Jakarta).
- Pemicu: permintaan audit Pola 3 pada [Catatan Target Sistem WS1](https://docs.google.com/document/d/1BaRnWkrlA57ri0Pbw1PbY-CrcV6mZ9y6qsFR0EfoDro/edit).
- Acuan kode: HEAD `4a166867`, branch `dev`; working tree bersih sebelum audit.
- Tindak lanjut: lima istilah dan konsistensi jabatan dikerjakan pada [laporan implementasi Pola 3](2026-10-20-perbaikan-pola-3-istilah.md). Koreksi: label ED di template LPJ berada dalam blok tanda tangan yang dikomentari, bukan keluaran PDF aktif.
- Tindak lanjut berikutnya: keputusan warna dan ikon disetujui pengguna dan dikerjakan dalam [laporan warna/ikon](2026-10-20-perbaikan-pola-3-warna-ikon.md); status menunggu keputusan pada audit awal di bawah sudah digantikan.
- Status: audit kode selesai; lima usulan istilah disetujui pengguna; warna/ikon menunggu keputusan; reproduksi visual/produksi belum dilakukan.
- Lingkup: kalender, konflik penjadwalan, evaluasi kuartal, status LPJ, linimasa, Approval RKT, pencairan, dan dokumen resmi. Tidak ada perubahan aplikasi, test, transaksi, atau Google Docs.
- Pedoman: [AGENTS.md](../../AGENTS.md), terutama bagian 1, 13–15; [audit Pola 2](2026-10-20-laporan-audit-pola-2-label-definisi-angka.md) beserta keputusan lanjutannya.

## 2. Ringkasan eksekutif

Keluhan historis Pola 3 tidak seluruhnya masih berlaku. Legenda heat map, nama tugas pengisian event, penjelasan nominal pencairan, label Approved Planning, serta jabatan pada PDF rekap honor sudah tersedia di kode terbaru. Jangan mengimplementasikan ulang bagian tersebut. Salah label penolakan Finance belum terbukti pada kode terbaru: enum dan handler yang diperiksa sudah membedakan Finance dengan Executive Director.

Sisa yang terbukti terutama ketidakseragaman jabatan lintas dokumen/UI, warna biru untuk penambahan anggaran kuartal, istilah teknis dan bahasa campuran, serta ikon X yang masih digunakan untuk keterisian. Penggantian istilah baru dan makna warna perlu keputusan bisnis. Keputusan Executive Director dan keyword fase yang sudah tercatat tidak perlu diminta ulang. Sisa label/definisi angka Pola 2 dipisahkan pada bagian 6.

## 3. Entitas dan peta navigasi

| Area | Entitas/kanal yang ditelusuri |
|---|---|
| Penjadwalan | Kalender Akademik, matriks konflik, prioritas kegiatan dan JP; browser dan sumber preview kalender |
| Evaluasi kuartal | Dashboard Evaluasi Kuartal, ringkasan perubahan pagu dan tabel unit |
| LPJ | `ApprovalLpj`, enum `StatusApprovalProposal`, halaman Approval LPJ dan header View LPJ |
| Perencanaan | tugas `SyncLinimasa`, keterisian pada View Event, tabel linimasa |
| Keuangan | form rincian pencairan, modal Cash In/Defisit, kwitansi dan rekap honor PDF |
| Approval RKT | halaman Ajukan Project dan aksi/notifikasi terkait ED |

Tidak ada ID transaksi, unit, pelaku, atau database produksi yang diperiksa. Keluhan C1–C6 adalah sumber kebutuhan, bukan bukti bahwa semua kasus historis masih bisa direproduksi.

## 4. Kronologi dan audit trail

1. Membaca AGENTS.md, laporan Pola 2 dan keputusan bisnisnya; memeriksa status Git dan commit terbaru.
2. Membaca dokumen sumber melalui konektor Google Drive, termasuk enam kelompok Pola 3: warna, istilah teknis, bahasa/status, jabatan, ikon/nama kegiatan, dan keterangan pencairan.
3. Menelusuri kode aktif; komentar dan file `.bak.php` tidak diperlakukan sebagai perilaku runtime.
4. Menjalankan test LPJ terkait sebagai bukti tambahan, tanpa mengubah fixture/assert.

Tidak ada pembacaan activity log produksi. Tidak tersedia kronologi mutasi data bertimestamp atau atribusi penyebab kepada pengguna tertentu.

## 5. Temuan dan analisis akar masalah Pola 3

### A. Sudah tersedia di kode — jangan dikerjakan ulang

| Keluhan | Bukti terbaru dan batas kesimpulan |
|---|---|
| Heat map tanpa legenda | [View matriks konflik](../../resources/views/livewire/conflict-matrix-widget.blade.php) memiliki legenda 0, 1–2, 3–5, dan >5 konflik serta catatan skala. Ketiadaan legenda tidak lagi terbukti secara statis. Kesesuaian visual dan angka matriks belum diuji pada browser. |
| Strict Planning | [DashboardAnggaran](../../app/Filament/Pages/Anggaran/DashboardAnggaran.php) menampilkan **Approved Planning** dengan helper snapshot Design/pos baru Planning pada project disetujui ED. `strict_planning` tetap nama internal, bukan alasan mengganti key atau rumus. |
| Menentukan PIC Event terlalu sempit | [SyncLinimasa](../../app/Services/SyncLinimasa.php) mendefinisikan **Melengkapi data event (lokasi, output kunci, dll)**. Record historis belum diperiksa; jangan menjalankan pembaruan massal nama tugas tanpa inventaris data. |
| Pengajuan dianggap wajib sebesar proposal | [Form pencairan](../../app/Filament/Resources/TanggalPelaksanaanKegiatans/RelationManagers/PengajuanPencairanAnggaranRelationManager.php) pada `jumlah_pengajuan` sudah menjelaskan nominal sesuai kebutuhan, tidak harus seluruh sisa budget. Nilai awal masih diisi sisa maksimal saat item dipilih. Mengubah default nominal merupakan keputusan perilaku tersendiri, bukan kebutuhan menambah catatan yang sudah ada. |
| Pelaksana Harian pada Cetak Honor | [PDF rekap honor](../../resources/views/pdf/rekap-honor.blade.php) sudah memakai **EXECUTIVE DIRECTOR**; [PDF rekap program kerja](../../resources/views/pdf/rekap-program-kerja.blade.php) juga demikian. Ini tidak membuktikan seluruh dokumen sudah seragam. |

### B. Temuan tersisa yang terkonfirmasi pada sumber kode

| ID | Temuan, bukti, dan implikasi |
|---|---|
| P3-01 | **Jabatan belum seragam lintas kanal.** [LPJ PDF](../../resources/views/pdf/lpj.blade.php), [rekap latar belakang](../../resources/views/pdf/rekap-program-kerja-latar-belakang.blade.php), [program investasi](../../resources/views/pdf/program-kerja-investasi.blade.php), [group cek](../../resources/views/cetak/group-cek.blade.php), dan [transfer pengajuan](../../resources/views/cetak/transfer-pengajuan.blade.php) masih memakai Pelaksana Harian (ED). UI juga masih memakai istilah itu, misalnya [AjukanKePlh](../../app/Filament/Pages/ProgramKerja/AjukanKePlh.php), [ExecutiveDirectorNotesAction](../../app/Filament/Actions/ExecutiveDirectorNotesAction.php), dan [ScorecardDetailHelper](../../app/Utils/Scorecard/ScorecardDetailHelper.php). Keputusan **Executive Director** sudah ada; tindak lanjut adalah konsistensi label, bukan mengganti role internal `PLH` atau otorisasi. |
| P3-02 | **Penambahan anggaran tetap biru.** [Dashboard kuartal](../../resources/views/filament/pages/evaluasi-kuartal/dashboard-evaluasi-kuartal.blade.php) memakai `text-primary` untuk `increased` dan `budget_tambah`; CSS menetapkannya biru. Teks menjelaskan Plan > Desain, tetapi konvensi warnanya belum diputuskan. Jangan mengubah angka atau menyamakan penambahan pagu dengan pelanggaran otomatis. |
| P3-03 | **Istilah teknis dan bahasa campuran masih aktif.** [JpMingguanTableWidget](../../app/Filament/Widgets/Penjadwalan/JpMingguanTableWidget.php) memakai Gangguan Jadwal/Ada Bentrok dengan tooltip P2–P4; [EventScheduleConflictHelper](../../app/Utils/Event/EventScheduleConflictHelper.php) memakai Hari Pondasi; [banner monitoring](../../resources/views/livewire/monitoring/monitoring-event-banner.blade.php) memakai Monitoring Event Aktif. Tooltip sudah membantu sebagian, tetapi belum ada glosarium bisnis final. Enum approval masih berbahasa Inggris. Keyword fase yang sudah disetujui tetap dipertahankan. |
| P3-04 | **X masih dipakai untuk keterisian.** `getStatusUrlAndIcon()` pada [ViewTanggalPelaksanaanKegiatan](../../app/Filament/Resources/TanggalPelaksanaanKegiatans/Pages/ViewTanggalPelaksanaanKegiatan.php) memetakan data kosong ke `heroicon-s-x-mark` dan teks Belum terdata. Sebagian section sudah memakai information-circle; jangan menyimpulkan semua indikator sama. [Tabel linimasa](../../app/Filament/Resources/TanggalPelaksanaanKegiatans/RelationManagers/LinimasaProgramKerjaRelationManager.php) juga memiliki status boolean dan X untuk keterlambatan, yang maknanya berbeda. Pisahkan keterisian, tenggat, dan aksi hapus saat mendesain penggantinya. |
| P3-05 | **Cash/Tunai belum seragam.** [Modal budget](../../resources/views/filament/widgets/anggaran/budget-scorecard-detail-modal.blade.php) memakai Tunai (Cash); form memakai Ambil Tunai (Cash); [bukti penerimaan](../../resources/views/cetak/bukti-penerimaan.blade.php) dan [pengeluaran](../../resources/views/cetak/bukti-pengeluaran.blade.php) memakai TUNAI/TRANSFER. Konfirmasi label tampilan saja; jangan mengganti nilai tersimpan `Cash`, enum, atau aturan SLA. |

### C. Belum terbukti masih bermasalah / perlu reproduksi terarah

- **Finance tertulis ED:** [ApprovalLpj model](../../app/Models/ApprovalLpj.php) menggunakan `StatusApprovalProposal`; [enum](../../app/Enums/StatusApprovalProposal.php) memetakan Finance dan ED secara berbeda. Handler Finance pada [ApprovalLpj](../../app/Filament/Pages/Event/ApprovalLpj.php) dan [ViewLpj](../../app/Filament/Resources/TanggalFrekuensiPelaksanaanProjects/Pages/ViewLpj.php) menyimpan `DIREJECT_FINANCE`; indikator ViewLpj memakai `getLabel()` enum itu. Test header yang mengharapkan ED memang membuat fixture ED, bukan Finance. Belum ada bukti salah label pada jalur terbaru ini; perlu test header Finance secara khusus dan record kasus jika keluhan berulang.
- **Tanggal merah dan akhir pekan:** [render-preview.js](../../public/Kalender/data/render-preview.js) menentukan `active-holiday` dari event kategori libur per hari dan menyediakan tooltip deskripsi; [preview.css](../../public/Kalender/css/preview.css) memberi Minggu merah secara terpisah. Tidak ditemukan bukti pada jalur ini bahwa seluruh minggu otomatis merah karena satu kegiatan. Perlu tanggal/filter contoh dan render browser untuk membedakan Minggu, libur, dan rentang event. Preview HTML/PDF tidak diverifikasi visual.
- **Kabid Keu di kwitansi:** pencarian literal tidak menemukan label itu pada sumber aktif yang ditelusuri; [kwitansi](../../resources/views/pdf/kwitansi.blade.php) dan [kwitansi pengambilan dana](../../resources/views/pdf/kwitansi-pengambilan-dana.blade.php) menampilkan nama pengambil. Jangan mengganti pejabat keuangan menjadi ED hanya berdasarkan keluhan historis tanpa memastikan dokumen dan peran penandatangannya.
- **Sebab eksplanatori:** tidak ditemukan sebagai literal aktif dalam pencarian `app/`, `resources/`, dan `database/`; belum membuktikan data dinamis/hasil deploy tidak memuatnya.
- **Tombol Approval RKT:** label usulan “lihat project need approve” belum menjadi keputusan final. [AjukanKePlh](../../app/Filament/Pages/ProgramKerja/AjukanKePlh.php) memuat aksi **Ajukan project**, yaitu mutasi, sehingga tidak boleh diganti menjadi “Lihat” tanpa memetakan tombol pembuka record yang dimaksud. Perlu verifikasi layar/role tombol sumber; jangan mengganti semua aksi di grup ini.

## 6. Pemisahan sisa Pola 2

| Status | Pekerjaan Pola 2, bukan temuan baru Pola 3 |
|---|---|
| Selesai | Modal sumber angka, tautan Preparation, honor pengajuan dan presisi hasil Pola 1; filter Proposal Disetujui opsional dan keterangan snapshot Design/data Planning pada commit `4a166867`. Lihat [laporan filter Planning](2026-10-20-perbaikan-filter-proposal-tab-planning.md). |
| Sudah diputuskan, belum seluruhnya diterapkan | Dua nama Serapan Pencairan/Serapan LPJ dengan rumus masing-masing; judul Total Pencairan & Pengajuan Honor (Preparation); keyword Bukan Dana BOS, Bukan Project Investasi. Kode [BudgetStatsOverview](../../app/Filament/Widgets/Anggaran/BudgetStatsOverview.php) masih menampilkan Total Dana Dicairkan; DashboardAnggaran masih Hanya SPP. Tidak perlu meminta keputusan yang sama lagi. |
| Tetap perlu tindak lanjut Pola 2 | Deskripsi Planning terkunci harus sesuai filter; Reporting perlu membedakan total pengajuan honor Approved Finance dari realisasi nota; rasio nominal/kepatuhan dan definisi sisa perlu penjelasan sesuai audit sebelumnya. Jangan membuka ulang perbaikan rumus yang sudah selesai. |
| Ditunda pengguna | Panduan Persekolahan dikerjakan terakhir. Jangan memperluas audit istilah Pondasi menjadi perombakan seluruh panduan. |

## 7. Rencana tindakan dan keputusan yang diperlukan

1. Terapkan konsistensi Executive Director pada label tersisa dalam pekerjaan implementasi terpisah, dengan cakupan UI, notifikasi, dan dokumen cetak. Pertahankan key role dan state machine.
2. Konfirmasi usulan istilah: Hari Pondasi → Agenda Yayasan; Bentrok/Status Gangguan → Jadwal Beririsan; Monitoring Event Aktif → Pemantauan Event Berjalan. Usulan belum disetujui dan tidak boleh diperlakukan sebagai padanan bisnis final; irisan waktu belum tentu konflik yang dilarang.
3. Konfirmasi Cash tanpa Tunai dan nama tombol pembuka record “Lihat Project untuk Approval”; verifikasi tombol target terlebih dahulu. Tetapkan cakupan bahasa Indonesia dengan pengecualian keyword bisnis yang sudah disepakati, bukan menerjemahkan semua literal secara massal.
4. Putuskan warna penambahan pagu: usulan warning dengan keterangan perubahan terhadap Design, bukan penilaian pelanggaran. Untuk keterisian, usulan information-circle + Belum terdata; aksi hapus tetap harus memiliki makna dan otorisasi tersendiri.
5. Setelah keputusan, lakukan baseline, targeted dan full suite sesuai AGENTS.md; test closure nyata, header Finance/ED, render browser light/dark, dan hasil PDF/ekspor yang memakai label terkait. Verifikasi keluaran fisik sebelum menyatakan implementasi selesai.

### Keputusan pengguna dalam sesi audit

Pengguna menyetujui kelima usulan: **Agenda Yayasan**, **Jadwal Beririsan**, **Pemantauan Event Berjalan**, **Cash** tanpa Tunai, dan **Lihat Project untuk Approval** untuk tombol pembuka record yang tepat. Keyword fase dan Executive Director mengikuti keputusan sebelumnya. Persetujuan ini menggantikan status usulan istilah pada tabel analisis di atas; implementasinya belum dilakukan dalam audit ini. Makna aturan konflik, nilai tersimpan, SLA, dan handler mutasi tidak otomatis berubah karena penggantian label. Warna penambahan pagu dan ikon pengganti keterisian masih menunggu keputusan.

## 8. Verifikasi dan keterbatasan

- `php artisan test tests/Feature/Phases/Pelaporan/LpjRejectionAwarenessTest.php --compact`: **5 passed, 28 assertions**. Ini bukti cakupan test tersebut, bukan verifikasi menyeluruh Pola 3 atau pembuktian header Finance secara khusus.
- Tidak menjalankan full suite karena perubahan hanya dokumentasi; tidak ada klaim aplikasi telah diverifikasi penuh.
- Review dokumentasi dan pemeriksaan tautan lokal serta `git diff --check` dilakukan sebelum commit. Tidak ada contoh kode runtime baru.
- Audit terbatas sumber repository dan dokumen Google Docs; tidak memverifikasi deployment, data historis, log produksi, screenshot, atau file cetak aktual.
