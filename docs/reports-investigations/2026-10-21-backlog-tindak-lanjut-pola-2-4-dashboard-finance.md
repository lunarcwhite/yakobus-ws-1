# Backlog Tindak Lanjut Pola 2–4 dan Dashboard Finance

- **Diperbarui:** 21 Oktober 2026
- **Tujuan:** Menjaga konteks pekerjaan tertunda untuk sesi berikutnya.
- **Status:** Backlog; tidak ada perubahan aplikasi yang dilakukan saat pencatatan ini.
- **Acuan:** [audit Pola 2](2026-10-20-laporan-audit-pola-2-label-definisi-angka.md), [audit Pola 3](2026-10-20-laporan-audit-pola-3-istilah-visual.md), [audit Pola 4](2026-10-21-laporan-audit-pola-4-filter-cakupan-data.md), dan [laporan Dashboard Finance](2026-10-21-laporan-implementasi-dashboard-finance.md).

## 1. Prinsip Melanjutkan

- Mulai dengan membaca dokumen sumber dan memeriksa kode terbaru; jangan menganggap status audit sebagai bukti kondisi kode saat sesi baru.
- Jangan mengulang pekerjaan berstatus selesai di bagian 6.
- Untuk perubahan kalender, minta konfirmasi pengguna sebelum setiap perubahan, sesuai arahan pengguna.
- Item yang memerlukan keputusan atau bukti tambahan tidak boleh diimplementasikan dengan asumsi.
- Dashboard Finance versi pertama tetap ada di kode. Pengguna sudah meninjau hasilnya dan menilai kurang memuaskan; backlog ini tidak menganggap ada izin untuk menghapus atau mengubahnya tanpa meninjau ulang kebutuhan.

## 2. Dashboard Finance — Redesain Dibutuhkan

**Status:** Terbuka; implementasi pertama tercatat pada commit `a61cff16`, tetapi hasilnya dinilai kurang memuaskan oleh pengguna.

- Baca kembali permintaan Dashboard Finance pada dokumen sumber dan periksa tampilan serta implementasi yang ada sebelum mengusulkan perubahan.
- Minta umpan balik spesifik tentang bagian yang kurang memuaskan dan target hasil yang diinginkan sebelum menyusun perubahan UI/KPI. Jangan menebak apakah masalahnya susunan kartu, informasi, istilah, atau cakupan data.
- Keputusan KPI yang sudah disetujui tetap menjadi konteks: kedua metrik diperlukan, yaitu proporsi jumlah pengajuan yang telah tercairkan penuh dan proporsi nominal pengajuan yang telah dibayarkan; pembayaran Transfer dianggap terjadi saat `tanggal_pembayaran` dicatat Finance.
- Frasa **“selesai dilayani”** dinilai kurang cocok. Istilah penggantinya belum ditetapkan; jangan menggantinya sepihak.
- Rincian rumus dan batas data versi pertama tetap terdokumentasi di [laporan implementasi](2026-10-21-laporan-implementasi-dashboard-finance.md); verifikasi kesesuaiannya terhadap permintaan sumber setelah desain ulang disepakati.

## 3. Sisa Pola 2 — Label dan Penjelasan Angka

**Status:** Keputusan istilah/definisi telah dibuat, tetapi tindak lanjut belum seluruhnya diterapkan menurut audit. Periksa kode terbaru sebelum mengubahnya.

- Terapkan label **Serapan Pencairan** dan **Serapan LPJ** tanpa mengubah rumus yang sudah disepakati.
- Terapkan judul **Total Pencairan & Pengajuan Honor (Preparation)** dan keyword sumber **Bukan Dana BOS, Bukan Project Investasi** pada tempat yang belum konsisten.
- Pastikan keterangan Planning menjelaskan apakah data mengikuti filter aktif.
- Bedakan pada Reporting total pengajuan honor berstatus **Approved Finance** dari realisasi berdasarkan nota.
- Jelaskan numerator/denominator rasio, arti hasil di atas 100%, serta definisi sisa; jangan membuka ulang perbaikan rumus Pola 1 yang telah selesai.
- **Panduan Persekolahan** ditunda pengguna untuk dikerjakan terakhir; jangan mulai sebelum item lain selesai atau pengguna mengubah prioritas.

Rujukan rinci: [audit Pola 2](2026-10-20-laporan-audit-pola-2-label-definisi-angka.md) dan bagian pemisahan Pola 2 pada [audit Pola 3](2026-10-20-laporan-audit-pola-3-istilah-visual.md).

## 4. Sisa Pola 4 — Filter, API, dan Reproduksi

### P4-02 — Scope opsi unit/kelas dan jadwal kelas

