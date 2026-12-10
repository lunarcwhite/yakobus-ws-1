# Investigasi: `Data too long for column 'aktual'` pada Output Kunci Frekuensi

## 1. Metadata Laporan

| Item | Keterangan |
|---|---|
| Tanggal audit | 2026-12-09 |
| Pemicu | Laporan error production saat menyimpan form Edit Output Kunci (relation manager fase Pelaksanaan) |
| Status temuan | Terverifikasi dan diperbaiki di kode; full suite 2417 tes lulus |
| Modul terdampak | Pelaksanaan Event → relasi Output Kunci (`output_kunci_frekuensi_kegiatans`) |
| Environment laporan | MySQL production, user `userId` 28, record `id` 338 |
| Waktu kejadian | 2026-12-03 14:38:32 |

---

## 2. Ringkasan Eksekutif

Error muncul karena kolom `aktual` di tabel `output_kunci_frekuensi_kegiatans` masih bertipe `VARCHAR(255)`,
sedangkan form menggunakan `Textarea` tanpa batas panjang. Pengguna mengetik narasi 424 karakter.
MySQL dalam mode strict menolak dan mengembalikan error `1406 Data too long`.

Tidak ada data yang tersimpan sebagian. MySQL membatalkan seluruh statement `UPDATE`, sehingga
`attachment` dan `aktual` pada record 338 tetap bernilai lama.

Kolom `target` pada tabel yang sama memiliki risiko identik (`VARCHAR(255)`, field `Textarea`).
Keduanya diperlebar menjadi `TEXT` melalui migration baru. Nilai yang tersimpan tidak diubah.

---

## 3. Identifikasi Entitas & Objek Audit

| Objek | Nilai |
|---|---|
| Tabel | `output_kunci_frekuensi_kegiatans` |
| Record | `id = 338` |
| Kolom bermasalah | `aktual` (VARCHAR 255), `target` (VARCHAR 255) |
| Form | `App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\RelationManagers\OutputKunciFrekuensiKegiatanRelationManager` method `form()` |
| Attachment ikut gagal | `output-kunci-attachments/01M8XDEDG7BR3X0QDZ720SPMRX.pdf` |
| Sumber sync redaksi | `kegiatan_output_kuncis.target`, `output_outcome.target` (keduanya VARCHAR 255) |

Panjang narasi yang dikirim: **424 karakter**. Batas kolom: **255**.

---

## 4. Kronologi & Forensik Log

1. 2026-12-03 14:38:32 — user 28 membuka EditAction pada record 338, mengisi `aktual` dengan narasi 424 karakter, dan mengunggah PDF.
2. Filament `EditAction` memanggil `Model::update()` (`vendor/filament/actions/src/EditAction.php:107`).
3. Eloquent menjalankan `UPDATE output_kunci_frekuensi_kegiatans SET attachment = ..., aktual = ..., updated_at = ...`.
4. MySQL menolak dengan `SQLSTATE 22001 / 1406`.
5. Transaksi statement gagal seluruhnya; tidak ada kolom yang berubah pada record 338.

Stacktrace production mengonfirmasi jalur `Livewire → RelationManager::callMountedAction → EditAction::process → Model::save`. Tidak ada jalur lain yang terlibat.

---

## 5. Analisis Akar Masalah (Root Cause Analysis)

### 5.1 Ketidaksesuaian tipe kolom dengan komponen form

`database/migrations/2026_06_22_143848_create_output_kunci_frekuensi_kegiatans_table.php:20`:

```php
$table->string('aktual')->nullable();   // VARCHAR(255)
```

`app/Filament/Resources/TanggalFrekuensiPelaksanaanProjects/RelationManagers/OutputKunciFrekuensiKegiatanRelationManager.php:60-62`:

```php
Textarea::make('aktual')
    ->rows(3)
    ->label('Aktual'),
```

`Textarea` menerima teks tanpa batas. Tidak ada `maxLength()` dan tidak ada validasi `max:255`.
Tidak ada migration lanjutan yang memperlebar `aktual`; migration `2026_09_02_150000` hanya menambah `id_output_outcome`.

### 5.2 MySQL strict mode mengubah pemotongan menjadi error

