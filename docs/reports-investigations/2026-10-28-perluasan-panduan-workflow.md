# Perluasan Panduan Perencanaan, LPJ, Cash In, Defisit dan Honor

- Tanggal: 28 Oktober 2026.
- Pemicu: pengguna meminta melanjutkan panduan modul lain untuk direview satu per satu.
- Status: konten dan pemasangan selesai; verifikasi otomatis lulus; menunggu review isi oleh pengguna.
- Cakupan: 33 halaman tambahan dan 31 artikel baru. Bersama [pilot pencairan](2026-10-28-implementasi-pilot-panduan-pencairan.md), total menjadi 39 halaman dan 37 artikel operasional.

## 1. Ringkasan Eksekutif

Bantuan kontekstual diperluas ke lima modul. Panduan dibedakan berdasarkan tugas: memilih project/event, mengisi proposal, merencanakan frekuensi, mengirim/memeriksa LPJ, mencatat penerimaan/penggantian biaya, mengajukan/menyetujui honor, membaca rekap dan mencatat pembayaran. Halaman tambah/edit Cash In serta Defisit berbagi artikel karena memakai form dan tugas yang sama.

Pengguna dapat meninjau pemasangan melalui [indeks review halaman, link dan role](../panduan-pengguna/daftar-review-panduan.md). Link aplikasi di indeks disusun dari route yang benar-benar terdaftar, menggunakan APP_URL lokal. Halaman detail yang memerlukan record diarahkan melalui daftar induk; tidak ada ID transaksi yang ditebak.

## 2. Komponen dan Entitas Terdampak

| Modul | Tambahan halaman | Artikel baru | Konteks |
|---|---:|---:|---|
| Perencanaan | 6 | 6 | Project, daftar event, proposal, daftar/detail frekuensi, approval |
| LPJ | 4 | 4 | Daftar event/frekuensi, pengisian dan approval |
| Cash In | 5 | 4 | Daftar, tambah, edit, detail dan transfer |
| Defisit | 5 | 4 | Daftar, tambah, edit, detail dan transfer |
| Honor | 13 | 13 | Event, pengajuan, dua approval, rekap, pembayaran, sumber dan kehadiran |
| Total tambahan | 33 | 31 | Pemetaan eksplisit menurut tugas |

- [WorkflowGuideRegistry](../../app/Services/Panduan/WorkflowGuideRegistry.php) menyimpan pemetaan class, judul, ringkasan, modul serta catatan peran.
- [PageGuideRegistry](../../app/Services/Panduan/PageGuideRegistry.php) menggabungkan cakupan pilot dan workflow; tidak memberikan izin akses record.
- [PanduanRegistry](../../app/Services/Panduan/PanduanRegistry.php) mempertahankan renderer/pencarian bersama; deskripsi kategori disesuaikan dengan cakupan baru.
- [PanduanSistem](../../app/Filament/Pages/Panduan/PanduanSistem.php) menambahkan label filter untuk role PENGURUS_YAYASAN yang sudah ada. Tidak ada role atau permission baru.
- Konten berada di [folder panduan pengguna](../panduan-pengguna/README.md); arsitektur dijelaskan pada [alur pusat panduan](../alur-phase/alur_pusat_panduan_sistem.md).

Tidak ada record transaksi, migration, query, kalkulasi, policy, endpoint cetak, schema form bisnis atau handler mutasi yang diubah. Header menerima satu action bantuan; aksi yang sudah ada dipertahankan. Saat membuat override baru, action bawaan parent tetap disertakan.

## 3. Kronologi dan Pemeriksaan

1. Membaca pemetaan pilot dan status working tree. Perubahan yang sudah ada dari pekerjaan lain dipertahankan.
2. Menginventarisasi header/record actions, form Cash In/Defisit, tahapan proposal/LPJ, sumber honor, sinkronisasi dan rekap pembayaran.
3. Menjalankan baseline sebelum perubahan aplikasi: 113 test / 887 assertion lulus. Percobaan awal beberapa path dengan mode paralel ditolak ParaTest, lalu dijalankan ulang tanpa mode paralel; kegagalan argumen tidak dihitung sebagai kelulusan.
4. Menulis 31 artikel operasional dan menambahkan pemetaan eksplisit 33 halaman. Tidak ada pemetaan berdasarkan tebakan nama route.
5. Memperluas pengujian registrasi action asli dan render modal untuk tiap artikel. Import fixture dan binding konteks render Livewire diperbaiki selama pengujian; test renderer tidak bergantung pada sisa konteks dari test lain.
6. Memverifikasi seluruh route baru dalam pemetaan dan menyusun indeks review. Detail yang memerlukan ID tetap dipilih melalui daftar induknya.
7. Menjalankan regresi terarah dan full suite. Hasil final dicatat pada bagian verifikasi setelah selesai.

