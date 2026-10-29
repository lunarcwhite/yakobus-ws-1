# Investigasi penarikan Juli ke Agustus — Forum Kurikulum

- Tanggal audit: 27 Oktober 2026.
- Pemicu: keluhan penarikan data Juli untuk Agustus membawa linimasa Desain/RKT dan tidak membawa seluruh data Juli.
- Status: salah sumber terverifikasi pada kode dan database lokal `db_prod`; belum dilakukan perbaikan aplikasi atau data.
- Modul: perencanaan event berulang, event 382 / program kerja 35.
- Batas bukti: database lokal yang dikonfigurasi workspace; kesamaan dengan server aktif belum diverifikasi. Waktu berikut merupakan timestamp tersimpan, tanpa konversi zona waktu.

## Ringkasan eksekutif

Klaim salah sumber benar: halaman frekuensi menggunakan model event induk sebagai sumber, bukan frekuensi Juli. Bukti tanggal dan isi linimasa Agustus cocok dengan blueprint induk ditambah 28 hari, bukan versi Juli yang telah diedit. Namun klaim bahwa sebagian fase sama sekali tidak tertarik perlu diluruskan: log membuktikan penarikan awal menciptakan 24 linimasa dalam kelima fase. Yang tidak tersalin adalah perubahan dan tambahan khusus Juli. Setelah penarikan, terdapat penghapusan serta perubahan lanjutan oleh akun pengguna.

## Identifikasi entitas

| Entitas | ID | Tanggal | Jumlah linimasa saat audit |
|---|---|---|---:|
| Event induk Forum Pertemuan Bulanan dengan Tim Kurikulum Semester 1 | 382 | 13 Juli–12 Oktober 2026 | 24 |
| Frekuensi Juli | 19328 | 13 Juli 2026 | 22 |
| Frekuensi Agustus | 19329 | 10 Agustus 2026 | 21 |

Model terkait: `TanggalPelaksanaanKegiatan`, `TanggalFrekuensiPelaksanaanProject`, `LinimasaProgramKerja`, `LinimasaEventFrekuensi`, dan `Spatie\Activitylog\Models\Activity` (tabel fisik `activity_log`). Schema log diperiksa secara read-only sebelum query audit.

## Kronologi dan audit trail

Seluruh aktivitas berikut pada linimasa ID 5128–5151 memiliki `causer_id=36`; identitas manusia di balik akun tidak disimpulkan dari nama PIC.

- 26 Oktober 2026 13:57:34–13:57:36: 24 linimasa dibuat untuk Agustus. Kelima fase tercakup: Planning 4, Preparation 8, Design 1, Implementation and Monitoring 7, Reporting and Evaluation 4.
- Log 543566: Desain ID 5133 dibuat dengan tanggal 24 Maret 2026, status selesai, aktual selesai 26 Oktober. Blueprint ID 1112 bertanggal 24 Februari; pergeseran tepat 28 hari.
- Log 543562: materi ID 5130 dibuat dengan akhir rencana 30 November. Ini cocok dengan akhir blueprint 2 November +28 hari; Juli justru telah diubah menjadi 9 Juli.
- 14:57–15:05: 13 linimasa hasil penarikan dihapus oleh akun 36 (4 Preparation, 6 Implementation, 3 Reporting). Log memuat event `deleted`; alasan pengguna tidak terekam dalam bukti yang diperiksa.
- Log 544084, 15:07:02: evaluasi ID 5151 diubah dari 8–21 Desember menjadi 10–24 Agustus, disertai lampiran dan status selesai. Tanggal awalnya cocok dengan blueprint 10–23 November +28 hari, bukan evaluasi Juli 13–20 Juli.
- 15:18:46–15:18:47: sepuluh tugas Preparation baru dibuat (ID 5177–5186, berdasarkan timestamp record). Setelah 24 awal −13 dihapus +10 baru, jumlah saat audit adalah 21.

Juli mempunyai tugas tambahan seperti Update kehadiran peserta, Update realisasi rundown, Update Output Kunci dan Submit LPJ Event yang tidak ditemukan pada linimasa Agustus saat audit. Kelengkapan seluruh objek non-linimasa belum dibandingkan per field; kesamaan jumlah materi/kebutuhan/rundown tidak membuktikan kesamaan isi.

