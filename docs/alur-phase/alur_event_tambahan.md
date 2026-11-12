# Alur Event Tambahan

Event Tambahan adalah asal event permanen, bukan status proposal. Pengaju adalah PIC Project atau Unit pada project `DIAPPROVE_PLH`. Kepala Unit memeriksa unitnya dan ED memakai peran `PLH`. Peran aktif/simulasi tetap berlaku.

```mermaid
flowchart TD
    A[Draf terpisah] --> B[Menunggu Kepala Unit]
    B --> C[Menunggu ED]
    B --> D[Ditolak dengan catatan]
    C --> D
    D --> A
    C --> E[Disetujui ED]
    E --> F[Event operasional dan anggaran Planning]
    F --> G[Perencanaan dan proposal biasa]
    A --> H[Pembatalan atau arsip Super Admin]
    B --> H
    C --> H
    E --> I[Nonaktif event atau penghapusan aman Super Admin]
```

## Penyimpanan dan lifecycle

`pengajuan_event_tambahan` menyimpan project, pengaju, status, versi, JSON event, pilihan tanpa anggaran, soft delete dan FK unik event hasil. Rincian berada pada `pengajuan_event_tambahan_anggaran`. `pengajuan_event_tambahan_riwayat` bersifat append-only melalui model, menyimpan snapshot dan keputusan setiap aksi. Tidak ada operasi pengajuan sementara yang menulis tabel anggaran/event operasional.

`PengajuanEventTambahanService` mengotorisasi ulang setiap mutasi. Project dan pengajuan dibaca dari server dengan lock transaksi; revisi memakai versi optimistis. Pengajuan terkunci ketika menunggu pemeriksaan. Penolakan ED atau Kepala Unit selalu kembali ke Kepala Unit setelah revisi. Persetujuan ED berulang pada pengajuan yang sudah disetujui tidak membuat event kedua.

Validasi mencakup referensi fisik master, jadwal, dua hari BiWeekly berbeda, PIC, lokasi, pilihan anggaran serta kelengkapan rincian. Total baris dihitung desimal dengan Brick Math: kuantitas × frekuensi × volume × harga. Nilai total dari klien diabaikan; kapasitas `decimal(18,5)` diperiksa. Sumber dana dan ketiga satuan wajib tersedia jika ada anggaran.

## Pembentukan operasional

Dalam transaksi persetujuan ED, sistem membuat `tanggal_pelaksanaan_kegiatan` dengan `is_event_tambahan = true`, PIC, klasifikasi kalender, tanggal/jam/frekuensi/lokasi; target peserta serta konfigurasi BiWeekly disalin. Baris `anggaran_program_kerja` dibuat dengan `input_phase = Planning`. Snapshot desain project lama dan baseline organisasi tidak ditulis.

`GenerateOccuranceDatesProject` dipanggil sinkron dalam transaksi, tanpa job terpisah. Kegagalan me-rollback seluruh pembuatan. Rentang yang tidak menghasilkan occurrence ditolak. Sekali kontinu mempertahankan tanggal akhir pada occurrence tunggal. Cache kalender/budget diinvalisasi kembali setelah commit. Tidak ada `approval_proposal` otomatis: submit gate dan approval proposal yang ada tetap wajib, termasuk batas 105%/eskalasi pada tahap proposal.

## Riwayat, pembatalan dan penghapusan

Penanda tersimpan pada event sehingga tidak hilang ketika pengajuan diarsipkan. Relasi pengajuan pada event memasukkan arsip. Pembatalan/arsip oleh Super Admin menonaktifkan event dan mempertahankan seluruh transaksi. PIC menggunakan Nonaktif Event setelah ED menyetujui.

Penghapusan fisik oleh Super Admin memeriksa FK dari metadata database, termasuk ketergantungan ke jadwal dan anggaran. Data proses lanjutan menghentikan penghapusan; gunakan nonaktif. Untuk event yang belum digunakan, hapus rincian awal dalam transaksi dan simpan snapshot event ID serta alasan. FK pengajuan menjadi null; pengajuan/riwayat tidak dihapus dan tidak dapat disetujui ulang.

## UI, akses dan kanal hilir

Tombol berada di detail project. Menu **Pengajuan Event Tambahan** berada pada **Perencanaan Project**, dengan filter project/status. Daftar memakai `QueryUtils`, `HasRecordAccessControl`, keterbacaan dan menu aksi tabel terpusat. Detail menampilkan snapshot dan riwayat, handler mutasi tetap memvalidasi server.

Kalender/API membaca occurrence operasional saja; payload project/kalender menyertakan boolean `is_event_tambahan`. Draf tidak masuk dashboard/jadwal/scorecard/cetak/ekspor. Setelah persetujuan, Planning dan cetak/Excel memakai data operasional; Design tidak bertambah dan Approved Planning masih menyaring berdasarkan proposal. Panduan: [Event Tambahan](../panduan-pengguna/event-tambahan.md).