Tidak ada audit activity log atau data pengguna nyata karena pekerjaan tidak menyelidiki mutasi transaksi. Test memakai SQLite in-memory dan fixture record yang tidak disimpan untuk memeriksa URL cetak.

## 4. Analisis dan Keputusan Implementasi

### Bantuan Menurut Tugas

Artikel daftar berfokus pada tab, pencarian dan cara memilih record; artikel detail berfokus pada pemeriksaan data, tahap berikutnya serta bukti. Artikel approval menjelaskan keputusan dan revisi; artikel pembayaran membedakan persetujuan, catatan pembayaran dan transfer bank yang sebenarnya.

Pada Cash In, sumber pengembalian mandiri, sisa pencairan belum diambil dan sisa LPJ dijelaskan terpisah. Pada Defisit, pengguna diminta memeriksa sumber reimburse/realisasi LPJ serta bukti talangan, tanpa membuat transaksi ganda. Pada Honor, sumber/kehadiran, pengajuan, approval, rekap dan Dibayarkan tidak disamakan.

Semua artikel memiliki Tujuan halaman, Yang perlu disiapkan, Langkah kerja, Hasil dan tahap berikutnya, Kendala umum, serta Filter dan dokumen. Nama tombol mengikuti kode yang diinventarisasi. Konteks status, akses dan kelengkapan tetap dinilai aplikasi; panduan tidak membuka izin atau menggantikan validasi.

### Peran dan Konteks

Peran untuk tiap topik ditentukan eksplisit. Catatan kerja menggunakan evaluasi `User::hasRole()` dari implementasi bersama, sehingga mendukung peran aktif, mode gabungan serta simulasi. Role yang dicantumkan merupakan sasaran pembelajaran, bukan matriks izin aktual halaman.

Role PENGURUS_YAYASAN hanya ditambahkan ke label filter panduan agar topik sumber honor yang relevan dapat dicari. Tidak ada perubahan pemeriksaan akses maupun matriks role aplikasi.

### Pemasangan dan Review

Setiap halaman mempunyai action Panduan halaman ini dengan topik yang dipetakan. Header yang sudah memiliki action tetap mempertahankan action tersebut. File dengan pekerjaan lain, khususnya TransferCashIn dan ViewTanggalFrekuensiPelaksanaanProject, hanya menerima penambahan action bantuan untuk commit ini.

Indeks review meliputi seluruh 39 halaman, termasuk enam halaman pilot. Halaman tambah/edit ditampilkan tersendiri agar pemasangannya dapat diperiksa walaupun memakai artikel yang sama. Halaman di luar pemetaan belum dinyatakan mempunyai panduan kontekstual.

## 5. Penelusuran Hulu ke Hilir

- **Hulu:** header halaman → ContextualHelpAction::forPage → pemetaan eksplisit → registry → artikel operasional.
- **Konteks:** role hanya memilih catatan kerja; membaca panduan tidak mengubah record, tab, pencarian atau filter bisnis.
- **Hilir bantuan:** modal dan Pusat Panduan memakai artikel/metadata yang sama. Tautan artikel terkait tetap melalui renderer bersama.
- **Dokumen Cash In:** Receipt mengarah ke ID Cash In; BKM ke ID Bukti Penerimaan. Kedua target dan tab baru diuji.
- **Dokumen Defisit:** Kwitansi mengarah ke ID Defisit; BKK ke ID Bukti Pengeluaran. Kedua target dan tab baru diuji.
- **LPJ/proposal:** panduan menjelaskan satu event atau frekuensi; tidak menambahkan ekspor, mengirim status atau meneruskan filter panduan sebagai filter dokumen.
- **Honor/API WS-2:** membaca modal tidak mengirim HTTP. Panduan menjelaskan bahwa job sinkronisasi header memiliki cakupan sendiri dan tidak otomatis mengikuti filter periode tabel; laporan sumber/kehadiran bukan bukti approval/pembayaran.
- **Rekap/pembayaran:** petunjuk tidak melakukan update nominal, merge rekap, sync, transfer bank atau perubahan massal. Handler dan kontrak keluaran tetap memakai implementasi semula.

