# Rancangan pengajuan event tambahan pada project yang disetujui

Status: **rancangan yang disetujui; implementasi dilanjutkan 12 November 2026**. Bukti dan batas verifikasi dicatat pada [laporan implementasi](2026-11-12-implementasi-event-tambahan.md). Dokumen ini mempertahankan konteks keputusan awal; kontrak implementasi aktual dijelaskan pada [alur Event Tambahan](../alur-phase/alur_event_tambahan.md).

## Tujuan dan keputusan pengguna

PIC Project atau Unit perlu menambahkan event ke project yang telah disetujui Executive Director (ED), tanpa membuka kembali persetujuan seluruh project. Rincian anggaran diisi sebelum dikirim jika event membutuhkan anggaran; event tanpa anggaran juga boleh diajukan. Kepala Unit memeriksa dan meneruskannya langsung ke ED. Setelah ED menyetujui, event masuk ke perencanaan dan tetap menjalani alur proposal event yang ada.

**Tidak ada pemeriksaan 105% atau eskalasi Yayasan pada persetujuan penambahan event.** Pemeriksaan dan eskalasi mengikuti alur proposal yang berlaku. Event memiliki penanda permanen **Event Tambahan**, terpisah dari status pengajuannya dan status proposal. Penolakan memungkinkan perbaikan dan pengajuan ulang dengan riwayat terjaga.

## Alur yang diusulkan

```mermaid
flowchart TD
    A[Project disetujui ED] --> B[PIC Project atau Unit membuat draf]
    B --> C[Isi data event dan rincian anggaran]
    C --> D[Ajukan ke Kepala Unit]
    D -->|Setujui dan teruskan| E[Menunggu ED]
    D -->|Tolak dengan catatan| F[Revisi dan ajukan ulang]
    F --> D
    E -->|Tolak dengan catatan| F
    E -->|Setujui| G[Event Tambahan masuk perencanaan]
    G --> H[Proposal event sesuai alur yang berlaku]
    H --> I{Pemeriksaan anggaran pada proposal}
    I --> J[Proses Finance atau eskalasi sesuai aturan proposal]
```

| Status pengajuan | Aksi yang tersedia | Dampak |
| --- | --- | --- |
| Draf | PIC Project/Unit menyimpan, mengubah, dan mengajukan | Belum membuat event operasional atau anggaran aktif. |
| Menunggu Kepala Unit | Kepala Unit unit terkait menyetujui dan meneruskan ke ED, atau menolak dengan catatan | Isi yang diajukan terkunci. |
| Menunggu ED | ED menyetujui atau menolak dengan catatan | Belum ada pengecekan 105%. |
| Ditolak Kepala Unit / Ditolak ED | PIC Project/Unit merevisi dan mengajukan ulang ke Kepala Unit | Keputusan dan isi tiap pengajuan tetap dapat ditelusuri. |
| Dibatalkan | SUPER_ADMIN membatalkan pengajuan yang telah dikirim | Riwayat pembatalan tetap tersimpan. |
| Disetujui ED | Sistem membuat event dan rincian anggaran untuk perencanaan | Penanda Event Tambahan tetap melekat; proposal belum otomatis disetujui. |

Setiap pengiriman ulang dimulai dari Kepala Unit, termasuk setelah penolakan ED. Usulan ini menjaga agar perubahan setelah pemeriksaan unit kembali ditinjau. SUPER_ADMIN boleh membatalkan atau menghapus pengajuan yang sudah dikirim; penghapusan pengajuan diusulkan memakai soft delete agar jejak tetap ada. Setelah ED menyetujui dan event terbentuk, PIC memakai alur **Nonaktif Event** yang ada, dan SUPER_ADMIN tetap memiliki opsi untuk membatalkan atau menghapus event. Implementasi aksi SUPER_ADMIN harus memeriksa dependensi dan menjelaskan dampaknya, menjaga riwayat, serta menguji konsistensi proposal, anggaran dan kanal hilir.

