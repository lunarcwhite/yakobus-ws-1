# Direktori Laporan & Investigasi Data (Reports & Investigations)

Direktori `docs/reports-investigations/` berfungsi sebagai arsip terstruktur untuk menampung seluruh hasil audit data, investigasi anomali transaksi finansial/operasional, serta analisis forensik log aktivitas pada sistem **Yakobus Workspace 1 (WS-1)**.

---

## 1. Tujuan Direktori

1. **Dokumentasi Transparansi & Forensik**: Mencatat investigasi terhadap keluhan pengguna (*user inquiries*), perbedaan saldo finansial (anggaran, pencairan, realisasi, Cash In, Defisit), atau anomali status siklus 5 fase.
2. **Klarifikasi Berbasis Bukti**: Menghubungkan temuan dengan data faktual database (`database tables`), jejak audit pengguna (`activity_logs`), dan logika kode (*business logic helpers*).
3. **Rujukan & Pembelajaran Tim**: Menjadi acuan bagi tim pengembang (*developer*), tim *support*, bagian Keuangan, maupun pimpinan unit saat terjadi pertanyaan serupa di masa mendatang.

---

## 2. Standar Penamaan File

Setiap dokumen investigasi wajib menggunakan format penamaan standar berbasis tanggal:

```
YYYY-MM-DD-investigasi-[topik-atau-kasus].md
YYYY-MM-DD-laporan-audit-[topik-atau-kasus].md
```

**Contoh:**
- `2026-10-13-investigasi-cash-in-event-7-kaih.md`
- `2026-10-20-laporan-audit-dokumentasi.md`
- `2026-11-05-investigasi-selisih-plafon-unit-sd.md`
- `2026-12-01-investigasi-duplikasi-pencairan-transfer.md`

---

## 3. Struktur Standar Dokumen Investigasi

Setiap laporan audit disusun dengan struktur yang mudah dipahami oleh manajemen (*human-readable*) sekaligus akurat secara teknis:

1. **Metadata Laporan**: Tanggal audit, pelapor/inquiry, status temuan, referensi modul terkait.
2. **Ringkasan Eksekutif (*Executive Summary*)**: Inti temuan, kesimpulan singkat, dan jawaban langsung atas pertanyaan pengguna.
3. **Identifikasi Entitas & Objek Audit**: Rincian program kerja, unit organisasi, kode transaksi, dan record terkait.
4. **Kronologi & Forensik Log Aktivitas (*Timeline & Audit Trail*)**: Urutan kejadian berbasis timestamp, pelaku (*causer*), dan perubahan state.
5. **Analisis Akar Masalah (*Root Cause Analysis*)**: Bedah formula perhitungan, kode sistem, dan pemicu transaksi.
6. **Peta Navigasi Menu Sistem**: Lokasi menu di antarmuka Filament untuk verifikasi oleh pengguna/admin.
7. **Rekomendasi & Tindak Lanjut (*Action Items*)**: Saran operasional, perbaikan data, atau saran peningkatan sistem (*UX/logic*).

---

## 4. Daftar Laporan Investigasi

