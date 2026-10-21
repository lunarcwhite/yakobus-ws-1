# Backlog Tindak Lanjut Pola 2–4 dan Dashboard Finance

- **Diperbarui:** 21 Oktober 2026
- **Tujuan:** Menjaga konteks pekerjaan tertunda untuk sesi berikutnya.
- **Status:** Backlog diperbarui selama tindak lanjut label Pola 2 dan validasi unit rekap; lihat [laporan perbaikan](2026-10-21-perbaikan-label-pola-2-dan-validasi-unit-rekap.md) untuk hasil verifikasi final.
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

**Status:** Label, penjelasan angka, dan pemisahan cakupan honor telah diterapkan dalam [tindak lanjut 21 Oktober](2026-10-21-perbaikan-label-pola-2-dan-validasi-unit-rekap.md); hasil pengujian final dicatat di laporan tersebut. Panduan Persekolahan tetap ditunda.

- Label **Serapan Pencairan**, **Serapan LPJ**, **Total Pencairan & Pengajuan Honor (Preparation)** dan keyword **Bukan Dana BOS, Bukan Project Investasi** telah diterapkan pada jalur terkait.
- Planning menjelaskan filter aktif; rasio menjelaskan pembilang/penyebut dan arti di atas 100%; sisa dijelaskan sebagai sisa alokasi dengan batas nol, bukan saldo kas.
- Pengguna mengonfirmasi Preparation mencakup seluruh pengajuan honor **selain ditolak Finance**, termasuk yang belum disetujui. Reporting tetap mengikuti Approved Reporting (default hanya Approved Finance); honor adalah total pengajuan, bukan nota. Ini menggantikan kesamaan cakupan honor kedua fase pada implementasi lama.
- **Panduan Persekolahan** ditunda pengguna untuk dikerjakan terakhir; jangan mulai sebelum item lain selesai atau pengguna mengubah prioritas.

Rujukan rinci: [audit Pola 2](2026-10-20-laporan-audit-pola-2-label-definisi-angka.md) dan bagian pemisahan Pola 2 pada [audit Pola 3](2026-10-20-laporan-audit-pola-3-istilah-visual.md).

## 4. Sisa Pola 4 — Filter, API, dan Reproduksi

### P4-02 — Scope opsi unit/kelas dan jadwal kelas

**Status:** Selesai berdasarkan konfirmasi eksplisit pengguna pada 21 Oktober 2026. Tidak perlu investigasi atau implementasi lanjutan kecuali pengguna membuka kembali item ini.

Catatan audit tentang `getKelas()`/`getUnits()` dan parameter `unit_name` dipertahankan sebagai riwayat. Penutupan ini berdasarkan konfirmasi pengguna, bukan klaim perbaikan kode atau verifikasi runtime baru. Tidak ada kode kalender yang diubah saat penutupan.

### P4-04 — Semantik rentang tanggal kalender

**Status:** Selesai setelah pengguna menetapkan event yang masih berlangsung harus tetap tampil, termasuk event lintas bulan. Implementasi irisan tanggal terverifikasi: 1.137 test, 6.143 assertion lulus; lihat [laporan P4-04](2026-10-21-perbaikan-pola-4-rentang-kalender.md).

Aturan yang disetujui: occurrence tampil jika tanggal mulai tidak melewati akhir rentang dan tanggal selesai tidak mendahului awal rentang. Batas inklusif; penilaian per occurrence, bukan rentang induk yang menaungi sesi terpisah. Contoh 28 Oktober–3 November tetap tampil pada kalender November. Perubahan kalender berikutnya tetap memerlukan konfirmasi pengguna.

### P4-06 — Filter unit tidak valid pada Rekap Latar Belakang

**Status:** Penolakan eksplisit HTTP 403 telah diterapkan atas persetujuan pengguna; hasil pengujian final dicatat dalam [laporan perbaikan](2026-10-21-perbaikan-label-pola-2-dan-validasi-unit-rekap.md).

Pilihan organisasi tidak tersedia/tidak berhak serta parameter berformat salah ditolak dengan pesan “Unit yang dipilih tidak tersedia atau tidak dapat diakses.” pada web, PDF dan Excel. Parameter tidak dikirim tetap menggunakan pilihan awal `all` dengan ACL yang berlaku. Percobaan lama yang dibatalkan bukan bukti implementasi; acuan kini adalah laporan tindak lanjut di atas.

### Rekap Honor Per Unit hanya menampilkan SMA

**Status:** Selesai berdasarkan konfirmasi eksplisit pengguna pada 21 Oktober 2026. Tidak perlu meminta contoh reproduksi atau melanjutkan investigasi kecuali pengguna membuka kembali item ini.

Audit awal tidak menemukan pembatas SMA pada query agregasi dan belum mereproduksi kasus historis. Catatan ini dipertahankan sebagai riwayat; penutupan berdasarkan konfirmasi pengguna, bukan klaim perubahan kode atau pengujian runtime baru.

Rujukan untuk seluruh item Pola 4: [audit Pola 4](2026-10-21-laporan-audit-pola-4-filter-cakupan-data.md).

## 5. Ditunda — Jangan Mulai Otomatis

