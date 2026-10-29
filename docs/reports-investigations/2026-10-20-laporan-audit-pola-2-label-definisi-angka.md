# Audit Pola 2: label, definisi angka, dan sumber data

> Tindak lanjut 21 Oktober 2026: label/penjelasan dan pemisahan cakupan honor telah diterapkan; lihat [laporan perbaikan](2026-10-21-perbaikan-label-pola-2-dan-validasi-unit-rekap.md) untuk hasil verifikasi. Temuan dan rencana di bawah merekam kondisi audit awal. Panduan Persekolahan tetap ditunda.

## 1. Metadata

- Tanggal: 20 Oktober 2026 (Asia/Jakarta).
- Pemicu: permintaan melanjutkan Pola 2 dalam [Catatan Target Sistem WS1](https://docs.google.com/document/d/1BaRnWkrlA57ri0Pbw1PbY-CrcV6mZ9y6qsFR0EfoDro/edit?tab=t.7nr8spn6ljek).
- Status: sebagian diterapkan; filter/keterangan tab Planning serta label/definisi dan cakupan honor telah ditindaklanjuti dalam laporan terpisah. Panduan Persekolahan tetap ditunda. Temuan di bawah merekam kondisi audit awal.
- Lingkup: scorecard, modal, monitoring anggaran, rekap web/PDF/Excel; inventaris awal jadwal Design/Planning dan Panduan Persekolahan.
- Acuan: commit `cdda8003` dan [laporan perbaikan Pola 1](2026-10-20-perbaikan-sinkronisasi-angka-anggaran.md).

## 2. Ringkasan eksekutif

Pola 1 sudah memperbaiki konsistensi total, seluruh sumber kontribusi pada modal, tautan Preparation ke pencairan, basis honor total pengajuan, Design RKT, dan presisi nominal. Bagian tersebut tidak perlu diimplementasikan ulang. Keyword Design, Planning, Preparation, Reporting, Cash In, dan Executive Director sudah diputuskan pengguna.

Sisa Pola 2 terutama menyangkut label yang memberi kesan lebih kuat daripada bukti datanya: Planning selalu disebut terkunci, Preparation disebut dana dicairkan meski komponennya berbeda, serta rasio nominal disebut kepatuhan. Definisi serapan dalam dokumen sumber berbeda dari pedoman dashboard repository. Tidak ada rumus atau label aplikasi yang diubah pada audit ini.

## 3. Entitas dan sumber angka

Pembacaan statis mencakup event, anggaran aktif/snapshot, rincian pencairan, pengambilan Cash, pengajuan honor, LPJ, Cash In, dan Defisit. Tidak ada ID record produksi yang diverifikasi. Kasus Misa Hari Besar dan Expo Gereja Yakobus berasal dari keluhan dokumen, bukan reproduksi database.

| Temuan sisa | Bukti dan implikasi |
|---|---|
| Planning selalu diklaim terkunci | [Kartu](../../app/Filament/Widgets/Anggaran/BudgetStatsOverview.php) menyebut “Total alokasi budget dikunci”; [modal](../../app/Utils/Scorecard/BudgetScorecardDetailHelper.php) menyebut “Total Planning Terkunci”. Namun `strict_planning` dapat dimatikan, dan calculator menghitung anggaran aktif. Label/deskripsi perlu mengikuti filter, bukan menjanjikan approval pada semua kondisi. |
| Preparation belum menjelaskan komponen | [Calculator](../../app/Utils/Budget/BudgetPhaseCalculator.php), `getPersiapanBudgetSubquery`, memakai rincian pengajuan dikalikan proporsi pengambilan untuk Cash; non-Cash memakai rincian pengajuan. Honor memakai total pengajuan sesuai keputusan sebelumnya. Total ini tidak membuktikan semua komponen sudah diterima pengguna atau memiliki bukti transfer. Approval pencairan juga opsional. |
| Reporting mengesankan seluruhnya realisasi | Modal menyebut “Realisasi Honorarium”, padahal basis honor adalah total pengajuan. Deskripsi LPJ disetujui Finance juga tetap tampil saat filter Approved Reporting dimatikan. Basis honor tetap dipertahankan; penamaannya yang perlu dijelaskan. |
| Rasio nominal disebut kepatuhan | Modal Reporting menghitung `Reporting / Preparation × 100`, tetapi menamakannya “% Kepatuhan LPJ”. Rasio uang tidak membuktikan persentase jumlah LPJ yang selesai/disetujui. |
| Serapan berbeda basis | [Scorecard utama](../../app/Filament/Widgets/Scorecard/ScorecardStatsWidget.php) memakai serapan pencairan sesuai AGENTS.md bagian 7 (Preparation/Planning). [MonitoringBudget](../../app/Filament/Widgets/Anggaran/MonitoringBudget.php), `getProjectBudgetTotals`, memakai LPJ/Planning. Dokumen meminta planning berbanding LPJ. Kedua metrik perlu nama eksplisit atau keputusan perubahan definisi. |
| Sisa tidak selalu memiliki definisi sama | Kartu utama memakai `max(0, Planning - max(0, Preparation - Cash In + Defisit))`; modal Planning menampilkan sisa alokasi terhadap Preparation. Perlu menjelaskan basis dan batas nol agar tidak dibaca sebagai saldo kas atau selisih bertanda. |
| Label SPP lebih sempit dari cakupan | Filter “Hanya SPP” mengecualikan BOS dan investasi, bukan memilih slug SPP saja. PDF/Excel sudah menjelaskan non-BOS termasuk sumber kosong; judul kolom masih “SPP / Uang Kegiatan”, dan ringkasan web menyebut SPP & Yayasan. Perlu keputusan istilah payung; jangan mengubah klasifikasi sumber/null tanpa persetujuan. |

## 4. Kronologi dan audit trail

1. Dokumen sumber dibaca melalui konektor Google Drive; bagian Pola 2 berisi empat kelompok: judul Preparation, jadwal Design/Planning, serapan 108%, dan sumber data (scorecard serta Panduan Persekolahan).
2. Laporan Pola 1 dan daftar perubahan `cdda8003` diperiksa untuk menghindari pengulangan.
3. Kode kartu, modal, calculator, monitoring, serta label tiga kanal rekap ditelusuri secara statis.

Tidak ada akses activity_log/database produksi, mutasi transaksi, atau perubahan Google Docs. Tidak ada kesimpulan tentang pelaku/timestamp penyebab keluhan historis.

## 5. Batas temuan dan bagian yang sudah selesai

- Modal sumber angka seluruh fase dan tautan Preparation menuju `view-pencairan` sudah tersedia melalui `sources`; ini hasil Pola 1, bukan pekerjaan tersisa.
- Array `items` lama yang dibatasi sepuluh masih ada dalam helper; keberadaannya tidak membuktikan tabel sumber rekonsiliasi masih dibatasi, karena `sources` dibangun terpisah dari dataset fase.
- [ViewProgramKerja](../../app/Filament/Resources/ProgramKerjas/Pages/ViewProgramKerja.php) menyusun daftar Design dari event aktif, menggunakan relasi snapshot Design jika ada. Kasus Misa Hari Besar belum direproduksi; belum cukup bukti untuk menyimpulkan event hilang atau menyatukan tab.
- [Panduan Orang Tua](../../resources/views/filament/pages/panduan/panduan-orang-tua.blade.php) menerima data kalender dan draft. Ini baru inventaris; asal setiap bagian panduan guru/orang tua dan hasil cetaknya belum diaudit menyeluruh. Cakupan panduan perlu dipastikan.
- Salah label penolakan Finance, Tunai/Cash, dan jabatan lain muncul pada Pola 3, sehingga tidak otomatis dimasukkan ke perubahan Pola 2.

## 6. Keputusan dan rencana tindakan

Pertanyaan pada audit awal (riwayat, sebelum keputusan pengguna):

1. Pertahankan dua rasio dengan nama “Serapan Pencairan (Preparation / Planning)” dan “Serapan LPJ (LPJ / Planning)”, atau ubah metrik utama ke LPJ/Planning? Usulan pertama mempertahankan pedoman dan rumus saat ini. Jika memakai Reporting sebagai pembilang, jelaskan bahwa Reporting juga memuat honor pengajuan dan bukan LPJ murni.
2. Usulan judul Preparation: “Total Pencairan & Pengajuan Honor (Preparation)”, dengan uraian Cash berdasarkan pengambilan, non-Cash berdasarkan rincian pengajuan sesuai filter approval, serta honor total pengajuan. Pastikan istilah bisnis untuk angka campuran ini.
3. Usulan istilah payung sumber: “Non-BOS” dengan penjelasan pengecualian investasi dan sumber belum diisi sesuai filter. Alternatif klasifikasi SPP/Uang Kegiatan/Lainnya memerlukan keputusan aturan sumber dana tersendiri.
4. Tentukan panduan yang dimaksud: guru, orang tua, atau keduanya. Jadwal Design/Planning memerlukan aturan acuan: snapshot historis Design versus daftar event aktif Planning, tanpa menyimpulkan keduanya wajib identik.

Setelah keputusan, lakukan baseline terkait sebelum perubahan; sesuaikan label dan keterangan terhadap filter di web, modal, PDF, Excel, serta verifikasi closure nyata dan file keluaran. Tambahkan penjelasan numerator/denominator dan arti >100%, tanpa mengklaim alasan kasus produksi hanya dari rasio.

### Keputusan lanjutan pengguna

- Dua nama metrik disetujui: **Serapan Pencairan** dan **Serapan LPJ**, dengan rumus masing-masing tetap.
- Judul **Total Pencairan & Pengajuan Honor (Preparation)** disetujui. Pengguna menegaskan honor Preparation mengambil seluruh pengajuan, sedangkan honor Reporting hanya yang sudah Approved Finance. Ini perbedaan status cakupan, bukan perbedaan basis nominal pengajuan.
- Keyword sumber dana: **Bukan Dana BOS, Bukan Project Investasi**.
- Pengguna menyatakan kasus data Design/Planning sudah diperbaiki. Design adalah data awal yang disnapshot; Planning adalah data terkini setelah pembaruan untuk fase selanjutnya. Tambahkan keterangan dan filter opsional Proposal Disetujui, default nonaktif. Implementasi terbatas bagian ini dicatat dalam [laporan filter Planning](2026-10-20-perbaikan-filter-proposal-tab-planning.md); bukan klaim seluruh Pola 2 selesai.
- Panduan Persekolahan ditunda atas arahan pengguna untuk dikerjakan terakhir.

## 7. Verifikasi dan keterbatasan

Audit ini hanya mengubah dokumentasi. Suite aplikasi tidak dijalankan; tidak ada klaim test atau reproduksi runtime baru. Angka contoh 2.431.000/2.250.000 menghasilkan sekitar 108,04%, tetapi penyebab pengeluaran melampaui rencana memerlukan rincian transaksi. Pemeriksaan dokumentasi mencakup review isi, keberadaan tautan lokal, dan `git diff --check`. Akses dokumen sumber berhasil melalui konektor.