| Tanggal | File Laporan | Topik / Kasus | Status |
|---|---|---|---|
| 2026-11-18 | [Label kosong pada Select Filament](2026-11-18-investigasi-label-null-select-filament.md) | Dropdown gagal dirender saat label opsi bernilai NULL | 2.158 tes lulus; pemicu spesifik di production belum diketahui |
| 2026-11-17 | [Informasi cek pencairan](2026-11-17-informasi-cek-pencairan.md) | Nomor/tanggal cek cash dan filter tipe Approved | 2.156 test / 13.827 assertion lulus; visual/deployment belum diverifikasi |
| 2026-11-13 | [Koreksi tanggal pencairan](2026-11-13-investigasi-koreksi-tanggal-pencairan.md) | Koreksi periode pengajuan approved, perlindungan LPJ dan jejak aktivitas | 2.127 tes lulus; data event 603 tidak diubah |
| 2026-11-05 | [Perbaikan filter chart Dashboard Anggaran](2026-11-05-perbaikan-filter-chart-dashboard-anggaran.md) | Scope selisih lintas chart/kartu/rekap, approval project honor ekskur, Planning aktif donut dan judul | Selesai; 2.166 test / 14.414 assertion lulus; batas verifikasi visual dicatat |
| 2026-11-05 | [Audit filter Dashboard Anggaran dan chart](2026-11-05-laporan-audit-filter-dashboard-anggaran-chart.md) | Matriks sembilan filter pada empat chart; reproduksi selisih budget, approval project honor ekskur dan event nonaktif pada donut | Audit selesai; ditindaklanjuti pada laporan perbaikan filter chart |
| 2026-11-05 | [Periode Budget Overview](2026-11-05-investigasi-periode-budget-overview.md) | Pemisahan bulan–tahun event/honor, Preparation April Rp936.400 dan penanda di luar periode TA | Selesai; 2.159 test / 14.242 assertion lulus; batas verifikasi visual dicatat |
| 2026-10-30 | [Pembeda linimasa induk dan Juli Forum Kurikulum](2026-10-30-pembeda-linimasa-induk-dan-juli-forum-kurikulum.md) | Master 6/24 selesai, Juli 22/22; audit rekonsiliasi 584369 membuktikan 0 perubahan Juli sebelum/sesudah/sekarang; master terakhir diperbarui Juni | Audit read-only selesai; tidak ditemukan efek samping pada lokal; production aktif belum diperiksa |
| 2026-10-30 | [Penyamaan seluruh linimasa Agustus dengan Juli](2026-10-30-rekonsiliasi-penuh-linimasa-forum-agustus.md) | v2: seluruh 22 rencana Juli termasuk KSP; 4 tugas khusus Agustus masuk arsip audit, bukti dan approval tetap | Dry-run lokal berhasil; belum apply bisnis; 2.076 test / 13.372 assertion lulus |
| 2026-10-30 | [Rekonsiliasi linimasa Forum Agustus](2026-10-30-implementasi-rekonsiliasi-linimasa-forum-agustus.md) | Dua perintah singkat: 10 koreksi tanggal + 4 tugas, approval/bukti/edit Agustus tetap; snapshot, transaksi dan audit sistem | Arsip v1, digantikan v2; 2.074 test / 13.351 assertion lulus saat implementasi |
| 2026-10-30 | [Snapshot production linimasa Agustus Forum Kurikulum](2026-10-30-audit-snapshot-prod-linimasa-agustus-forum-kurikulum.md) | db_prod_30_okt: approval 30 Oktober terkonfirmasi; 16 pasangan (12 berbeda), 5 kandidat tugas hilang, 4 khusus Agustus | Audit read-only selesai; diff rekonsiliasi tersedia; belum koreksi data |
| 2026-10-30 | [Linimasa Agustus Forum Kurikulum setelah laporan approval](2026-10-30-investigasi-lanjutan-linimasa-agustus-forum-kurikulum.md) | Data lama berbeda dari Juli; approval tidak otomatis merekonsiliasi; lokal masih Submitted | Audit lokal read-only; menunggu tautan/snapshot aplikasi pelapor sebelum koreksi |
| 2026-10-30 | [Edit budget event SUPER_ADMIN](2026-10-30-investigasi-edit-budget-event-super-admin.md) | Pengecualian penguncian Event Budget berdasarkan PIC/unit/status proposal untuk SUPER_ADMIN | Terverifikasi: 2.065 test / 13.274 assertion lulus; browser belum diperiksa |
| 2026-10-29 | [Grouping header halaman berdasarkan kategori](2026-10-29-laporan-pengelompokan-header-halaman-berdasarkan-kategori.md) | 14 grup baru pada 11 halaman: Persetujuan, Pengajuan, Eskalasi, Navigasi dan Kelola Data; linimasa tetap langsung | Selesai; 2.040 test / 13.215 assertion lulus |
| 2026-10-29 | [Mapping kategori tombol header halaman](2026-10-29-laporan-audit-kategori-tombol-header-halaman.md) | 13 kategori fungsi, inventaris 188 deklarasi dan Approve/Reject pada delapan halaman | Pemetaan selesai; ditindaklanjuti grouping kategori |
| 2026-10-29 | [Header Siswa dan Administrasi LPJ](2026-10-29-implementasi-header-siswa-administrasi-lpj.md) | Dua rekomendasi audit diterapkan; hak akses, proses utama dan linimasa dipertahankan | Selesai: 2.019 test/13.087 assertion lulus; browser memakai fixture grup asli |
| 2026-10-29 | [Tinjauan seluruh header halaman](2026-10-29-audit-seluruh-header-halaman.md) | 188 deklarasi: 8 sudah terkelompok, Siswa prioritas, Administrasi LPJ opsional; tiga API lama tambahan | Audit selesai; dua rekomendasi ditindaklanjuti pada laporan implementasi |
| 2026-10-29 | [Implementasi status minggu merah](2026-10-29-investigasi-implementasi-status-minggu-merah.md) | Demand, flag gangguan, tooltip, dan cache mingguan hanya untuk event pengganggu merah | Selesai / Terverifikasi (2.009 test lulus) |
| 2026-10-29 | [Aturan warna status minggu](2026-10-29-investigasi-rule-warna-minggu-status.md) | Rumus oranye/hijau, sumber event, dan cakupan perubahan merah saja | Analisis selesai / Belum mengubah aplikasi |
| 2026-10-29 | [Pengelompokan header halaman](2026-10-29-pengelompokan-header-halaman.md) | Delapan halaman, kelompok aksi pendukung dan header responsif; preservasi merge penjadwalan/salin rencana | 1.988 test/12.900 assertion lulus; browser desktop/ponsel memakai fixture |
| 2026-10-29 | [Selisih Design dan PDF Live-in](2026-10-29-investigasi-selisih-design-pdf-live-in.md) | Sumber snapshot PDF disamakan dengan modal; event 70 menjadi Rp181.099.500 | Selesai; targeted 21 / full 1.988 test lulus; PDF lokal terverifikasi |
| 2026-10-29 | [Integrasi feat/penjadwalan ke dev](2026-10-29-investigasi-merge-dev-penjadwalan.md) | Resolusi konflik cache/indeks dan integrasi filter warna dengan ACL/tanggal | Selesai / Terverifikasi (1.973 test lulus) |
| 2026-10-29 | [Ekspor status warna event](2026-10-29-investigasi-export-status-warna-event.md) | Pengisian warna melalui XLSX dan import berdasarkan ID event | Selesai / Terverifikasi (1.059 test lulus) |
| 2026-10-29 | [Investigasi status warna API penjadwalan](2026-10-29-investigasi-status-warna-api-penjadwalan.md) | Hanya event merah/biru pada API kalender terautentikasi | Selesai / Terverifikasi (1.055 test lulus) |
| 2026-10-28 | [Perluasan panduan workflow](2026-10-28-perluasan-panduan-workflow.md) | Tambahan 33 halaman / 31 artikel Perencanaan, LPJ, Cash In, Defisit dan Honor; indeks review 39 halaman | Full 1.964 test / 12.662 assertion lulus; targeted 211 / 2.259; siap review pengguna |
| 2026-10-28 | [Pilot panduan pencairan](2026-10-28-implementasi-pilot-panduan-pencairan.md) | Enam halaman, panel bantuan sesuai peran, petunjuk operasional, URL dan pencarian isi | Full suite 1.897 test / 11.447 assertion lulus; targeted 39 / 409; browser terhalang alat |
| 2026-10-28 | [Kajian panduan per halaman](2026-10-28-laporan-audit-panduan-kontekstual.md) | Fondasi PanduanSistem, bantuan sesuai halaman/peran, konten operasional dan tahapan penerapan | Kajian kode selesai; 9 test / 151 assertion lulus; usulan belum diimplementasikan |
| 2026-10-28 | [Nested loop rekap Project](2026-10-28-perbaikan-nested-loop-rekap-project.md) | Project → Event → Frekuensi dalam satu tabel HTML/PDF dan sheet utama Excel; transaksi dasar tetap tersedia untuk penjumlahan | Full 1.886 test / 11.280 assertion lulus; 8 workbook cocok; PDF ditinjau; browser berhenti di login |
| 2026-10-28 | [Rincian rekap Project/Event/Frekuensi](2026-10-28-rincian-rekap-project-event-frekuensi.md) | Pilihan rincian HTML/PDF, dua sheet Excel, honor tidak diduplikasi, scope RAB historis dan ACL builder | Full 1.878 test / 11.189 assertion lulus; audit aktual 48 perbandingan cocok; PDF ditinjau; browser manual terhalang |
| 2026-10-28 | [Optimasi rekap dan komponen budget](2026-10-28-optimasi-rekap-dan-komponen-budget.md) | Agregasi batch, filter aktif, komponen LPJ/honor/non-Cash, presisi dan paritas HTML/PDF/Excel | Full 1.837 test / 10.822 assertion lulus; targeted 121/891; query 9.820 menjadi 71; browser manual terhalang kontrol URL |
| 2026-10-28 | [Bukti rekonsiliasi budget lintas menu](2026-10-28-pembuktian-rekonsiliasi-budget-lintas-menu.md) | Database aktual, matriks 12 filter, kolom LPJ/pencairan, PDF/Excel dan kasus 7 KAIH | Audit read-only; kesamaan sesuai cakupan dan batas resolver honor |
| 2026-10-28 | [Opsi Execution pada cetak rekap](2026-10-28-investigasi-opsi-execution-cetak-rekap.md) | Opsi dihapus, parameter Execution ditolak pada HTML/PDF/Excel; helper internal dan fase operasional tetap | Targeted 72 test / 683 assertion dan full suite 1.804 test / 10.761 assertion lulus; rekap investasi terpisah dilaporkan |
| 2026-10-27 | [Perbaikan modal empat fase Monitoring Budget](2026-10-27-perbaikan-modal-monitoring-budget-empat-fase.md) | Filter sumber/approval, rincian frekuensi, total fase, PDF/XLSX dan inventaris pemakai helper lain | Full suite 1.789 test / 10.685 assertion lulus; browser nyata dibatasi alat |
| 2026-10-27 | [Sumber Reporting/LPJ Dashboard Budget](2026-10-27-investigasi-sumber-reporting-lpj-dashboard-budget.md) | Sumber realisasi/honor, cakupan monitoring, paritas cetak/Excel dan perbedaan filter modal | Audit awal 68 test / 692 assertion; data 7 KAIH terverifikasi; dilanjutkan laporan perbaikan empat fase |
| 2026-10-27 | [Selisih Planning antardashboard](2026-10-27-investigasi-selisih-planning-dashboard-preparation.md) | Rekonsiliasi 3 total: Rp11.395.000 status approval project dan Rp8.985.000 event Non Active | Terverifikasi; pengguna mengonfirmasi selisih approval; tanpa perubahan angka |
| 2026-10-27 | [Planning aktif dan riwayat event nonaktif](2026-10-27-planning-aktif-dan-riwayat-event-nonaktif.md) | Planning konsisten, perapian dashboard, tabel riwayat dan penutupan Preparation | Selesai |
| 2026-10-27 | [Implementasi Dashboard Preparation](2026-10-27-laporan-implementasi-dashboard-preparation.md) | Planning vs seluruh pengajuan, penerimaan terpisah, alokasi honor proporsional, sumber angka dan PDF/Excel | Selesai; regresi 131 test / 956 assertion dan full suite 1.754 test / 10.416 assertion lulus |
| 2026-10-27 | [Kajian pemisahan dashboard budget](2026-10-27-investigasi-pemisahan-dashboard-budget.md) | Tiga pasangan fase, keterlacakan komponen dan paritas PDF/Excel | Usulan desain; belum implementasi/runtime |
| 2026-10-27 | [Vanilla CSS modal salin rencana](2026-10-27-perbaikan-vanilla-css-modal-salin-rencana.md) | Blade ter-scope, CSS variables, light/dark, grid responsif, sumber per tanggal dan tabel ringkasan | Browser nyata diperiksa; targeted 30 test/135 assertion lulus; full 1.736 lulus/1 gagal pada tabel pencairan sebelumnya; belum commit |
| 2026-10-27 | [Salin rencana antarfrekuensi](2026-10-27-perbaikan-salin-rencana-antarfrekuensi.md) | Sumber eksplisit per tanggal, status/bukti direset, linimasa bertahan saat approval dan PDF rundown | Targeted lulus; full 1.735 lulus/1 gagal pada perubahan tabel pencairan sebelumnya; belum commit; Agustus tidak diubah |
| 2026-10-27 | [Penarikan Juli ke Agustus Forum Kurikulum](2026-10-27-investigasi-penarikan-juli-agustus-forum-kurikulum.md) | Event 382 / frekuensi 19329 mengambil blueprint induk, bukan versi Juli; audit 24 tugas awal dan mutasi lanjutan | Salah sumber terverifikasi pada database lokal; belum perbaikan aplikasi/data |
| 2026-10-26 | [Selisih realisasi LPJ dan rekap program kerja](2026-10-26-investigasi-selisih-realisasi-lpj-rekap-program-kerja.md) | Eliminasi item belanja riil LPJ yang tidak tercantum di RAB perencanaan awal (Air Mineral Rp 114.000) pada BudgetPhaseCalculator | Selesai diperbaiki; targeted test lulus; full suite 1.712 test / 10.026 assertion lulus (100% PASS) |
| 2026-10-26 | [TextInputColumn non-tanggal ke modal](2026-10-26-migrasi-textinputcolumn-non-tanggal-ke-modal.md) | 12 kolom pada rekap honor, rundown dan anggaran; izin modal pencairan lama dipertahankan | 1.711 full suite / 10.020 assertion lulus; browser belum diverifikasi |
| 2026-10-26 | [Audit lanjutan grouping terpusat](2026-10-26-laporan-audit-grouping-terpusat-lanjutan.md) | Header, nested record, bulk, role/disabled dan menu Blade; 9 skenario regresi tambahan | Tidak ada bug fatal tambahan pada skenario teruji; 39 targeted dan 1.706 full suite lulus; browser belum diverifikasi |
| 2026-10-26 | [Record aksi tabel tertahan](2026-10-26-investigasi-record-aksi-tabel-tertahan.md) | Grouping terlambat menyebabkan tombol baris lain membawa recordKey sebelumnya | Diperbaiki; 560 targeted dan 1.697 full suite lulus; browser diblokir alat |
| 2026-10-26 | [Modal update honor Keuangan](2026-10-26-perubahan-modal-update-honor-keuangan.md) | Edit nominal melalui modal; checkbox transport dipertahankan; validasi ulang saat simpan | 1.697 full suite / 9.928 assertion lulus; browser/MySQL belum diverifikasi |
| 2026-10-23 | [Keterbacaan tabel lima role](2026-10-23-perbaikan-keterbacaan-tabel-lima-role.md) | MANAJEMEN, PENGURUS_YAYASAN, PURCHASING, UNIT, YAYASAN: 56 Filament dan 13 Blade tambahan | Teruji: 1.693 test / 9.857 assertion; browser fixture diperiksa; login nyata per menu belum diperiksa |
| 2026-10-23 | [Perbaikan keterbacaan tabel PLH](2026-10-23-perbaikan-keterbacaan-tabel-plh.md) | Tujuh konfigurasi Filament dan delapan tabel detail scorecard | Teruji: 1.427 test / 7.994 assertion; browser fixture diperiksa; login nyata belum diperiksa satu per satu |
| 2026-10-23 | [Audit keterbacaan tabel PLH](2026-10-23-laporan-audit-keterbacaan-tabel-plh.md) | Enam tabel Filament, delapan tabel modal scorecard dan satu halaman bersyarat belum distandardisasi | Audit kode selesai; belum implementasi atau verifikasi browser/runtime PLH |
| 2026-10-23 | [Keterbacaan tabel PIC](2026-10-23-perbaikan-keterbacaan-tabel-pic.md) | 39 tabel PIC dan detail, teks utuh, kolom Project pilihan, batas lebar teks ponsel | Teruji: 1.260 test / 7.001 assertion; browser fixture diperiksa; menu login nyata belum diperiksa satu per satu |
| 2026-10-23 | [Keterbacaan tabel PIC_EVENT](2026-10-23-perbaikan-keterbacaan-tabel-pic-event.md) | 18 tabel Filament/Blade tambahan, tanggal induk pilihan, teks utuh, regresi role pada tabel bersama | Teruji: 1.312 test / 7.338 assertion; fixture dana/modal diperiksa; login nyata belum diperiksa satu per satu |
| 2026-10-23 | [Keterbacaan tabel KEPALA_UNIT](2026-10-23-perbaikan-keterbacaan-tabel-kepala-unit.md) | 20 tabel tambahan pada persetujuan, kelas, penjadwalan dan detail JP/konflik | Teruji: 1.368 test / 7.664 assertion; fixture kelas/JP diperiksa; login nyata belum diperiksa satu per satu |
| 2026-10-22 | [Keterbacaan tabel KEUANGAN](2026-10-22-perbaikan-keterbacaan-tabel-keuangan.md) | 30 tabel Filament, 4 laporan honor, pilihan indikator matriks dan header rincian anggaran | Tahap awal teruji: 1.220 test / 6.750 assertion; fixture browser terverifikasi, seluruh menu berdata memerlukan login |
| 2026-10-22 | [Ringkasan Approved Planning](2026-10-22-investigasi-ringkasan-approved-planning.md) | Total proposal disetujui pada komponen rekonsiliasi bersama, PDF dan Excel; kelengkapan fixture approval | Selesai: full suite 1.185 test/6.674 assertion lulus; PDF/Excel diperiksa |
| 2026-10-22 | [Paritas filter dashboard dan cetak rekap](2026-10-22-investigasi-paritas-filter-dashboard-anggaran-cetak-rekap.md) | Empat kontrol filter, selisih per event pada rekap/PDF/Excel dan default berbudget aktif | Selesai: targeted 78 test/807 assertion; full suite 1.185 test/6.653 assertion lulus; PDF/Excel diperiksa; browser aplikasi membutuhkan login |
| 2026-10-22 | [Aksi tunggal tabel](2026-10-22-perbaikan-aksi-tunggal-tabel.md) | Satu aksi langsung; beberapa aksi memakai dropdown Aksi, tetap di kanan | Selesai: targeted 27 test/220 assertion; full suite 1.183 test/6.583 assertion lulus |
| 2026-10-22 | [Kolom Aksi kosong](2026-10-22-investigasi-kolom-aksi-kosong.md) | Hilangkan seluruh kolom jika semua aksi halaman aktif tersembunyi; pertahankan alignment tabel campuran | Selesai: targeted 25 test/204 assertion; full suite 1.181 test/6.567 assertion lulus |
| 2026-10-22 | [Cakupan aturan AGENTS.md](2026-10-22-audit-cakupan-aturan-agents.md) | Enam aturan terbaru: Preparation, Planning, sumber budget, cache, loading dan kalender | Selesai: aturan ditambahkan ke AGENTS.md dan narasi Preparation diselaraskan |
| 2026-10-22 | [Pengelompokan header tabel](2026-10-22-pengelompokan-header-tabel.md) | Inventaris 35 header; pengecualian enam tombol linimasa tampil langsung, tersisa 7 dropdown/6 tabel | Linimasa: 1.174 test/6.522 assertion lulus; browser panel asli membutuhkan login |
| 2026-10-22 | [Kejelasan scorecard Preparation dan pembayaran](2026-10-22-investigasi-judul-scorecard-preparation.md) | Basis campuran Cash diambil, pengajuan non-Cash/honor dan catatan transfer Finance | Terverifikasi: 1.168 test/6.442 assertion; isi Excel dan render PDF diperiksa |
| 2026-10-21 | [Optimasi query Dashboard Budget dan drill-down](2026-10-21-perbaikan-query-dashboard-budget-dan-drilldown.md) | P6-Q1–Q3: metadata/tahun per request, fase/grup tabel dan render/agregasi modal | Teruji: 1.167 test/6.429 assertion dan 5 test JavaScript; pengukuran data pengguna tersisa |
| 2026-10-21 | [Profil query Dashboard Budget dan drill-down](2026-10-21-investigasi-query-dashboard-budget-dan-drilldown.md) | Query schema/tahun berulang, fase per baris, render kartu saat modal, agregasi per event/unit dan probe antrean | Analisis: 4 skenario/24 assertion; belum implementasi P6-Q1–Q3 |
| 2026-10-21 | [Optimasi render dan loading Dashboard Budget Pola 6](2026-10-21-perbaikan-pola-6-loading-dashboard-budget.md) | Cache selama lifecycle grafik, hasil bersama judul/series, spinner/timer dan pesan gagal | Prioritas teruji: 1.160 test/6.376 assertion, 5 test JavaScript; profiling akun pengguna tersisa |
| 2026-10-21 | [Audit Pola 6: loading Dashboard Budget](2026-10-21-laporan-audit-pola-6-loading-rincian-scorecard.md) | Halaman awal, filter dan rincian; pengulangan agregasi grafik terbukti pada probe terisolasi, usulan indikator loading | Belum implementasi/profiling browser; 49 test, 460 assertion lulus |
| 2026-10-21 | [Posisi menu Aksi di modal scorecard](2026-10-21-perbaikan-posisi-menu-aksi-modal-scorecard.md) | Koreksi menu meleset dan tertinggal memakai native popover; pengujian modal asli | Selesai / 1.161 test, 6.383 assertion lulus |
| 2026-10-21 | [Aksi tabel Pola 5 di kanan](2026-10-21-perbaikan-pola-5-aksi-tabel-kanan.md) | Dropdown Aksi dan kolom sticky pada tabel Filament, modal dan laporan kustom | Implementasi awal / regresi posisi modal ditindaklanjuti pada laporan terbaru |
| 2026-10-21 | [Audit awal Pola 5](2026-10-21-laporan-audit-pola-5-struktur-navigasi-cetak.md) | Struktur tabel, navigasi dan cetak; urutan tanggal di-skip pengguna | Aksi kanan ditindaklanjuti pada laporan perbaikan |
| 2026-10-21 | [Keselarasan budget lintas halaman](2026-10-21-perbaikan-keselarasan-budget-lintas-halaman.md) | Sumber angka Design/Planning, filter tabel, empat bagian BOS/investasi, cetak dan Excel | Selesai / 1.144 test, 6.276 assertion lulus |
| 2026-10-21 | [Perbaikan Approved Planning berbasis proposal](2026-10-21-perbaikan-approved-planning-proposal.md) | Toggle Approved Planning memfilter event berdasarkan proposal final pada semua kanal anggaran | Selesai / 1.139 test, 6.187 assertion lulus |
| 2026-10-21 | [Audit ulang keluhan Dashboard Budget](2026-10-21-investigasi-keluhan-dashboard-budget.md) | Keselarasan Design/RKT/ekspor, beda Approved Planning dengan proposal, presisi dua desimal | Audit selesai / 62 test, 451 assertion lulus; filter proposal dashboard belum terpenuhi |
| 2026-10-21 | [Rentang kalender P4-04](2026-10-21-perbaikan-pola-4-rentang-kalender.md) | Event lintas bulan tetap tampil selama beririsan dengan rentang, dua endpoint daftar dan cache | Selesai / 1.137 test, 6.143 assertion lulus |
| 2026-10-21 | [Label Pola 2, cakupan honor, dan validasi unit rekap](2026-10-21-perbaikan-label-pola-2-dan-validasi-unit-rekap.md) | Istilah/rasio, honor Preparation selain ditolak Finance, paritas rekap, HTTP 403 untuk unit tidak valid | Selesai / 1.131 test, 6.107 assertion lulus; Panduan Persekolahan tetap ditunda |
| 2026-10-21 | [Backlog tindak lanjut Pola 2–6 dan Dashboard Finance](2026-10-21-backlog-tindak-lanjut-pola-2-4-dashboard-finance.md) | Sisa Pola 5, aksi kanan selesai, penundaan tetap berlaku; sesi baru mulai Pola 6 loading lambat | Pola 6 prioritas berikutnya / sisa Pola 5 ditunda |
| 2026-10-21 | [Implementasi Dashboard Finance](2026-10-21-laporan-implementasi-dashboard-finance.md) | KPI pencairan Cash/Transfer, LPJ berbudget menunggu Finance, monitoring event berbudget | Implementasi versi pertama teruji (1.123 test, 5.973 assertion); redesain masih terbuka sesuai backlog |
| 2026-10-21 | [Perbaikan API kalender PIC Pola 4](2026-10-21-perbaikan-pola-4-api-kalender-pic.md) | Filter jenjang lintas unit berdasarkan peserta, penugasan personal PIC dan undangan unit, kedua endpoint daftar | Selesai / 1.119 test, 5.950 assertion lulus; konteks token/cache tetap ditunda |
| 2026-10-21 | [Perbaikan menu PIC/Finance Pola 4](2026-10-21-perbaikan-pola-4-menu-pic-finance.md) | Visibilitas Dashboard Penjadwalan PIC, Kalender Pendidikan Finance dan Rekap Latar Belakang Finance; PIC_EVENT dipertahankan | Navigasi selesai (1.106 test, 5.898 assertion); API kalender telah ditindaklanjuti dalam laporan terpisah |
| 2026-10-21 | [Audit Pola 4: filter dan cakupan data](2026-10-21-laporan-audit-pola-4-filter-cakupan-data.md) | ACL/filter kalender, konteks token/cache, opsi kelas, rekap lintas kanal dan relevansi per role | Audit selesai / Menunggu keputusan bisnis; 23 test, 189 assertion lulus |
| 2026-10-20 | [Perbaikan warna dan ikon Pola 3](2026-10-20-perbaikan-pola-3-warna-ikon.md) | Warning untuk penambahan pagu dan ikon informasi untuk data belum terisi | Selesai / 1.094 test, 5.832 assertion lulus |
| 2026-10-20 | [Perbaikan istilah Pola 3](2026-10-20-perbaikan-pola-3-istilah.md) | Lima istilah disetujui dan konsistensi Executive Director, closure dan keluaran PDF | Selesai / 1.087 test, 5.785 assertion lulus; warna/ikon selesai pada laporan lanjutan |
| 2026-10-20 | [Audit Pola 3: istilah dan visual](2026-10-20-laporan-audit-pola-3-istilah-visual.md) | Istilah, status LPJ, jabatan, warna, ikon; pisahkan perbaikan selesai dan sisa Pola 2 | Audit selesai / Keputusan istilah, warna dan ikon ditindaklanjuti dalam dua laporan perbaikan |
| 2026-10-20 | [Filter proposal tab Planning](2026-10-20-perbaikan-filter-proposal-tab-planning.md) | Filter opsional Proposal Disetujui, keterangan snapshot Design/data Planning, pembatasan project | Selesai / 1.076 test, 5.738 assertion lulus |
| 2026-10-20 | [Audit Pola 2: label dan definisi angka](2026-10-20-laporan-audit-pola-2-label-definisi-angka.md) | Label Planning/Preparation/Reporting, definisi serapan, sumber dana, jadwal dan panduan; pisahkan hasil Pola 1 | Sebagian diterapkan: filter/keterangan Planning serta label/cakupan honor ditindaklanjuti; Panduan Persekolahan ditunda |
| 2026-10-20 | [Perbaikan sinkronisasi angka anggaran](2026-10-20-perbaikan-sinkronisasi-angka-anggaran.md) | Fase, unit Finance, Design RKT, sumber angka, honor pengajuan dan presisi tampilan | Selesai / 1.074 test dan 5.723 assertion lulus |
| 2026-10-20 | [Audit sinkronisasi angka anggaran](2026-10-20-laporan-audit-sinkronisasi-angka-anggaran.md) | Pemetaan rumus/filter dashboard, rincian, RKT, PDF dan Excel; planning strict, unit Finance, penelusuran transaksi dan presisi | Audit statis selesai / Reproduksi data dan keputusan bisnis diperlukan |
| 2026-10-20 | [Audit AGENTS.md](2026-10-20-laporan-audit-agents.md) | Konsistensi aturan, contoh otorisasi null, default finansial, enum, dan pengujian filter | 10 temuan awal + 6 lanjutan ditangani / Runtime contoh filter belum terverifikasi |
| 2026-10-13 | [`2026-10-13-investigasi-cash-in-event-7-kaih.md`](2026-10-13-investigasi-cash-in-event-7-kaih.md) | Analisa munculnya 2 record Cash In otomatis pada event "7KAIH Pemberian Makan Gizi Seimbang" (Unit TK) | Selesai / Terverifikasi |
| 2026-10-14 | [`2026-10-14-laporan-penyelesaian-dan-perbaikan-cash-in-7kaih.md`](2026-10-14-laporan-penyelesaian-dan-perbaikan-cash-in-7kaih.md) | Tindak lanjut, perbaikan sistem, dan pemecahan pencairan multi-bulan Event 7KAIH | Selesai / Terimplementasi |
| 2026-10-20 | [`2026-10-20-laporan-audit-dokumentasi.md`](2026-10-20-laporan-audit-dokumentasi.md) | Audit kualitas, konsistensi, integritas tautan, dan status dokumentasi `docs/` | Selesai / Terimplementasi |
| 2026-10-20 | [`2026-10-20-investigasi-selisih-honor-scorecard.md`](2026-10-20-investigasi-selisih-honor-scorecard.md) | Selisih `Honorarium Disetujui` vs `Realisasi Honorarium` pada modal drill-down Scorecard Budget | Selesai — Opsi B diterapkan |
| 2026-10-20 | [`2026-10-20-investigasi-selisih-honor-cetak-rekap.md`](2026-10-20-investigasi-selisih-honor-cetak-rekap.md) | Selisih honor Cetak Rekap Honor (`all_active`) vs Scorecard Budget; ditemukan bug tabel Honor Ekskur | Temuan terverifikasi / Menunggu keputusan |
