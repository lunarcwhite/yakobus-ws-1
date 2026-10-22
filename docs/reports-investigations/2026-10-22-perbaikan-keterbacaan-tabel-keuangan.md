# Keterbacaan tabel menu KEUANGAN — tahap pertama

- Tanggal: 22 Oktober 2026 (Asia/Jakarta).
- Pemicu: keluhan pengguna mengenai tabel terlalu lebar; pengguna menetapkan cakupan akhir seluruh repositori dan tahap awal menu role KEUANGAN.
- Status: tahap awal implementasi teruji; 1.220 test dan 6.750 assertion lulus; fixture matriks dan tabel Filament diverifikasi di browser.
- Modul: RKT, perencanaan, approval proposal/LPJ, pencairan, transfer, Cash In/Defisit, honor, master data dan Evaluasi Kuartal.

## Ringkasan eksekutif

Kebutuhan scroll horizontal bukan disebabkan jumlah baris saja. Banyak kolom, judul panjang, teks yang dipaksa satu baris, dan metadata audit yang selalu tampil membuat tabel lebar. Perbaikan tahap ini memakai pembungkusan teks lengkap, pilihan kolom pendukung, dan pilihan kelompok indikator untuk matriks evaluasi. Nominal, status, kontrol input, filter, perhitungan dan handler transaksi dipertahankan.

Pola berlaku melalui konfigurasi eksplisit per tabel, bukan klasifikasi otomatis berdasarkan nama kolom. Tiga puluh tabel Filament memakai komponen bersama, empat laporan honor mendapat pembungkusan nama, header modal rincian anggaran dapat membungkus, dan matriks Evaluasi Kuartal memiliki pilihan lima kelompok indikator serta Semua indikator. Ini merupakan penerapan awal untuk KEUANGAN, bukan pernyataan bahwa seluruh tabel/nested relation manager di repositori telah selesai ditata ulang.

## Identifikasi entitas dan cakupan

Daftar izin role KEUANGAN dibaca secara read-only dari database melalui `Role::findByName('KEUANGAN')->permissions`. Terdapat 167 izin operasi; izin tersebut bukan 167 menu. Menu juga dipengaruhi `shouldRegisterNavigation`, `canAccess`, role aktif dan izin Shield. Tidak ada akun, izin, role, transaksi, atau data produksi yang diubah oleh pekerjaan ini. Tidak ada record transaksi tertentu yang menjadi objek investigasi.

Tabel yang menggunakan [TableReadability](../../app/Filament/Tables/TableReadability.php):

| Kelompok | Tabel |
|---|---|
| Dashboard Finance | FinanceBudgetedEventsWidget, FinanceLpjApprovalWidget |
| Approval/proses | ApprovalEvent, ApprovalLpj, PengajuanPencairanAnggaransTable, PengambilanDana, TransferPengajuan |
| Kas dan bukti | CashInsTable, DefisitsTable, TransferCashIn, TransferDefisit, GroupCeksTable, BuktiPenerimaansTable, BuktiPengeluaransTable |
| Honor | ApprovalHonorKeuangan, RekapHonorPerUnit, RekapHonorPerOrangsTable, HonorEkskursTable, HonorNonEkskursTable |
| RKT/perencanaan | ProgramKerjasTable, AnggaranProgramKerjasTable, ProgramKerjaInvestasiResource, TanggalPelaksanaanKegiatansTable, TanggalFrekuensiPelaksanaanProjectsTable |
| Referensi | EkstrakurikulersTable, FeeTransportResource, MasterFeeBinaPrestasiAkademikResource, MasterFeeBinaPrestasiNonAkademikResource, MasterFeePendalamanMateriResource, MessageTemplatesTable |

Resource PengajuanAnggaranDiambil dan RealisasiAnggaran merupakan placeholder tanpa halaman dan menonaktifkan navigasi; tidak dihitung sebagai tabel aktif tambahan. Tabel yang dipakai bersama role lain menerima presentasi yang sama. Perubahan bukan pembatasan akses berdasarkan role; khusus pilihan awal matriks memakai role aktif KEUANGAN.

## Kronologi dan audit trail

1. Baseline tabel/Dashboard Finance: 31 test, 243 assertion lulus.
2. Baseline alur pencairan, honor, cetak honor dan nomor rekening: 27 test, 138 assertion lulus.
3. Baseline evaluasi dan ekspornya: 16 test, 149 assertion lulus.
4. Inventaris izin dilakukan secara read-only. Percobaan Tinker pertama terhalang penulisan riwayat PsySH di luar workspace; pembacaan berhasil setelah eskalasi.
5. Uji baru menjalankan constructor/configure 30 tabel asli, pilihan kolom melalui Livewire, handler asli dan anotasi seluruh kelompok matriks.
6. Panel lokal `/admin` mengarah ke login. Alamat 127.0.0.1 untuk preview timeout; preview berhasil melalui `http://localhost:8013/readability-preview.html`. Tidak ada autentikasi yang dilewati.

Tidak ada investigasi mutasi transaksi sehingga audit log aktivitas/causer transaksi tidak relevan untuk perubahan presentasi ini.

## Akar masalah

- Transfer Pengajuan mendefinisikan 11 kolom data; Project dan rincian kebutuhan ditampilkan bersamaan dengan informasi pembayaran.
- Approval Honor menampilkan tiga tanggal audit yang menduplikasi konteks status dan memperlebar tabel sehari-hari.
- Laporan Bina Prestasi dan Ekskur menerapkan `white-space: nowrap` pada kegiatan, kelas dan pengajar.
- Matriks Evaluasi Kuartal memiliki 18 kolom: tiga identitas dan lima kelompok dengan masing-masing tiga indikator.
- Header rincian anggaran memaksa judul panjang berada pada satu baris.