## Penempatan dan akses

- Halaman detail project berstatus `DIAPPROVE_PLH`: tombol **Ajukan Event Tambahan** serta daftar pengajuan yang menunjukkan nama event, anggaran, status, tanggal, dan catatan keputusan. Draf dan penolakan dapat dibuka kembali oleh pihak yang berwenang.
- Antrean lintas project untuk Kepala Unit dan ED memperlihatkan project, unit, nama event, tanggal, total rincian anggaran dan status, dengan akses ke rincian dan riwayat. Lokasi menu final perlu disesuaikan dengan navigasi panel yang ada; jangan menyatakan menu sudah tersedia.
- PIC hanya mengajukan untuk project tempat ia ditugaskan sebagai PIC Project; Unit untuk project milik unitnya. Kepala Unit hanya memproses unit yang menjadi kewenangannya; ED memproses antrean ED. Detail, mutasi dan akses URL harus memeriksa otorisasi di server, bukan hanya menyembunyikan tombol.
- Setelah disetujui, daftar dan detail event menampilkan badge **Event Tambahan**, sedangkan status pengajuan dan status proposal ditampilkan terpisah. Penanda mengikuti event sepanjang siklusnya; bukan klasifikasi semua event lama.

## Form pengajuan yang disetujui

Form dibuka dari detail project dan dibagi dalam bagian berikut:

1. **Informasi project**: nama project, unit, nama pengaju dan label Event Tambahan ditampilkan otomatis.
2. **Informasi event**: nama dan alasan penambahan, tanggal mulai dan selesai, jam mulai dan selesai, frekuensi, pilihan hari pertama dan kedua untuk frekuensi dua kali seminggu, pilihan akhir pekan, lokasi, PIC event, serta target peserta (jenjang/kelompok dan jumlah jika sudah diketahui).
3. **Anggaran**: pilihan Ada anggaran atau Tanpa anggaran. Jika ada anggaran, pengguna menambahkan rincian kategori dan item, keterangan, kuantitas/satuan, frekuensi/satuan, volume/satuan, harga satuan dan sumber dana. Total baris dan total keseluruhan dihitung otomatis. Event tanpa anggaran tidak memerlukan baris rincian.
4. **Tinjau dan ajukan**: ringkasan event dan anggaran, dengan aksi Simpan Draf dan Ajukan ke Kepala Unit. Perencanaan rinci dan pengajuan proposal tetap dilakukan setelah penambahan event disetujui ED.

Rancangan form ini telah disetujui pengguna; aturan validasi rinci dan kesesuaiannya dengan data fisik serta form yang ada tetap harus diverifikasi dalam implementasi.

## Usulan penyimpanan dan integrasi

1. Simpan pengajuan, data event dan rincian budget draf di penyimpanan terpisah dari `tanggal_pelaksanaan_kegiatan` dan `anggaran_program_kerja`. Simpan relasi ke project, pengaju, status, versi dan catatan keputusan. Simpan snapshot pengajuan dan keputusan per putaran, termasuk aktor dan waktu, agar revisi tidak menimpa riwayat yang diperiksa.
2. Saat submit, validasi project masih disetujui, kewenangan, tanggal/frekuensi, data event, dan rincian anggaran jika ada. Pengaju menyatakan event tanpa anggaran secara eksplisit; jika memerlukan anggaran, rincian wajib lengkap. Gunakan aturan dan satuan yang berlaku pada form anggaran proyek; hitung total di server.
3. Saat persetujuan ED, ulangi validasi status, kewenangan, project dan referensi master. Dalam transaksi dengan penguncian, buat satu event dan baris anggaran dari versi yang disetujui, catat tautan unik dari pengajuan ke event dan ubah status. Permintaan ganda atau persetujuan serentak tidak boleh membuat event dua kali. Jika ada data wajib yang hilang, batalkan transaksi dan tampilkan kesalahan yang jelas.
4. Simpan asal event secara permanen, misalnya relasi unik dari event ke pengajuan yang disetujui. Event lama tetap dianggap event asal project; jangan melakukan backfill yang menebak asalnya. Pastikan sumber kebenaran penanda dan aturan penghapusan tidak menghilangkan jejak pengajuan.
5. Integrasikan pembentukan frekuensi memakai mekanisme yang berlaku dan pastikan proses antrean aman untuk dicoba ulang; event tidak boleh tertinggal setengah terbentuk saat job gagal. Rincian desain, peserta, jadwal dan keterkaitan budget harus disesuaikan dengan kontrak event perencanaan yang nyata. Jangan mengubah snapshot desain project lama atau menganggap budget tambahan sebagai budget desain semula tanpa aturan yang diverifikasi.
6. Buat event yang disetujui dalam keadaan belum memiliki persetujuan proposal. Biarkan validasi perencanaan, submit, approval dan penolakan proposal tetap mengikuti alur yang berlaku. PIC boleh mengubah rincian anggaran pada fase Perencanaan sebelum mengajukan proposal; gunakan aturan perencanaan yang ada, pastikan nilai yang dinilai Finance adalah nilai terkini, dan pertahankan snapshot rincian yang diperiksa ED.