## Analisis akar masalah

1. [Halaman frekuensi](../../app/Filament/Resources/TanggalFrekuensiPelaksanaanProjects/Pages/ViewTanggalFrekuensiPelaksanaanProject.php) memanggil `getLoadAllDataAction` dengan `sourceModel: TanggalPelaksanaanKegiatan::class`. Pilihan sumber menunjuk ID event induk, bukan ID frekuensi.
2. [EventPlanningHelper](../../app/Utils/Event/EventPlanningHelper.php), `getSourceEventOptions`, menyaring induk berdasarkan adanya frekuensi approved. Adanya Juli approved hanya membuat induknya tersedia di dropdown; tidak menjadikan Juli sumber salinan. Label menampilkan rentang induk.
3. [HasLoadAllDataAction](../../app/Traits/HasLoadAllDataAction.php) memuat sumber melalui model tersebut dan mengambil `$event->linimasaProgramKerja`. Frekuensi baru dicari jika linimasa induk kosong; pencarian memakai `first()` tanpa pemilihan bulan eksplisit. Karena induk 382 mempunyai 24 linimasa, Juli tidak dibaca sebagai sumber linimasa.
4. Selisih tanggal memakai awal induk 13 Juli ke target 10 Agustus (+28 hari), lalu diterapkan ke seluruh linimasa, termasuk Design. Inilah asal 24 Februari menjadi 24 Maret.
5. Status ditentukan ulang: Design/Planning dianggap selesai; nama kegiatan tertentu juga dianggap planning meskipun `input_phase` Preparation. Fase lain direset. Status dan aktual Juli tidak disalin utuh.
6. Konfigurasi tombol hanya mencakup materi, panitia, kebutuhan, rundown, SDM non-panitia dan linimasa. Label “Semua Data” tidak berarti seluruh objek lima fase: approval, hasil aktual, lampiran, peserta, tujuan, keuangan dan LPJ tidak seluruhnya tercantum dalam kontrak salinan ini.

## Solusi dan tindakan yang disarankan

- Untuk penarikan antarbulan, gunakan pilihan frekuensi sumber eksplisit dengan tanggal dan validasi server atas sumber, target, program/unit serta status yang diizinkan. Jangan beralih diam-diam ke induk atau frekuensi pertama.
- Salin struktur/rencana dari frekuensi terpilih. Pisahkan aturan Design dan aturan reset status, aktual, bukti dan LPJ agar keberhasilan Juli tidak dianggap sebagai pelaksanaan Agustus.
- Perjelas cakupan tombol. “Seluruh fase” perlu membedakan struktur linimasa dari bukti pelaksanaan dan transaksi keuangan yang tidak semestinya diduplikasi otomatis.
- Rekonsiliasi Agustus harus mempertahankan perubahan dan lampiran yang sudah diinput setelah penarikan. Menarik ulang sekarang berisiko menghapus pekerjaan tersebut karena aksi melakukan penghapusan sebelum salinan.
- Tambahkan regresi action nyata dengan blueprint berbeda dari Juli, tugas Juli tambahan/diubah/dihapus, semua fase, sumber tidak sah, tanggal dan relasi nested. Periksa konsistensi web, cetak, ekspor dan indikator yang membaca hasil salinan.

## Hasil verifikasi dan batasan

Audit memakai bootstrap Laravel dan pembacaan Eloquent/database saja. Tidak menjalankan aksi penarikan, update atau delete. Log penciptaan 24 record, pergeseran tanggal dan kode sumber saling cocok; tidak tersedia payload request yang menyebut pilihan dropdown secara langsung.

Tidak ada perubahan aplikasi/test atau data bisnis. Baseline, targeted test dan full suite tidak dijalankan karena keluaran sesi ini hanya laporan investigasi; perilaku perbaikan belum diimplementasikan atau diuji. Cetak PDF, Excel, API dan dashboard belum dieksekusi; dampak hilir perbaikan masih harus diverifikasi saat implementasi. Pemeriksaan dokumentasi: tautan lokal dan `git diff --check`.
