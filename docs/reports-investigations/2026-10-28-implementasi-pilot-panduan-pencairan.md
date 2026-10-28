# Implementasi Pilot Panduan Kontekstual Pencairan

- Tanggal: 28 Oktober 2026.
- Pemicu: persetujuan pengguna atas [kajian panduan per halaman](2026-10-28-laporan-audit-panduan-kontekstual.md).
- Status: pilot selesai; verifikasi otomatis lulus; pemeriksaan visual browser dibatasi alat.
- Cakupan: enam halaman pencairan, pusat panduan, registry, komponen panel bantuan, petunjuk operasional dan test terkait.

## 1. Ringkasan Eksekutif

Enam halaman pilot memiliki tombol **Panduan halaman ini** yang membuka petunjuk kerja lengkap di panel samping. Konten disusun menurut tugas, meliputi tujuan, persiapan, langkah, hasil, kendala serta cakupan filter/dokumen. Catatan peran mengikuti konteks role switcher, termasuk mode gabungan dan simulasi Super Admin.

Pusat panduan mempertahankan referensi alur yang lama dan menambahkan kategori petunjuk operasional. Pencarian menjangkau isi artikel dan catatan kerja. URL menyimpan pilihan topik/filter; TOC menggunakan heading hasil render yang sama dengan ID tujuannya. Pilot ini belum mencakup seluruh halaman aplikasi.

## 2. Entitas dan Komponen Terdampak

Tidak ada mutasi record, migration, query transaksi, kalkulasi nominal, endpoint keuangan atau state machine yang ditambahkan. Komponen utama:

- [PageGuideRegistry](../../app/Services/Panduan/PageGuideRegistry.php): pemetaan enam class halaman ke topik, metadata peninjauan dan catatan peran.
- [PanduanRegistry](../../app/Services/Panduan/PanduanRegistry.php): katalog gabungan, pemuatan konten, pencarian, HTML, daftar isi dan tautan topik.
- [PanduanSistem](../../app/Filament/Pages/Panduan/PanduanSistem.php): state URL dan validasi pilihan.
- [ContextualHelpAction](../../app/Utils/Help/ContextualHelpAction.php): factory `forPage()` dan konten modal yang dievaluasi saat dirender.
- [Panel bantuan](../../resources/views/filament/components/panduan/contextual-modal.blade.php) dan [catatan peran](../../resources/views/filament/components/panduan/role-guidance.blade.php).
- [Petunjuk operasional](../panduan-pengguna/README.md) dan [dokumentasi arsitektur](../alur-phase/alur_pusat_panduan_sistem.md).

| Halaman | Tugas yang dijelaskan |
|---|---|
| PengajuanAnggaran | Memilih event dan membaca sisa budget sebelum Buat Pengajuan |
| ViewPencairan | Membuat draft, melengkapi rincian dan Submit/revisi |
| ListPengajuanPencairanAnggarans | Memilih antrean Transfer, Cash, Anggaran Tambahan dan Approved |
| ViewPengajuanPencairanAnggaran | Memeriksa detail, Approve/Reject dan tindak lanjut sesuai jenis |
| TransferPengajuan | Invoice, rekening, Update bank sumber dan cetakan per pengajuan |
| PengambilanDana | Pengambilan bertahap, pengembalian pencairan dan kwitansi per transaksi |

## 3. Kronologi dan Jejak Pemeriksaan

1. Membaca kode halaman, actions, form pengajuan, pengambilan tunai, registry dan test yang relevan sebelum perubahan.
2. Menjalankan baseline: 28 test / 242 assertion lulus.
3. Menambahkan sumber petunjuk operasional dan pemetaan eksplisit, lalu memasang bantuan di enam header halaman. Pekerjaan pengguna lain yang sudah ada di working tree dipertahankan.
4. Memperluas test ke peran aktif/gabungan/simulasi, URL, state tidak sah, dokumen hilang, sanitasi, TOC, tautan dan modal Filament dengan tabel aktif.
5. Mengoreksi validasi pada render: ValidationException dari getter Blade dapat menghasilkan nilai null dalam pipeline render Livewire. State URL/properti invalid sekarang ditolak HTTP 422 sebelum dianggap sebagai pilihan sah. Method pemilihan mempertahankan pilihan sebelumnya ketika validasi gagal.
6. Menguji modal melalui lifecycle mounting dan renderer modal Filament. Konten modal adalah partial Livewire; pemeriksaannya memakai `toModalHtmlable()` pada action yang benar-benar dimount, bukan menganggap modal menjadi bagian HTML tabel utama.
7. Percobaan computer-use berhenti karena alat tidak dapat memastikan URL browser Windows untuk pemeriksaan izinnya. Tidak dilakukan bypass autentikasi maupun percobaan ulang melalui jalur lain.
8. Full suite serial dihentikan untuk beralih ke empat proses pengujian terisolasi; run serial tidak dipakai sebagai bukti kelulusan.

Tidak ada kebutuhan pemeriksaan activity log transaksi karena perubahan hanya pada bantuan. Test memakai SQLite in-memory; query fixture tabel `users.name` diverifikasi terhadap migration `0001_01_01_000000_create_users_table.php`.

## 4. Analisis dan Keputusan Implementasi

### Konten dan cakupan

Dokumen teknis tidak cukup untuk memandu urutan pekerjaan pengguna. File baru berada di `docs/panduan-pengguna/`, sedangkan `docs/alur-phase/` tetap menjadi referensi aturan bisnis. Metadata/ringkasan/catatan peran berada di registry. Pemeliharaan harus meninjau keduanya ketika proses berubah; tidak ada janji sinkronisasi otomatis dua narasi.

