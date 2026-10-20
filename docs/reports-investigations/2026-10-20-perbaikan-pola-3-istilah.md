# Perbaikan Pola 3: istilah yang disetujui dan konsistensi jabatan

## 1. Metadata

- Tanggal: 20 Oktober 2026 (Asia/Jakarta).
- Pemicu: instruksi melanjutkan [audit Pola 3](2026-10-20-laporan-audit-pola-3-istilah-visual.md).
- Acuan awal: commit `e0cd5c74`, branch `dev`; working tree bersih sebelum implementasi.
- Tindak lanjut: dua keputusan warna/ikon kemudian disetujui dan diimplementasikan dalam [laporan lanjutan](2026-10-20-perbaikan-pola-3-warna-ikon.md). Status menunggu keputusan di bawah merupakan catatan historis sesi istilah.
- Status: implementasi istilah selesai; targeted test dan full suite lulus. Warna/ikon masih menunggu keputusan terpisah.
- Lingkup: lima istilah yang disetujui pengguna dan konsistensi Executive Director. Warna penambahan pagu serta ikon keterisian belum diputuskan dan tidak diubah.

## 2. Ringkasan eksekutif

Label Agenda Yayasan, Jadwal Beririsan, Pemantauan Event Berjalan, Cash, dan Lihat Project untuk Approval diterapkan pada jalur tampilan terkait. Jabatan Executive Director diseragamkan pada UI, notifikasi, narasi pengajuan baru, dan template cetak aktif yang masih memakai Pelaksana Harian (ED). Key role `PLH`, enum pembayaran/status, kategori `foundation`, nama model/tabel, parameter filter, perhitungan, aturan konflik, dan otorisasi tetap sama.

Perbaikan yang sudah selesai sebelum sesi ini tidak diulang: legenda heat map, keterangan nominal pencairan, Approved Planning, nama tugas Melengkapi data event, dan PDF rekap honor. Sisa definisi angka Pola 2 serta Panduan Persekolahan tidak dimasukkan dalam implementasi ini.

## 3. Entitas dan jalur terdampak

| Kelompok | Hulu, keluaran, dan bukti |
|---|---|
| Agenda Yayasan | Label resource dan tambah/edit agenda, opsi kategori konflik, modal konflik event/project, hasil pemeriksa jadwal. Kategori `foundation` tetap digunakan. Lihat [resource](../../app/Filament/Resources/PenjadwalanHariPondasis/PenjadwalanHariPondasiResource.php) dan [EventScheduleConflictHelper](../../app/Utils/Event/EventScheduleConflictHelper.php). |
| Jadwal Beririsan | Widget JP mingguan, kartu/modal penjadwalan, modal approval/draft, form kalender, preview kalender browser/hasil cetak. Key seperti `status_gangguan`, `jadwal_bentrok`, `bentrok_jp`, dan `show_conflicts` tetap digunakan. Lihat [widget mingguan](../../app/Filament/Widgets/Penjadwalan/JpMingguanTableWidget.php), [preview Blade](../../resources/views/kalender-akademik-preview.blade.php), [preview JavaScript](../../public/Kalender/data/render-preview.js). |
| Pemantauan Event Berjalan | Judul [banner monitoring](../../resources/views/livewire/monitoring/monitoring-event-banner.blade.php). Query penentuan event aktif tidak diubah. |
| Cash | Helper SLA form pencairan, rincian modal Cash In/Defisit, dan [bukti penerimaan](../../resources/views/cetak/bukti-penerimaan.blade.php)/[bukti pengeluaran](../../resources/views/cetak/bukti-pengeluaran.blade.php). Label gabungan menjadi Cash/Transfer; nilai enum dan metode tersimpan tetap. |
| Lihat Project untuk Approval | Aksi `lihatProker` pada [tabel unit Approval RKT](../../app/Filament/Resources/ApprovalProgramKerjaPLHS/Tables/ApprovalProgramKerjaPLHSTable.php). URL dan tooltip tetap; tidak mengganti label handler Ajukan/Approve. |
| Executive Director | UI/notifikasi pengajuan, proposal, catatan ED, scorecard, indikator eskalasi tenggat; cetak rekap investasi/latar belakang, cek dan transfer. Label PDF honor dan rekap program kerja sebelumnya sudah benar. |