Dengan `STRICT_TRANS_TABLES` aktif, MySQL mengembalikan error alih-alih memotong diam-diam.
Jika strict mode dimatikan, perilaku akan lebih berbahaya: narasi terpotong 255 karakter tanpa peringatan
dan tetap tersimpan. Status `sql_mode` production perlu diperiksa terpisah.

### 5.3 Mengapa test tidak menangkap

Test berbasis SQLite in-memory tidak menegakkan panjang `VARCHAR`.
Schema fixture `$table->string('aktual')` tetap menerima 424 karakter dan lulus.
Karena itu tidak ada test lama yang gagal untuk skenario ini.

### 5.4 Risiko kembar yang belum gagal

- `target` pada tabel yang sama: `VARCHAR(255)` + `Textarea` tanpa batas.
- Sumber sync `kegiatan_output_kuncis.target` dan `output_outcome.target` juga `VARCHAR(255)`.
  Sync hanya menyalin nilai maksimal 255 karakter, jadi tidak menambah overflow, tetapi redaksi target
  dari hulu tetap tidak bisa melebihi 255 karakter.

---

## 6. Peta Navigasi Menu Sistem

Pelaksanaan → pilih event/frekuensi → tab **Output Kunci** → aksi baris **Edit** → field **Aktual**.

---

## 7. Solusi & Tindakan Perbaikan

### 7.1 Perubahan kode

Migration baru `database/migrations/2026_12_09_000000_change_target_and_aktual_to_text_in_output_kunci_frekuensi_kegiatans_table.php`
mengubah `target` dan `aktual` menjadi `TEXT` (nullable) pada tabel `output_kunci_frekuensi_kegiatans`.
Pola sama sudah dipakai untuk `tujuan_event_frekuensis` pada `2026_10_05_150000`.

Form tidak ditambahkan `maxLength` karena narasi panjang adalah kebutuhan sah untuk field ini.

### 7.2 Langkah deployment

1. Jalankan `php artisan migrate` pada environment tujuan. Migration bersifat non-destruktif: hanya `change()` tipe kolom, tidak ada data yang dihapus.
2. Periksa `sql_mode` production (`SELECT @@sql_mode`) untuk memastikan `STRICT_TRANS_TABLES` tetap aktif.
3. Setelah deploy, user perlu mengulang unggahan PDF dan mengisi `aktual` pada record 338, karena keduanya belum tersimpan.

`down()` mengembalikan kolom ke `VARCHAR(255)`. Rollback akan gagal atau memotong data jika sudah ada narasi lebih dari 255 karakter, sehingga rollback tidak dianjurkan setelah data panjang masuk.

---

## 8. Hasil Verifikasi & Bukti Pengujian

| Tahap | Perintah | Hasil |
|---|---|---|
| Baseline | `php artisan test tests/Unit/Event/CustomKegiatanOutputKunciTest.php tests/Unit/Event/OutputKunciMatchingTest.php` | 12 lulus, 26 assertions |
| Test baru | `php artisan test tests/Unit/Event/OutputKunciTextColumnsTest.php` | 2 lulus, 9 assertions |
| Targeted | `php artisan test tests/Unit/Event tests/Feature/Tables/PicTableReadabilityTest.php` | 509 lulus, 2924 assertions |
| Full suite | `php artisan test` | 2417 lulus, 16028 assertions |

Test baru memuat skenario production: menyimpan lalu meng-update narasi 424 karakter ke kolom `aktual`.

### Batas verifikasi

- Migration hanya diuji pada SQLite in-memory. Perilaku `ALTER TABLE ... MODIFY` pada MySQL production belum dieksekusi dari sesi ini.
- Data historis record 338 tidak diperiksa langsung; berdasarkan sifat atomik statement, tidak ada nilai yang berubah.
- Tidak ada verifikasi browser terautentikasi.

---

## 9. Keputusan Pengumuman "Apa yang Baru"

Tidak diperlukan. Perbaikan mengembalikan perilaku yang sudah dirancang oleh form (input narasi panjang),
tanpa menu, alur, atau hak akses baru. Tidak ada perubahan yang perlu dipelajari pengguna.