Pemetaan halaman tidak ditebak dari nama class atau route. Factory menolak halaman/topik yang belum terdaftar; dokumen fisik hilang memicu error eksplisit. Di luar pilot, pusat panduan tetap tersedia, tetapi tidak dinyatakan sudah memiliki bantuan khusus halaman.

Petunjuk singkat di form yang sudah ada, termasuk helper Tanggal Dibutuhkan untuk SLA Cash/transfer, dipertahankan. Panel baru melengkapi petunjuk tersebut. Tidak ada tour otomatis, chatbot, CMS atau migrasi konten database pada tahap ini.

### Peran dan keamanan

`User::hasRole()` menjadi sumber relevansi catatan kerja; evaluasi dilakukan saat panel dirender agar perubahan peran tidak memakai hasil yang disimpan saat action dibuat. Mode gabungan memuat semua catatan peran terkait yang benar-benar dimiliki. Tidak ada query manual ke tabel pivot role.

Catatan/filter peran adalah bantuan pembelajaran. Seluruh artikel tetap mengikuti kontrak akses panduan bagi pengguna terautentikasi; tidak ada perubahan ACL record. Tidak ada handler mutasi bisnis baru. HTML Markdown mentah dihapus dan unsafe URL ditolak; Mermaid menggunakan security level strict.

### Navigasi dan tampilan

Topik dan filter katalog disimpan pada URL melalui atribut Livewire Url. History perpindahan topik menggunakan push. Pusat panduan dimulai dari langkah memilih event pencairan. Parameter di luar domain dan pencarian non-string/lebih dari 250 karakter ditolak secara eksplisit.

TOC dan anchor dibuat dalam satu pipeline berdasarkan heading HTML. Judul dalam kurung/format inline tetap cocok, heading berulang mendapat ID unik dan heading dalam code fence tidak masuk TOC. Tautan relatif antarfile terdaftar menjadi URL Page Filament; link eksternal tidak diganti karena kebetulan memiliki basename yang sama.

Panel menggunakan Vanilla CSS ter-scope dan variabel warna untuk tema terang/gelap. Pemilih topik memakai tombol keyboard dengan aria-pressed. Ringkasan topik tidak dipotong menjadi dua baris. Isian belum tersimpan dan filter tabel tidak direset saat bantuan dibuka/ditutup.

## 5. Penelusuran Hulu ke Hilir

- **Hulu bantuan:** header halaman → `forPage()` → pemetaan eksplisit → registry → file operasional.
- **Konteks:** akun/peran aktif hanya memilih catatan kerja; tidak memilih unit, record atau nilai transaksi.
- **Hilir bantuan:** artikel yang sama ditampilkan pada panel dan Pusat Panduan; tautan pusat menggunakan URL Filament untuk panel admin.
- **Hilir keuangan:** route `cetak.transfer-pengajuan` tetap menerima ID pengajuan; route `cetak.pengambilan-dana` menerima ID transaksi pengambilan. Controller dan Blade PDF tidak diubah. Petunjuk menyatakan cakupan satu record, bukan seluruh hasil filter.
- **Excel/API/dashboard:** tidak ada jalur bantuan yang meneruskan topic/category/role/search sebagai filter transaksi atau ekspor. Kedua halaman pembayaran pilot tidak memiliki ekspor Excel. Kalkulasi dashboard dan API tetap mengikuti implementasi yang ada.

Rujukan regresi hilir yang sudah ada: `CetakProgramKerjaTest` merender PDF transfer fisik, `PicEventTableReadabilityTest` memeriksa URL cetak sesuai transaksi pengambilan, dan `UrlAntiIdorAccessTest` memeriksa endpoint dokumen/akses. Kajian route dan controller memastikan petunjuk tidak menjanjikan ekspor massal atau pelaksanaan transfer bank.

## 6. Hasil Verifikasi

- Baseline: `php artisan test tests/Unit/Panduan tests/Feature/Panduan tests/Feature/Phases/Persiapan tests/Feature/Tables/TransferPengajuanColumnsTest.php --compact` — **28 PASS, 242 assertion**.
- Targeted setelah penambahan test: perintah yang sama — **39 PASS, 409 assertion**. Log: `storage/framework/testing/panduan-targeted.log`.
- Test baru [PageGuideRegistryTest](../../tests/Unit/Panduan/PageGuideRegistryTest.php) menguji pemetaan/action asli dan isi artikel enam halaman, dokumen hilang, sanitasi, tautan, pencarian serta konsistensi TOC.
- [PanduanSistemTest](../../tests/Feature/Panduan/PanduanSistemTest.php) menguji URL/history, input tidak sah, konteks peran dan isian/filter/record yang bertahan pada tabel aktif setelah modal dibuka/ditutup.
- Full suite: `php artisan test --parallel --processes=4 --compact` — **1.897 PASS, 11.447 assertion, 0 failure/error**, 580,14 detik. Log: `storage/framework/testing/panduan-full-suite-parallel.log`. Run ini mencakup kode/test final setelah formatting.
- Pemeriksaan tautan lokal pada sembilan dokumen yang ditambah/diubah dan `git diff --check`: lulus. Formatter Pint dijalankan pada enam file PHP panduan/test yang dimiliki pekerjaan ini; file dengan perubahan sebelumnya tidak diformat massal.

Pemeriksaan visual browser terautentikasi, light/dark, layar kecil dan fokus keyboard belum terverifikasi manual karena pembatasan alat computer-use. Diagram referensi masih membutuhkan CDN Mermaid; pemindahan aset lokal belum termasuk pilot. Modal/Relation Manager lain dan halaman di luar enam pemetaan belum memiliki petunjuk tersendiri.