Tidak ada ID transaksi produksi yang disunting, migration baru, perubahan schema, atau backfill data historis. Narasi status pengajuan baru mengikuti label jabatan baru; narasi lama yang sudah tersimpan tidak ditulis ulang. API yang menggunakan hasil pemeriksa konflik menerima label presentasi baru melalui helper yang sama; struktur payload/kategori tidak berubah. Tidak ada template Excel terpisah yang memuat lima label pengganti pada jalur yang diubah; ekspor Excel anggaran tetap diuji bersama paritas web/PDF.

## 4. Kronologi dan audit trail

1. Memeriksa kode terbaru, status Git, AGENTS.md, serta keputusan pada audit Pola 3.
2. Baseline kelompok dashboard/konflik/approval/pencairan: 138 test, 926 assertion lulus. Baseline cetak/LPJ: 19 test, 131 assertion lulus.
3. Mengganti teks presentasi pada jalur terkait dan menambah pengujian closure serta keluaran PDF nyata.
4. Memeriksa hasil PDF melalui ekstraksi teks dan render Poppler, termasuk halaman tanda tangan investasi.
5. Menjalankan targeted test dan full suite sebelum commit.

Tidak membaca activity log atau database produksi. Tidak ada atribusi penyebab keluhan historis kepada pelaku tertentu. Test memakai fixture SQLite dan output sementara dalam `storage/framework/testing/pola3/`.

## 5. Analisis dan koreksi audit

- Keluhan istilah berasal dari literal presentasi yang tersebar di resource, helper, widget, notifikasi, dan template cetak. Penggantian pada satu layar tidak cukup; sumber label dan konsumen hilirnya diperiksa bersama.
- Tombol sumber Approval RKT ditemukan secara tepat sebagai `lihatProker` berlabel lama Lihat projects need approve. Ini tombol navigasi ke daftar project unit dengan filter organisasi, bukan handler mutasi Ajukan project.
- **Koreksi audit awal:** teks Pelaksana Harian (ED) di template `pdf.lpj` berada pada blok tanda tangan yang dikomentari. Label tersebut bukan keluaran PDF aktif. Template LPJ tidak diubah dan blok tidak diaktifkan.
- **Penolakan LPJ Finance:** tidak memerlukan perubahan logika aplikasi. Test header kini memiliki dua dataset Finance/Executive Director dan memastikan label sesuai enum penolaknya.
- Penggantian Jadwal Beririsan tidak mengendurkan validasi konflik atau mengubah status bahaya. Irisan jadwal tetap dievaluasi dengan aturan sebelumnya; tidak ada perubahan warna/ikon.
- Default nominal pencairan tetap sama. Helper yang menjelaskan pengajuan boleh di bawah budget telah ada sebelum pekerjaan ini.

## 6. Verifikasi

### Pengujian otomatis

