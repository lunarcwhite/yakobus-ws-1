# Investigasi label NULL pada dropdown Filament

- **Tanggal** 18 November 2026
- **Pemicu** Laporan error production saat merender komponen Select
- **Cakupan** Form, modal, dan filter yang menggunakan factory Select Filament
- **Status** Mekanisme error terverifikasi lokal. Field dan record pemicu di production belum diketahui.

## Ringkasan

Filament dapat menerima daftar opsi dengan ID yang valid dan label `NULL`. Saat merender dropdown, Filament meneruskan label itu ke `isOptionDisabled()`, yang membutuhkan label bertipe `string` atau `Htmlable`. Pengguna meminta teks pengganti. Implementasi menampilkan **Nama belum diisi** untuk label `NULL` pada opsi yang tersedia.

## Entitas dan kronologi

Log production menyebut `userId: 99` dan kegagalan di `Select.php:140`. Potongan log yang tersedia tidak memuat waktu, route, action, ataupun ID opsi yang memicu error. Mutasi data dan jejak aktivitas pengguna belum dapat dihubungkan dengan kejadian tersebut.

Dropdown Project adalah salah satu kandidat. Migration mendefinisikan `program_kerja.nama_program_kerja` sebagai kolom nullable dan form Anggaran Program Kerja memakainya sebagai nilai dari `pluck('nama_program_kerja', 'id')`. [Migration](../../database/migrations/2025_11_07_075524_create_program_kerjas_table.php) · [Form Anggaran Program Kerja](../../app/Filament/Resources/AnggaranProgramKerjas/Schemas/AnggaranProgramKerjaForm.php)

## Penyebab dan perbaikan

Dengan opsi `[123 => null]`, pemanggilan `getOptionsForJs()` mereproduksi `TypeError` yang sama secara lokal. ID yang sama dengan label string berhasil diserialisasi.

Aplikasi mendaftarkan implementasi Select sendiri melalui container Laravel. Komponen mengisi label `NULL` pada opsi biasa, grup, hasil pencarian, dan pilihan relasi yang ditemukan. ID opsi tetap menjadi nilai yang dikirim dan digunakan filter, tindakan, dan ekspor. Pilihan yang merujuk pada record relasi yang hilang tetap gagal validasi. Perbaikan tidak memerlukan perubahan skema atau pengisian ulang data production. [Komponen Select](../../app/Filament/Forms/Components/Select.php)

## Verifikasi

Baseline filter dan header tabel lulus dengan 20 tes dan 127 assertion. Tes regresi Select lulus dengan 2 tes dan 8 assertion. Tes mengeksekusi callback opsi dan pencarian, serialisasi Filament, aturan disabled, serta pilihan satu atau banyak record. [Tes regresi](../../tests/Feature/Forms/SelectMissingLabelTest.php)

Pengumuman **Apa yang Baru** tidak diperlukan karena perbaikan memulihkan dropdown yang gagal dirender dan tidak memperkenalkan alur penggunaan baru.

Full suite `php artisan test` lulus dengan 2.158 tes dan 13.838 assertion, termasuk ekspor PDF, Excel dan CSV serta konsistensi filter Program Kerja antara web, PDF dan Excel.
