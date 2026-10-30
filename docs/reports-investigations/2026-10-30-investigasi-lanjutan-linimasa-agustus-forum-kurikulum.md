# Investigasi lanjutan linimasa Agustus Forum Kurikulum

- Tanggal audit: 30 Oktober 2026.
- Pemicu: laporan Bu Elvi melalui pengguna bahwa sumber Juli telah ditarik dan Agustus sudah disetujui Kepala Unit, tetapi linimasa berbeda.
- Status: ketidaksesuaian data lama terkonfirmasi pada database lokal; keadaan setelah approval terbaru pada aplikasi pelapor belum terverifikasi.
- Lingkup: event 382, Juli 19328, Agustus 19329; pemeriksaan read-only.

> Pembaruan: laporan ini merekam database lokal lama. Sesudah pengguna mengimpor `db_prod_30_okt`, approval Agustus terbaru berhasil dikonfirmasi. Lihat [audit snapshot production dan diff rekonsiliasi](2026-10-30-audit-snapshot-prod-linimasa-agustus-forum-kurikulum.md). Batas status Submitted di bawah tidak berlaku untuk snapshot baru tersebut.

## Ringkasan

Perbaikan fitur salinan yang telah diimplementasikan tidak melakukan backfill Agustus, sesuai instruksi pengguna saat itu. Approval pada kode sekarang mempertahankan linimasa frekuensi yang sudah ada; approval tidak memilih ulang Juli dan tidak memperbaiki otomatis hasil penarikan lama. Karena itu, status Approved sendiri bukan bukti bahwa isi linimasa sudah sesuai sumber yang dimaksud.

Namun database lokal yang tersedia belum mencerminkan klaim approval terbaru Agustus: `status_perencanaan=1` (Submitted), bukan `2` (Approved), dan update terakhir masih 26 Oktober 2026 pukul 15:19:29. Tautan lengkap/domain aplikasi pelapor diminta untuk menyamakan sumber data sebelum memutuskan koreksi.

## Entitas dan bukti lokal

| Entitas | Kondisi lokal |
|---|---|
| Event induk 382 | Forum Pertemuan Bulanan dengan Tim Kurikulum Semester 1, program kerja 35 |
| Proposal induk 48 | `status_approved=6` (DIAPPROVE_KEPALA_UNIT), stamp approval 9 Juli 2026 10:18:41 |
| Juli 19328 | 13 Juli 2026, perencanaan Approved, LPJ submitted 26 Oktober 2026 08:42:54 |
| Agustus 19329 | 10 Agustus 2026, perencanaan Submitted, submitted 26 Oktober 2026 15:19:29; pelaksanaan/LPJ belum submitted |

Approval proposal induk dan approval perencanaan frekuensi adalah dua status berbeda. Adanya approval induk tidak membuktikan Agustus sudah di-approve. Ini merupakan pembeda teknis untuk audit, bukan kesimpulan bahwa pelapor keliru.

| Perbandingan linimasa | Juli | Agustus |
|---|---:|---:|
| Planning | 4 | 4 |
| Preparation | 11 | 14 |
| Design | 1 | 1 |
| Implementation and Monitoring | 4 | 1 |
| Reporting and Evaluation | 2 | 1 |
| Total | 22 | 21 |
| Baris memiliki lampiran | 11 | 5 |

Contoh perbedaan nyata: akhir rencana materi Juli 9 Juli 2026, sedangkan Agustus 30 November 2026. Empat tugas Juli tidak ditemukan berdasarkan nama di Agustus: Update kehadiran peserta, Update realisasi rundown, Update Output Kunci, Submit LPJ Event. Nama/isi beberapa tugas lain telah diubah khusus Agustus; pencocokan nama saja tidak cukup untuk memutuskan overwrite.

## Kronologi dan audit trail

Schema fisik `activity_log` diperiksa sebelum membaca log. Query terhadap subject `TanggalFrekuensiPelaksanaanProject`, ID 19328/19329, menunjukkan log terakhir Agustus ID 544180: perubahan status perencanaan null menjadi Submitted dan pengisian submitted_at pada 26 Oktober 2026 15:19. Tidak ditemukan transisi Approved pada hasil query lokal tersebut. Tidak adanya log lokal bukan bukti bahwa approval tidak pernah terjadi di server lain atau sesudah snapshot lokal ini.