## Solusi dan keputusan presentasi

Komponen bersama hanya diaktifkan pada tabel yang diinventarisasi. Ia membungkus header, membungkus kolom teks yang dipilih, dan mendaftarkan kolom pendukung pada pemilih kolom bawaan Filament. Nama profil salah ditolak dengan exception eksplisit. Ia tidak menjalankan query dan tidak mengganti format, relasi, URL, handler atau ketentuan hidden/visible.

| Tabel | Kolom pilihan yang semula selalu tampil |
|---|---|
| Transfer Pengajuan | Project, Budget item, Keterangan kebutuhan budget |
| Pengambilan Dana | Rincian item pencairan |
| Approval Honor Keuangan | Disubmit, Diapprove KU, Diapprove Finance |
| Approval Proposal | Project |
| Approval LPJ | Project, PIC |
| Dua widget Finance | Project |
| Pengajuan Anggaran Unit/Divisi | Budget item |

Informasi tersebut tetap tersedia melalui pemilih kolom; kolom yang disembunyikan oleh otorisasi tetap tidak dapat ditampilkan. Preferensi kolom Filament yang sudah tersimpan tetap dihormati; pengguna lama dapat memakai pengaturan kolom untuk menyesuaikan atau mereset tampilannya. Tidak ada reset filter atau sesi sepihak.

Matriks evaluasi tetap menyediakan seluruh indikator. KEUANGAN mulai dari LPJ (enam kolom yang tampak), role lainnya mulai dari Semua indikator. Pilihan kolom ini tidak memfilter record dan tidak menjadi parameter ekspor. Excel tetap memuat seluruh indikator sesuai filter unit, tahun dan kuartal. Colspan tampilan kosong dikoreksi dari 17 menjadi 18, atau enam ketika satu kelompok dipilih.

[CSS bersama](../../resources/views/filament/components/table-readability-theme.blade.php) membatasi lebar teks panjang tanpa elipsis dan tanpa mengecilkan font. Aturan bersama dibatasi `@media screen`. Selector matriks memakai CSS variables dan tema gelap; cetak browser menampilkan seluruh kelompok. Posisi/menu aksi tetap memakai implementasi terpusat yang sudah ada.

## Hulu ke hilir

- Pemilih kolom Filament hanya mengatur presentasi; pengujian monitoring memunculkan kembali kolom Project lalu memeriksa event berbudget dan pengecualian event tanpa budget tetap sama.
- Filter/request/query/helper bisnis tidak dimodifikasi.
- Form fee/transport/pembayaran, status approval, grouping, pagination, pencarian, record URL, header dan bulk action tetap memakai implementasi asli.
- PDF/Excel memakai controller/template/exporter yang sama. Pengujian cetak terkait memeriksa output PDF fisik dan konsistensi filter dengan Excel; pengujian evaluasi membaca isi workbook.
- Pilihan indikator evaluasi sengaja tidak dikirim sebagai filter data ke ekspor: pengguna diberi keterangan eksplisit di dekat pemilih.

## Hasil verifikasi dan keterbatasan

- Targeted tampilan/Dashboard Finance/evaluasi: **72 test, 369 assertion lulus**.
- Targeted transaksi dan hilir PDF/Excel: **41 test, 295 assertion lulus**.
- Full suite `php artisan test --compact`: **1.220 test, 6.750 assertion lulus; 0 failure, 0 error** (1.037,17 detik). Log: `storage/framework/testing/table-readability-full.log`.
- [Test presentasi baru](../../tests/Feature/Tables/TableReadabilityTest.php) menguji pemilihan kolom melalui API column manager Filament yang terpasang, preservation handler/header/URL/format/otorisasi, penolakan profil tidak valid, dan 30 konfigurasi tabel asli. Schema referensi test berasal dari migration asli, tanpa kolom fiktif.
- Browser fixture matriks asli: perpindahan LPJ/Anggaran/Semua indikator bekerja. Sel data terlihat berjumlah enam untuk satu kelompok dan 18 untuk Semua indikator. Tema terang/gelap diperiksa. Pada viewport 1280 dan 768 piksel, satu kelompok tidak memerlukan scroll tabel. Pada viewport 390 piksel, scroll tetap terbatas dalam kontainer tabel dan halaman tidak melebar. Pada 768 piksel, Semua indikator memiliki scrollWidth 1068 terhadap clientWidth 718, sesuai kebutuhan tampilan lengkap.
- Browser fixture Filament asli dengan dua nama panjang: teks terbungkus lengkap (computed white-space normal; max-width 352 px), pemilih kolom menampilkan Status sebagai pilihan yang tidak dicentang, header aksi tetap tersedia, dan menu Aksi baris terakhir dapat dibuka. Tema terang/gelap dan lebar 768 piksel diperiksa tanpa pelebaran halaman. Pemilihan kolom sampai render ulang server dibuktikan oleh Livewire test; preview statis tidak menjalankan mutasi server.
- Bukti screenshot lokal: `storage/framework/testing/table-readability-matrix.png` (artefak pengujian, tidak di-commit).
- Verifikasi visual langsung terhadap seluruh menu, tabel Filament dengan data produksi, dan modal **belum terverifikasi** karena panel meminta login. Fixture matriks bukan bukti bahwa seluruh tabel bebas overflow pada ukuran layar tertentu.
- Tidak ada klaim bahwa seluruh scroll horizontal hilang. Laporan matriks kehadiran yang harus membandingkan banyak sesi tetap dapat memerlukan scroll; penataan rincian sesi memerlukan tahap tersendiri.
- Penerapan berikutnya: audit nested relation manager/detail pada menu KEUANGAN serta tabel role lain menggunakan pola eksplisit yang sama, disertai uji browser pada viewport pengguna.
