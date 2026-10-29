# Pengisian status warna event melalui Excel

## Konteks dan prinsip bisnis

API kalender terautentikasi hanya memublikasikan event merah dan biru. Event kuning, abu-abu, serta status warna kosong tetap disimpan untuk pengelolaan internal. Pengisian status yang masih kosong dilakukan oleh Super Admin melalui halaman **Penjadwalan → Monitoring Event**.

Tombol **Export Status Warna** mengikuti pencarian dan seluruh filter tabel, ACL, serta tahun pelajaran aktif. Opsi **Hanya event dengan status warna kosong** aktif secara default; nonaktifkan untuk menyertakan event yang sudah memiliki warna. Export Jadwal Pelaksanaan tetap merupakan tombol terpisah.

## Diagram alur

```mermaid
flowchart TD
    A[Super Admin membuka Monitoring Event] --> B[Atur pencarian dan filter tabel]
    B --> C[Export Status Warna]
    C --> D[Pilih hanya warna kosong atau seluruh hasil filter]
    D --> E[Unduh XLSX dengan event, warna, dan id_event]
    E --> F[Isi kolom warna menggunakan dropdown]
    F --> G[Import Status Warna]
    G --> H{File memiliki kolom id_event?}
    H -->|Ya| I[Validasi ID dan cocokkan tepat satu record]
    H -->|Tidak: format lama| J[Pencocokan nama sesuai import lama]
    I --> K[Perbarui status warna]
    J --> K
    K --> L[Naikkan versi cache project]
    L --> M[API kalender mengambil event merah dan biru]
```

## Format dan penggunaan file

| Kolom | Isi / perlakuan |
|---|---|
| `event` | Nama kegiatan sebagai referensi |
| `warna` | Kolom yang diisi pengguna; dropdown merah, biru, kuning, abu-abu dengan label resmi |
| `id_event` | ID `TanggalPelaksanaanKegiatan`; jangan diubah atau dihapus |
| `unit`, `program_kerja`, `sub_event` | Konteks untuk membedakan kegiatan bernama sama |
| `tanggal_mulai`, `tanggal_selesai` | Tanggal bertipe Excel; kosong jika belum tersedia |
| `pic` | Nama penanggung jawab jika sudah tersedia |

Satu baris mewakili satu kegiatan induk, bukan satu sesi frekuensi. Baris dengan warna kosong tidak diperbarui. Jika kolom `id_event` ada tetapi ID kosong/tidak valid/tidak ditemukan, atau warna tidak dikenali, import dihentikan dengan pesan validasi sebelum pembaruan database dilakukan. Import tidak beralih ke pencocokan nama ketika ID tersedia tetapi tidak valid. Format lama tanpa kolom `id_event` tetap menggunakan perilaku import sebelumnya.

Jangan menghapus kolom `id_event` dari file hasil ekspor. Format lama mencocokkan nama dan dapat memperbarui beberapa kegiatan bernama sama.

## Model, query, dan UI

- `MonitoringEvent::getHeaderActions()` menyediakan aksi `export_status_warna_kegiatan`, dengan pembatasan peran aktif `SUPER_ADMIN` pada visibilitas dan eksekusi.
- Query berasal dari `getFilteredTableQuery()`, kemudian ditambah `whereNull('id_status_warna_kegiatan')` jika opsi hanya kosong aktif. Export menggunakan query chunking Maatwebsite Excel.
- `StatusWarnaKegiatanExport` memetakan relasi `statusWarnaKegiatan`, `programKerja.organization`, dan `employee`. String ditulis sebagai teks eksplisit agar nama kegiatan menyerupai formula tidak dieksekusi Excel. File dilengkapi header, autofilter, freeze pane, format tanggal, dan dropdown warna.
- `StatusWarnaKegiatanImport` memakai `id_event` untuk file hasil ekspor; pembaruan tetap dikelompokkan dan dijalankan di dalam transaksi. Setelah selesai, `CacheStd::incrementProjectsCacheVersion()` memperbarui cache yang digunakan API kalender.
- Tidak ada endpoint unduhan baru, perubahan PDF, atau perubahan data produksi. Filter API merah/biru tidak dipakai pada query ekspor ini agar event dengan warna kosong tetap bisa diperbaiki.

## Pengujian

Test mengeksekusi aksi Livewire, memeriksa filter/pencarian dan pilihan kosong/semua, memverifikasi akses peran, serta membuat XLSX nyata yang diisi lalu diimport kembali untuk dua kegiatan bernama sama. Test tambahan memeriksa penolakan ID kosong/tidak valid tanpa pembaruan sebagian, relasi null, tipe teks, tanggal, dan dropdown.