Jejak penarikan awal, penghapusan dan pengeditan setelahnya sudah dibahas pada [investigasi 27 Oktober](2026-10-27-investigasi-penarikan-juli-agustus-forum-kurikulum.md): 24 tugas awal menyerupai blueprint induk dengan pergeseran 28 hari, 13 dihapus, kemudian 10 tugas Persiapan ditambahkan. Audit saat ini tidak mengulang penarikan atau memutasi record.

## Analisis kode

- [RecurringEventPlanCopy](../../app/Services/RecurringEventPlanCopy.php) menangani salinan baru dengan sumber frekuensi eksplisit; target hanya draft/Rejected. Tidak ada migrasi/backfill data lama.
- [Approve perencanaan frekuensi](../../app/Filament/Resources/TanggalFrekuensiPelaksanaanProjects/Pages/ViewTanggalFrekuensiPelaksanaanProject.php) memanggil `copyPlanningToPreparation` dengan `preserveExistingTimeline` ketika linimasa sudah ada. Mode ini mempertahankan isi frekuensi, termasuk apabila isi tersebut merupakan hasil lama yang keliru.
- [EventDataSyncHelper](../../app/Utils/Event/EventDataSyncHelper.php) menyalurkan objek rencana ke Persiapan dan tidak memilih sumber Juli kembali dalam mode tersebut.
- Terdapat aksi sinkronisasi blueprint yang terpisah pada [relation manager linimasa](../../app/Filament/Resources/TanggalFrekuensiPelaksanaanProjects/RelationManagers/LinimasaEventFrekuensiRelationManager.php). Keberadaan jalur ini bukan bukti bahwa jalur tersebut dijalankan setelah approval terbaru; perlu audit trail dari sumber data yang tepat.

## Usulan rekonsiliasi yang dapat ditinjau

1. Periksa record 19329 pada database aplikasi pelapor: waktu penarikan terakhir, waktu/aktor approval, linimasa sebelum/sesudah approval, bukti dan status aktual.
2. Susun diff per record memakai aktivitas kunci, nama dan histori; pisahkan tugas hilang, perbedaan tanggal/isi, dan perubahan khusus Agustus.
3. Pertahankan lima lampiran Agustus yang ada pada salinan lokal beserta status/aktual sahnya; jumlah pada server harus diperiksa ulang. Jangan menjalankan salinan ulang menyeluruh karena aksi tersebut mengganti baris.
4. Tugas rencana yang memang terlewat dapat diusulkan untuk ditambahkan tanpa membawa status selesai, aktual atau bukti Juli. Edit khusus Agustus harus ditinjau sebelum diganti dengan isi Juli. Selisih tanggal rencana yang diharapkan mengikuti aturan salinan 28 hari, bukan kesamaan tanggal mentah antarbulan.
5. Jika sudah Approved, tentukan koreksi administratif dengan audit trail dan tinjau ulang persetujuan atas perubahan substansial; jangan diam-diam mempertahankan cap approval sebagai persetujuan atas isi baru.
6. Bila objek Persiapan atau dokumen ikut terdampak, verifikasi paritas web dan cetak sesudah koreksi; jangan mengubah transaksi/LPJ yang tidak termasuk keputusan koreksi.

## Verifikasi dan batasan

Pembacaan model, jumlah fase, lampiran, objek Persiapan, schema log dan audit trail dilakukan melalui bootstrap Laravel secara read-only pada koneksi lokal yang dikonfigurasi workspace. Agustus memiliki nol materi/rundown Persiapan pada data ini, sedangkan Juli masing-masing satu. Ini memperkuat perlunya menyamakan snapshot, bukan membuktikan keadaan server pelapor.

Tidak ada perubahan aplikasi/test, script koreksi data, atau mutasi status/linimasa. Suite aplikasi tidak dijalankan untuk audit dokumentasi ini. Tautan laporan dan `git diff --check` diperiksa. Tahap koreksi data belum dijalankan; menunggu identifikasi sumber data terbaru dan diff koreksi yang konkret.