- Targeted gabungan: **167 test, 1.103 assertion lulus**, mencakup unit/feature scorecard, konflik jadwal, approval, SLA pencairan, Cash In/Defisit, cetak, dan skema presentasi. Perintah mencakup `tests/Unit/ScheduleConflict`, `tests/Unit/Scorecard`, `tests/Feature/Scorecard`, `tests/Feature/Terminology`, `tests/Feature/Cetak`, serta file approval/SLA/Cash In terkait.
- Setelah penambahan test khusus eskalasi, `php artisan test tests/Feature/Terminology --compact`: **3 test, 6 assertion lulus**. Fixture opsi Group Cek memakai migration asli `2026_05_12_111218_create_group_ceks_table.php`, bukan kolom tebakan.
- Lint PHP pada 64 file yang berubah lulus. Dua script kalender lolos pemeriksaan sintaks dalam mode CommonJS/classic sesuai pemuatan `<script>` browser; mode module tidak dipakai karena file `app.js` lama memiliki deklarasi fungsi berulang. Tautan lokal laporan diperiksa dan `git diff --check` lulus.
- Closure yang dieksekusi: state/color/icon/tooltip widget mingguan pada tiga kondisi; format hitungan irisan event; tab kategori project dan format peserta; label tenggat eskalasi; aksi navigasi Approval RKT; indikator penolakan LPJ Finance/ED.
- `php artisan test --compact`: **1.087 test, 5.785 assertion lulus**, exit code 0; durasi 977,28 detik. Log tersimpan pada `storage/framework/testing/pola3/full-suite.log` (artefak lokal yang tidak di-commit).
- Beberapa pemanggilan PHPUnit dalam sandbox tidak dapat membuka `vendor/autoload.php`; dijalankan ulang di luar sandbox dengan izin. Kegagalan awal test baru berupa import test, pemakaian array sebagai Collection, dan fixture Group Cek yang belum tersedia telah diperbaiki tanpa mengubah aturan aplikasi atau melonggarkan assert.

### Bukti PDF dan kanal hilir

Enam PDF nyata dihasilkan melalui Dompdf: bukti Cash pengeluaran, bukti penerimaan Cash/Transfer, cek, transfer, rekap investasi, dan rekap latar belakang. Header PDF diperiksa; pypdf mengekstrak teks label; setiap halaman relevan dirender ke PNG dan diperiksa. Label baru terbaca tanpa terpotong/bertumpuk. Rekap investasi berjumlah dua halaman pada fixture kosong, dengan tanda tangan ED pada halaman kedua. Tidak ada perubahan layout untuk memaksakan jumlah halaman.

Tambahan verifikasi transfer memakai A5 landscape sesuai controller (`595,28 × 419,53 pt`), di luar fixture test cetak generik A4. Render satu halaman tersebut juga diperiksa; label ED tetap muat. Bukti penerimaan/pengeluaran diuji A5 landscape; cek dan rekap memakai A4 landscape.

Test cetak yang sudah ada tetap menjalankan keluaran Excel/PDF dan paritas filter web. Fixture dokumen resmi mencakup kondisi tanpa baris serta transfer berisi nominal; penerimaan/pengeluaran memakai fixture transaksi Cash In/Defisit. Ini tidak mengklaim reproduksi seluruh dokumen historis produksi atau semua kombinasi panjang data.

Pemeriksaan manual browser penuh/light-dark belum dilakukan. Perubahan ini tidak mengubah CSS atau struktur layout; render Livewire/Blade dan closure terkait diuji. Poppler mengeluarkan peringatan font display Symbol/ArialUnicode di lingkungan, tetapi label Latin yang diubah berhasil diekstrak dan terlihat pada gambar render.

## 7. Pemisahan pekerjaan tersisa

- **Pola 3 menunggu keputusan:** warna penambahan pagu dan ikon keterisian. Tidak ada permintaan ulang untuk lima istilah yang sudah disetujui.
- **Pola 3 perlu data kasus jika berulang:** keluhan tanggal merah/akhir pekan dan Kabid Keu pada dokumen historis belum direproduksi.
- **Pola 2 tetap terpisah:** judul/deskripsi angka Planning/Preparation/Reporting, dua nama serapan, keyword sumber dana, penjelasan rasio/sisa. Keputusannya mengikuti [laporan Pola 2](2026-10-20-laporan-audit-pola-2-label-definisi-angka.md), bukan digabung ke penggantian istilah ini.
- **Panduan Persekolahan:** tetap ditunda sesuai instruksi pengguna. Isi panduan tidak dirombak.