- **Pola 3 — warna kalender merah dan akhir pekan:** pada 21 Oktober 2026 pengguna meminta keluhan ini dimasukkan ke backlog. Catatan awal menyebut kegiatan pemicu tanggal merah belum jelas serta Sabtu–Minggu ikut merah ketika suatu minggu ditandai merah. Status kasus terkini belum diverifikasi; jangan tandai selesai atau menyimpulkan akar masalah. Investigasi/perubahan ditunda sampai pengguna meminta dilanjutkan; perubahan kalender tetap memerlukan konfirmasi. Tidak ada perubahan kode atau pengujian runtime baru pada pencatatan ini.
- **Pola 1 — JP penjadwalan: menunggu aturan baru.** Pada 21 Oktober 2026 pengguna meminta kasus ini disimpan di backlog karena ada aturan baru yang belum diterima. Cakupan keluhan awal: status “Ada Bentrok” meski supply JP sama dengan demand, serta kegiatan guru ikut dihitung dalam kebutuhan JP murid. Jangan menutup kasus, menyimpulkan aturan lama salah, atau memulai investigasi/perubahan kalkulasi sampai pengguna memberikan aturan baru. Setelah aturan tersedia, cocokkan skenario dan ekspektasi sebelum implementasi serta pengujian. Tidak ada perubahan kode atau verifikasi runtime baru pada pencatatan ini.
- **P4-03, konteks token/cache kalender:** pengguna meminta nomor 3 di-skip/ditunda. Simpan sebagai catatan teknis, bukan pekerjaan aktif, kecuali pengguna mengangkatnya kembali.
- **Panduan Persekolahan:** tetap menjadi pekerjaan terakhir sebagaimana dicatat pada bagian 3.

## 6. Selesai — Jangan Diulang

- **Pola 1 — honor salah bulan (contoh Natalya):** pada 21 Oktober 2026 pengguna menyatakan kasus tersebut seharusnya sudah selesai. Dicatat selesai menurut informasi pengguna dan tidak menjadi investigasi aktif; buka kembali hanya bila ada laporan kasus baru. Tidak ada perubahan kode, reproduksi data, atau verifikasi runtime baru pada penutupan ini. Penutupan ini tidak mencakup JP penjadwalan atau seluruh kasus honor lainnya.

- **P4-04:** kedua endpoint daftar kalender memakai irisan tanggal inklusif per occurrence; event lintas bulan tetap tampil. Lihat [laporan perbaikan](2026-10-21-perbaikan-pola-4-rentang-kalender.md). Perubahan kalender berikutnya tetap dikonfirmasikan kepada pengguna.

- **Rekap Honor Per Unit hanya menampilkan SMA:** dikonfirmasi selesai oleh pengguna pada 21 Oktober 2026; tidak ada perubahan kode pada penutupan ini.

- **P4-02:** opsi unit/kelas dan jadwal kelas dikonfirmasi selesai oleh pengguna pada 21 Oktober 2026; tidak dibuka ulang otomatis dan tidak ada perubahan kode pada penutupan ini.

- **Pola 2:** filter opsional Proposal Disetujui dan keterangan snapshot Design/data terkini Planning selesai pada commit `4a166867`; lihat [laporan perbaikan Planning](2026-10-20-perbaikan-filter-proposal-tab-planning.md).
- **Pola 3:** istilah yang disetujui dan konsistensi Executive Director selesai pada commit `06f686de`; warna penambahan pagu dan ikon keterisian selesai pada commit `178004c5`. Jangan membuka ulang keputusan warna/ikon.
- **Pola 4:** filter jenjang boleh menampilkan event lintas unit berdasarkan peserta, sedangkan PIC hanya melihat event yang menjadi PIC-nya; implementasi API dicatat pada commit `b4e76a80` dan [laporan API kalender PIC](2026-10-21-perbaikan-pola-4-api-kalender-pic.md). Perubahan kalender berikutnya tetap perlu konfirmasi pengguna.
- **Pola 4:** penyembunyian menu PIC/Finance dicatat pada commit `0f6a782a` dan [laporan menu](2026-10-21-perbaikan-pola-4-menu-pic-finance.md). Ini perubahan navigasi saja; PIC_EVENT dipertahankan dan akses URL langsung tidak dicabut.
- **Dashboard Finance:** versi pertama telah diimplementasikan dan memiliki [laporan implementasi](2026-10-21-laporan-implementasi-dashboard-finance.md), tetapi kualitas hasilnya sekarang masuk backlog redesain pada bagian 2.

## 7. Urutan Sesi Berikutnya

1. Tinjau dashboard Finance versi sekarang dan permintaan sumber; minta umpan balik terarah sebelum redesain.
2. P4-02 ditutup atas konfirmasi pengguna dan P4-04 sudah diperbaiki serta terverifikasi; jangan mengulang pekerjaan ini. Konfirmasikan perubahan kalender baru kepada pengguna.
3. Jangan mengulang label/penjelasan Pola 2 serta P4-06 yang sudah ditindaklanjuti dalam laporan 21 Oktober; periksa hasil verifikasi finalnya.
4. Rekap Honor Per Unit sudah dikonfirmasi selesai; jangan mengulang investigasi tanpa laporan baru pengguna.
5. JP penjadwalan menunggu aturan baru dari pengguna; pertahankan P4-03 dan Panduan Persekolahan dalam status ditunda sesuai arahan.