**Status:** Perlu klarifikasi sebelum tindakan. Pengguna sebelumnya bertanya apa keluhan nomor 2 dan menyebut nomor 2 sudah *clear*, tetapi belum tegas apakah maksudnya keluhan sudah dipahami atau temuan ini ditutup. Jangan mengimplementasikan sampai statusnya dikonfirmasi.

Audit mencatat bahwa `getKelas()`/`getUnits()` dapat menyediakan pilihan lintas unit, dan parameter `unit_name` pada jadwal kelas dapat melewati pembatasan organisasi akun. Baca kode terbaru serta konfirmasi apakah item ini tetap perlu ditangani.

### P4-04 — Semantik rentang tanggal kalender

**Status:** Keputusan belum ada; perubahan kalender memerlukan konfirmasi eksplisit.

Audit menemukan filter tanggal mulai saja. Belum ditetapkan apakah rentang kalender harus memasukkan event yang beririsan dengan rentang pilihan atau hanya event yang tanggal mulainya berada di dalam rentang. Jangan ubah query kalender sebelum pengguna memilih semantik dan mengonfirmasi perubahan.

### P4-06 — Filter unit tidak valid pada Rekap Latar Belakang

**Status:** Belum diterapkan.

Audit menemukan pilihan organisasi yang tidak valid dapat diam-diam diganti ke organisasi pertama atau `all`. Tindak lanjut yang diusulkan adalah menolak parameter tidak valid secara eksplisit, tetapi kontrak respons/error perlu diperiksa sebelum implementasi. Percobaan perubahan sebelumnya sudah dibatalkan; jangan menganggapnya telah masuk kode atau test.

### Rekap Honor Per Unit hanya menampilkan SMA

**Status:** Belum tereproduksi; tunggu kasus data/filter.

Audit tidak menemukan pembatas SMA pada query agregasi. Sebelum perubahan, minta contoh unit, tahun, status, filter, dan baris yang diharapkan/hilang; reproduksi kombinasi SMA+SMP dan periksa interaksi scope tahun dengan filter tabel. Jangan mengubah query berdasarkan laporan historis saja.

Rujukan untuk seluruh item Pola 4: [audit Pola 4](2026-10-21-laporan-audit-pola-4-filter-cakupan-data.md).

## 5. Ditunda — Jangan Mulai Otomatis

- **P4-03, konteks token/cache kalender:** pengguna meminta nomor 3 di-skip/ditunda. Simpan sebagai catatan teknis, bukan pekerjaan aktif, kecuali pengguna mengangkatnya kembali.
- **Panduan Persekolahan:** tetap menjadi pekerjaan terakhir sebagaimana dicatat pada bagian 3.

## 6. Selesai — Jangan Diulang

- **Pola 2:** filter opsional Proposal Disetujui dan keterangan snapshot Design/data terkini Planning selesai pada commit `4a166867`; lihat [laporan perbaikan Planning](2026-10-20-perbaikan-filter-proposal-tab-planning.md).
- **Pola 3:** istilah yang disetujui dan konsistensi Executive Director selesai pada commit `06f686de`; warna penambahan pagu dan ikon keterisian selesai pada commit `178004c5`. Jangan membuka ulang keputusan warna/ikon.
- **Pola 4:** filter jenjang boleh menampilkan event lintas unit berdasarkan peserta, sedangkan PIC hanya melihat event yang menjadi PIC-nya; implementasi API dicatat pada commit `b4e76a80` dan [laporan API kalender PIC](2026-10-21-perbaikan-pola-4-api-kalender-pic.md). Perubahan kalender berikutnya tetap perlu konfirmasi pengguna.
- **Pola 4:** penyembunyian menu PIC/Finance dicatat pada commit `0f6a782a` dan [laporan menu](2026-10-21-perbaikan-pola-4-menu-pic-finance.md). Ini perubahan navigasi saja; PIC_EVENT dipertahankan dan akses URL langsung tidak dicabut.
- **Dashboard Finance:** versi pertama telah diimplementasikan dan memiliki [laporan implementasi](2026-10-21-laporan-implementasi-dashboard-finance.md), tetapi kualitas hasilnya sekarang masuk backlog redesain pada bagian 2.

## 7. Urutan Sesi Berikutnya

1. Tinjau dashboard Finance versi sekarang dan permintaan sumber; minta umpan balik terarah sebelum redesain.
2. Konfirmasi apakah P4-02 masih terbuka; bahas P4-04 sebelum perubahan kalender apa pun.
3. Kerjakan label/penjelasan Pola 2 yang sudah disetujui setelah memeriksa implementasi terbaru.
4. Tangani P4-06 dan investigasi Rekap Honor Per Unit setelah kontrak error serta contoh reproduksi tersedia.
5. Pertahankan P4-03 dan Panduan Persekolahan dalam status ditunda sesuai arahan.