Nama skema, foreign key, nullable, constraint, enum frekuensi, presisi uang, serta seluruh migration lanjutan harus diverifikasi saat implementasi. Perubahan status harus berada di service yang memvalidasi transisi dan otorisasi di server, bukan semata pada closure tampilan. Transaksi, cache dan notifikasi perlu diselaraskan dengan commit transaksi; kegagalan notifikasi tidak boleh menghasilkan event ganda.

### Rencana migrasi awal

1. **Pengajuan event tambahan**: tabel induk untuk project, pengaju, status, data event draf, pernyataan tanpa anggaran, versi, waktu, dan soft delete. FK ke project dan pengguna mengikuti schema yang berlaku. Indeks mendukung antrean per status dan project. Data tanggal, frekuensi, lokasi, PIC, dan pengaturan berulang mengikuti kebutuhan form yang diverifikasi.
2. **Rincian anggaran pengajuan**: tabel anak untuk item anggaran, sumber dana, uraian, kuantitas/satuan, frekuensi/satuan, volume/satuan, harga, dan total. Tidak ada baris bila secara eksplisit tanpa anggaran. Presisi dan foreign key mengikuti schema fisik terkini; total dihitung dan divalidasi di server.
3. **Riwayat pengajuan**: tabel append-only berisi aksi, status asal/tujuan, aktor, waktu, catatan dan snapshot versi yang diajukan. Catat juga pembatalan dan penghapusan oleh SUPER_ADMIN; jangan cascade menghapus riwayat ketika pengajuan di-soft-delete. Keputusan penyimpanan snapshot harus menjaga rincian event dan anggaran setiap putaran.
4. **Tautan event hasil persetujuan**: kolom FK nullable yang unik pada pengajuan menuju `tanggal_pelaksanaan_kegiatan`, dibuat setelah event disetujui. Relasi ini menjadi sumber penanda Event Tambahan dan mencegah satu event terhubung ke lebih dari satu pengajuan; penguncian dan pemeriksaan status juga diperlukan untuk mencegah satu pengajuan membuat dua event. Event lama tidak memerlukan perubahan atau backfill. Kebijakan penghapusan FK harus menjaga riwayat dan ditentukan bersama aturan data lanjutan.

Ini adalah rancangan, bukan migration yang sudah dibuat. Jumlah file migration dan detail schema dapat disesuaikan setelah seluruh migration lanjutan diverifikasi. Tidak diperlukan migration untuk mengubah baseline atau status approval proposal.

## Temuan kode dan dampak hilir

