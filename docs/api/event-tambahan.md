# Penanda Event Tambahan pada API

Persetujuan penambahan dilakukan melalui panel, bukan endpoint API baru. Draf dan antrean disimpan terpisah sehingga belum muncul sebagai event atau jadwal pada API operasional.

Payload kalender project (`/api/projects`, `/api/units/{unit_name}/projects` dan detail occurrence yang berlaku) serta jadwal project (`/api/project/all/schedule` dan detail jadwal) memuat boolean `is_event_tambahan` pada objek event. Payload HR project juga memuat penanda yang sama pada `tanggal_pelaksanaan_kegiatan`.

`true` menyatakan asal event yang dibuat setelah persetujuan penambahan ED. `false` berlaku untuk event project biasa. Penanda bukan status proposal, bukan izin pencairan, dan tidak berubah ketika pengajuan diarsipkan. Filter tanggal kalender, klasifikasi warna, unit/PIC serta tahun tetap mengikuti kontrak endpoint masing-masing. Cache daftar kalender memakai versi payload baru.

API tetap mengikuti representasi status aktif/nonaktif pada tiap endpoint. Pembatalan pengajuan yang sudah menghasilkan event menonaktifkan event, sehingga daftar kalender yang menyaring event aktif tidak lagi menyertakannya. Data riwayat tetap dipertahankan.

Koleksi YAML pengguna tidak diubah oleh implementasi ini. Rincian bisnis: [alur Event Tambahan](../alur-phase/alur_event_tambahan.md).