Tidak ada CSS dokumen/PDF atau exporter yang berubah. Regresi dokumen, ACL dan alur bisnis tetap diperiksa melalui suite yang sudah ada; tidak diklaim ada format cetak baru.

## 6. Hasil Verifikasi

- **Baseline:** `php artisan test tests/Unit/Panduan tests/Feature/Panduan tests/Feature/Phases/Perencanaan tests/Feature/Phases/Pelaporan tests/Feature/Security/DefisitAccessControlTest.php tests/Unit/Budget/StandaloneDefisitAndCashInTest.php tests/Unit/Honor/ApprovalHonorKeuanganActionsComprehensiveTest.php tests/Feature/Tables/HonorReportTableActionsTest.php --compact` — **113 PASS, 887 assertion**. Log: `storage/framework/testing/panduan-perluasan-baseline.log`.
- **Regresi terarah:** `php artisan test --parallel --processes=4 --filter="Panduan|Phases.*Perencanaan|Phases.*Pelaporan|DefisitAccessControl|StandaloneDefisitAndCashIn|ApprovalHonorKeuanganActionsComprehensive|HonorReportTableActions" --compact` — **211 PASS, 2.259 assertion**. Log: `storage/framework/testing/panduan-perluasan-targeted.log`.
- **Pemeriksaan akhir target dokumen:** `php artisan test tests/Unit/Panduan/WorkflowGuideRegistryTest.php --filter="receipt" --compact` — **2 PASS, 12 assertion** setelah fixture dibatasi ke atribut fisik yang relevan.
- [WorkflowGuideRegistryTest](../../tests/Unit/Panduan/WorkflowGuideRegistryTest.php) menguji jumlah/pemetaan, konten, label role, action lama, satu bantuan per halaman, dokumen fisik serta URL cetak record dan voucher.
- [PanduanSistemTest](../../tests/Feature/Panduan/PanduanSistemTest.php) memount modal tiap artikel pada komponen bertabel aktif, memeriksa isi/peran, preservasi isian dan filter/record serta tidak adanya HTTP.
- Seluruh 33 route tambahan diperiksa dari keluaran `php artisan route:list --path=admin --json`.
- **Full suite:** `php artisan test --parallel --processes=4 --compact` — **1.964 PASS, 12.662 assertion, 0 failure/error**, 561,89 detik. Log: `storage/framework/testing/panduan-perluasan-full.log`.
- Pemeriksaan tautan lokal pada 41 dokumen dan `git diff --check`: lulus. Formatter dijalankan pada file registry/test panduan yang dimiliki pekerjaan ini; halaman dengan pekerjaan lain tidak diformat massal.

Atribut bukti fixture mengacu pada migration `2026_07_02_094348_add_transfer_and_grouping_to_cash_ins_table.php` dan `2026_08_20_000002_create_defisits_table.php`; tidak ada schema/kolom fiktif ditambahkan.

## 7. Batas Verifikasi dan Tindak Lanjut

Konten siap direview pengguna satu per satu. Pengujian modal memakai komponen penguji dengan tabel aktif, sedangkan registrasi action diperiksa pada class halaman asli; ini tidak menggantikan pemeriksaan browser terautentikasi dengan data nyata. Tidak dilakukan bypass autentikasi, pengiriman request WS-2, persetujuan atau perubahan transaksi untuk menguji bantuan.

Pemeriksaan visual manual tema terang/gelap, layar kecil, keyboard serta konteks modal di seluruh halaman belum selesai. Komponen panel bersama tidak diubah pada perluasan ini; keterbatasan browser yang dilaporkan pada pilot tetap berlaku. Masukan pengguna mengenai istilah, urutan kerja atau penekanan peran dapat diterapkan pada artikel terkait tanpa mengganti proses bisnis.