- [`ProgramKerjaForm`](../../app/Filament/Resources/ProgramKerjas/Schemas/ProgramKerjaForm.php) saat ini mengelola event melalui repeater project; pengajuan baru memerlukan jalur terpisah agar project yang telah disetujui tidak harus diedit ulang.
- [`AnggaranProgramKerja`](../../app/Models/AnggaranProgramKerja.php) menghitung total baris saat menyimpan. [`UnitBudgetCalculationHelper`](../../app/Utils/Budget/UnitBudgetCalculationHelper.php) menjumlahkan baris anggaran event yang memenuhi cakupannya, mengecualikan sumber BOS dan project investasi. Dengan menyimpan rincian pengajuan terpisah, draf tidak otomatis masuk perhitungan tersebut; setelah disetujui, integrasi proposal dan total unit tetap harus diuji dengan data nyata.
- [`GenerateOccuranceDatesProject`](../../app/Utils/Event/GenerateOccuranceDatesProject.php) membentuk jadwal dari tanggal dan frekuensi. Pembuatan event perlu mengintegrasikannya secara andal, termasuk frekuensi berulang dan BiWeekly.
- Approval proposal tersebar pada [`ApprovalProposalsTable`](../../app/Filament/Resources/ApprovalProposals/Tables/ApprovalProposalsTable.php), [`ApprovalEvent`](../../app/Filament/Pages/Event/ApprovalEvent.php) dan [`ViewTanggalPelaksanaanKegiatan`](../../app/Filament/Resources/TanggalPelaksanaanKegiatans/Pages/ViewTanggalPelaksanaanKegiatan.php). Tidak cukup menguji satu tombol: pastikan seluruh jalur yang tersedia memberikan hasil konsisten. Perilaku yang ada mencakup jalur khusus proposal tanpa budget; jangan menggeneralisasikannya.
- Verifikasi dampak dashboard, daftar project/event, konflik jadwal, API kalender, scorecard, cetak dan ekspor. Draf/penolakan tidak boleh terbaca sebagai event aktif atau menambah budget; setelah persetujuan ED, data harus muncul sesuai kontrak masing-masing kanal dan status proposal tidak boleh ditampilkan sebagai sudah disetujui.

## Rencana verifikasi implementasi

- Jalankan baseline tes approval project, proposal, budget, keamanan, jadwal dan kanal terkait sebelum perubahan; catat kegagalan awal.
- Uji seluruh transisi, setiap role dan isolasi unit/IDOR, penolakan dan pengajuan ulang, penguncian draf, revisi, audit, serta project yang tidak lagi memenuhi syarat.
- Uji event dan anggaran belum dibuat saat draf/menunggu/ditolak; persetujuan ED membuat tepat satu event dengan rincian lengkap, label permanen, frekuensi yang benar, serta proposal yang belum diajukan. Uji pengiriman ganda, konkurensi, rollback, kegagalan job dan percobaan ulang.
- Uji proposal lanjutan termasuk tepat 105% dan di atas 105%, BOS/investasi sesuai cakupan aturan yang berlaku, perubahan anggaran, penolakan dan eskalasi pada setiap jalur UI terkait. Pastikan persetujuan event tambahan sendiri tidak mengubah baseline atau melakukan eskalasi.
- Uji render/handler Filament sebenarnya, akses server, notifikasi, browser, serta hasil cetak/ekspor/API dan perhitungan hilir yang terdampak. Jalankan targeted test dan full suite sesuai kebijakan repositori. Dokumen ini sendiri belum membuktikan perilaku runtime.

## Panduan dan pengumuman

Ketika fitur tersedia dan terverifikasi, perbarui panduan pengguna dan alur bisnis terkait. Fitur ini berdampak pada pengguna sehingga perlu disiapkan pengumuman **Apa yang Baru** untuk PIC Project, Unit, Kepala Unit dan ED, berisi lokasi tombol, tahapan persetujuan, penanda Event Tambahan, dan fakta bahwa proposal masih diperlukan. Periksa pengumuman yang telah ada; publikasi mengikuti alur draf/tinjau/terbit. Belum ada pengumuman dibuat atau diterbitkan untuk rancangan ini.
