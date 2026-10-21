# Backlog Tindak Lanjut Pola 2–6 dan Dashboard Finance

- **Diperbarui:** 21 Oktober 2026
- **Tujuan:** Menjaga konteks pekerjaan tertunda untuk sesi berikutnya.
- **Status:** Pengguna meminta sisa keluhan disimpan ke backlog dan sesi baru memprioritaskan Pola 6. Pola 5 ditunda kecuali aksi kanan yang sudah selesai; lihat bagian 8–9.
- **Acuan:** [audit Pola 2](2026-10-20-laporan-audit-pola-2-label-definisi-angka.md), [audit Pola 3](2026-10-20-laporan-audit-pola-3-istilah-visual.md), [audit Pola 4](2026-10-21-laporan-audit-pola-4-filter-cakupan-data.md), [audit Pola 5](2026-10-21-laporan-audit-pola-5-struktur-navigasi-cetak.md), [perbaikan aksi kanan](2026-10-21-perbaikan-pola-5-aksi-tabel-kanan.md), dan [laporan Dashboard Finance](2026-10-21-laporan-implementasi-dashboard-finance.md).
- **Sumber keluhan:** [Google Docs, tab pola keluhan](https://docs.google.com/document/d/1BaRnWkrlA57ri0Pbw1PbY-CrcV6mZ9y6qsFR0EfoDro/edit?tab=t.7nr8spn6ljek).
- Nama file backlog dipertahankan agar tautan dari laporan lama tetap berlaku; judul dan cakupannya kini mencakup Pola 5–6.
- **Sinkronisasi dokumen sumber 21 Oktober 2026:** tab Rekap Isu pada Catatan Target Sistem WS1 diperbarui dengan ringkasan status request/keluhan. Daftar ringkas terkini tersedia di bagian 10; catatan historis tetap dipertahankan.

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

- **Pola 5 — akses tombol aksi kanan:** dropdown Aksi per baris di ujung kanan dan kolom sticky telah diterapkan pada tabel Filament, empat modal kustom dan empat template laporan honor. Commit `9306f11e`; **1.155 test, 6.348 assertion lulus**. Standarnya dibakukan di AGENTS.md bagian 5.A pada commit `50de773c`. Lihat [laporan perbaikan](2026-10-21-perbaikan-pola-5-aksi-tabel-kanan.md). Ini menutup akses tombol aksi, bukan klaim seluruh kolom informasi sudah terlihat bersamaan tanpa scroll atau seluruh Pola 5 selesai.
  - Regresi menu Aksi meleset/tertinggal di modal dilaporkan pengguna setelahnya. Koreksi dan hasil verifikasi terbaru dicatat pada [laporan posisi menu modal](2026-10-21-perbaikan-posisi-menu-aksi-modal-scorecard.md); gunakan laporan tersebut untuk status final, bukan pengujian fixture halaman biasa pada implementasi awal. Prioritas sesi baru tetap Pola 6 setelah koreksi ini selesai.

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

**Arahan penutup terbaru, 21 Oktober 2026:** pengguna akan melanjutkan implementasi request yang belum diimplementasikan pada sesi baru. Mulai dengan membaca AGENTS.md dan bagian 7–10, lalu dokumen sumber tab Rekap Isu (termasuk pembaruan status di akhir tab). Daftar bagian 10 menjadi titik masuk; pengguna belum memilih item pertama atau mencabut penundaan tertentu. Periksa kode terbaru dan jelaskan temuan/usulan untuk item yang dipilih sebelum perubahan; jangan menganggap semua item mendapat izin implementasi otomatis.

1. **Pola 6 Q1–Q3 sudah diimplementasikan** pada commit `8df0febe`, setelah optimasi grafik/status loading `8babb30a`. Full suite terakhir 1.167 test/6.429 assertion dan 5 test JavaScript lulus. Jangan mengulang implementasi. P6-01/P6-02 hanya masih menunggu validasi waktu loading pada data pengguna; tindak lanjuti bila pengguna memberi hasil uji baru. Pembaruan status dokumen sumber dan daftar sisa request dicatat pada commit `fe8f846d`.
2. Simpan sisa Pola 5 pada bagian 8; jangan melanjutkannya otomatis di sesi Pola 6. Aksi kanan sudah selesai; urutan tanggal di-skip pengguna.
3. Jangan membuka ulang pekerjaan Pola 1–4 yang selesai. P4-02, P4-04, rekap honor per unit, label/penjelasan Pola 2 serta P4-06 tetap mengikuti status penutupan sebelumnya.
4. JP penjadwalan tetap menunggu aturan baru; warna kalender merah/akhir pekan, P4-03 token/cache dan Panduan Persekolahan tetap ditunda. Setiap perubahan kalender tetap memerlukan konfirmasi pengguna.
5. Redesain Dashboard Finance tetap terpisah, bukan prioritas sesi berikutnya. Saat pengguna meminta melanjutkannya, tinjau versi sekarang dan minta umpan balik terarah sebelum redesain, sesuai bagian 2.

## 8. Sisa Pola 5 — Ditunda Saat Beralih ke Pola 6

**Status:** Belum selesai; disimpan atas arahan pengguna pada 21 Oktober 2026. ID P5 di bawah menjadi penanda backlog untuk sesi berikutnya, bukan nomor butir asli pada dokumen sumber.

| ID | Keluhan / kebutuhan | Status dan langkah saat dilanjutkan |
| --- | --- | --- |
| P5-01 | Kolom informasi kanan membutuhkan scroll sampai ujung | Akses tombol aksi selesai, tetapi prioritas/lebar kolom informasi belum didesain ulang. Perbaikan tidak menyembunyikan kolom atau menjanjikan semua informasi muat sekaligus. Saat dilanjutkan, konfirmasikan kolom penting per jenis tabel dan ukuran layar; jangan mengulang implementasi menu Aksi. |
| P5-02 | Penelusuran budget project beserta event turunannya dalam satu tabel | Belum dibahas/diimplementasikan. Keluhan sumber menyebut Tabel Kesehatan Budget tingkat project dan Monitoring Budget tingkat event terpisah. Bahas bentuk rincian yang dibutuhkan, fase dan filter yang sama sebelum desain; pertahankan rekonsiliasi angka yang sudah selesai. |
| P5-03 | Informasi 10 besar project/event beranggaran terbesar diminta diganti informasi per unit/divisi | Belum dibahas/diimplementasikan. Inventarisasi lokasi 10 besar yang masih ada, lalu sepakati informasi/metrik per unit dan cakupan peran. Jangan menyamakan permintaan ini dengan izin redesain Dashboard Finance. |
| P5-04 | Setelah menyimpan kembali ke submenu Event; pengguna kehilangan posisi pengisian dan harus memilih PIC ulang | Belum dibahas/diimplementasikan. Telusuri alur popup awal, penyimpanan tiap bagian dan PIC yang dimaksud. Tanyakan tujuan setelah simpan serta kapan PIC boleh berubah; jangan menetapkan default atau menyalin PIC sepihak. |
| P5-05 | Urutan event dari tanggal paling awal belum konsisten | **Di-skip pengguna**, bukan selesai. Rencana penyamaan dibatalkan sebelum perubahan kode. Daftar Event utama dan Monitoring Tanggal sudah memiliki urutan naik pada pemeriksaan statis; layar target dan acuan Design/Planning belum diputuskan. Jangan mulai lagi tanpa permintaan pengguna. |
| P5-06 | Cover preview terlihat benar tetapi PDF tidak presisi; jarak paragraf berlebih sejak preview | Belum dibahas/diimplementasikan. Minta/identifikasi dokumen dan template yang dimaksud, lalu bandingkan preview dengan PDF hasil render nyata. Catatan halaman kosong template gabungan pada laporan rekonsiliasi bukan bukti akar masalah keluhan cover; jangan menyimpulkan kasus cetak ini sudah selesai. |

Rujukan: [audit awal](2026-10-21-laporan-audit-pola-5-struktur-navigasi-cetak.md) dan [laporan aksi kanan](2026-10-21-perbaikan-pola-5-aksi-tabel-kanan.md).

**Catatan teknis terpisah dari keluhan sumber:** fixture browser modal Detail PM menampilkan rincian kosong pada jalur encode/parse JSON bawaan, sebagaimana dicatat dalam laporan aksi kanan. Handler/ekspresi payload tidak diubah pada pekerjaan menu. Jika kelak ditindaklanjuti, reproduksi dan periksa serialisasi lebih dulu; ini bukan klaim kejadian pada data produksi dan bukan pekerjaan otomatis sesi Pola 6.

## 9. Pola 6 — Loading Lambat Berulang, Prioritas Sesi Baru

**Status:** Siap dibahas pada sesi baru; belum ada audit performa, profiling atau perbaikan Pola 6 pada sesi pencatatan backlog ini. Pernyataan berikut berasal dari keluhan historis, bukan pengukuran performa kode terbaru.

**Tindak lanjut 21 Oktober 2026:** [Audit awal dan pemeriksaan lanjutan Dashboard Budget](2026-10-21-laporan-audit-pola-6-loading-rincian-scorecard.md#8-pemeriksaan-lanjutan-halaman-awal-dan-pergantian-filter) telah dilakukan untuk P6-01 serta P6-02. Pengguna mengonfirmasi hampir semua rincian, pemuatan halaman awal dan pembaruan filter lambat, serta menginginkan indikator loading. Probe terisolasi membuktikan pengulangan pemanggilan agregasi grafik; 49 test terkait (460 assertion) lulus. Belum ada pengukuran SQL/request browser representatif atau implementasi aplikasi. P6-01/P6-02 tetap terbuka; temuan dan usulan dibahas sebelum perubahan kode. P6-03 serta semua penundaan pada bagian 7–8 tetap berlaku.

**Implementasi prioritas, 21 Oktober 2026:** pengguna kemudian menyetujui [optimasi render grafik dan status loading](2026-10-21-perbaikan-pola-6-loading-dashboard-budget.md). Empat grafik memakai cache sebatas lifecycle render, judul/series bulanan dan kategori memakai hasil agregasi bersama; status spinner/timer mengikuti request serta grafik selesai, dengan pesan gagal. Targeted 77 test/555 assertion dan 5 test JavaScript lulus; hasil full suite tersedia pada laporan implementasi. P6-01/P6-02 belum ditutup seluruhnya: profiling pada akun/data pengguna, pekerjaan rekonsiliasi halaman induk dan rincian/per-unit masih tersisa. Status pekerjaan selesai/ditunda lainnya tidak berubah.

**Analisis lanjutan, 21 Oktober 2026:** [profil query chart/tabel/modal](2026-10-21-investigasi-query-dashboard-budget-dan-drilldown.md) mengukur 4 bentuk fixture dan pembukaan ulang modal Livewire. Usulan P6-Q1 (schema/tahun), P6-Q2 (fase/grup tabel), P6-Q3 (pekerjaan modal/per-unit) belum diimplementasikan. Profil menunjukkan pengulangan metadata serta statistik kartu saat modal dibuka; ini tidak menutup keluhan waktu tunggu pada akun/data pengguna. Antrean lokal diuji terpisah pada login/aset, bukan dashboard terautentikasi.

**Implementasi Q1–Q3, 21 Oktober 2026:** atas persetujuan pengguna, [optimasi query dashboard/modal](2026-10-21-perbaikan-query-dashboard-budget-dan-drilldown.md) telah diterapkan mengikuti urutan usulan. Metadata/tahun digunakan bersama dalam request dengan invalidasi, fase dan total grup tabel dihitung sekali/batch, serta pembukaan modal memakai partial Filament dan agregasi detail bersama. Fixture 30 event/10 unit menunjukkan tabel 3.070 → 71 query dan modal pertama/ulang 785 → 78. Targeted final 97 test/703 assertion lulus; full suite final dicatat pada laporan implementasi. P6-Q1–Q3 implementasinya selesai; P6-01/P6-02 tetap menunggu pengukuran dashboard terautentikasi pada data pengguna sebelum keluhan waktu tunggu ditutup. Kalender, Finance dan seluruh pekerjaan selesai/ditunda tidak dibuka kembali.

| ID | Keluhan sumber | Acuan waktu / tindak lanjut awal |
| --- | --- | --- |
| P6-01 | Loading saat membuka rincian scorecard masih lama dan berulang | C6, 22–23 September dan 13 Oktober 2026. **Usulan item pertama** karena keluhannya berulang dan alur kliknya dapat diisolasi. Pastikan dashboard/kartu, akun/peran, filter dan waktu tunggu yang dimaksud; ukur request pembuka modal, query dan render sebelum menyimpulkan penyebab. |
| P6-02 | Menerapkan filter juga lama | C6, 13 Oktober 2026. Identifikasi filter/halaman serta ukur pembaruan tabel, kartu, grafik dan rincian yang ikut terpicu. Jangan mengurangi cakupan data atau mengubah rumus untuk mempercepat tampilan. |
| P6-03 | Kalender tidak berubah setelah ditunggu 10 menit; loading lama dan hasil berbeda antarperangkat/akun | C1, 2 Juni 2026 saat simulasi dengan pengurus/akun ED, serta catatan tanpa tanggal untuk akun unit vs ED dan tablet vs laptop. Pisahkan performa dari perbedaan cakupan data; jangan membuka ulang penutupan Pola 4 atau item token/cache P4-03. Investigasi/perubahan kalender mengikuti persetujuan pengguna; jangan langsung menjadikan dugaan cache sebagai akar masalah. |

Saat memulai: baca ulang sumber dan cocokkan dengan versi terbaru; utamakan bukti waktu request/query/render, bedakan pembukaan pertama dan berikutnya, serta pertahankan peran aktif, ACL unit/tahun dan filter yang sama saat membandingkan. Jangan menyatakan bottleneck atau keberhasilan optimasi sebelum ada pengukuran. Perubahan aplikasi tetap mengikuti baseline, targeted/full suite serta verifikasi hilir di AGENTS.md.

Pencatatan ini hanya mengubah dokumentasi. Tidak ada kode, data produksi atau pengujian aplikasi baru; review isi, tautan lokal dan `git diff --check` dilakukan sebelum commit.

## 10. Daftar Ringkas yang Belum Diimplementasikan

Daftar ini merangkum item yang sudah dibahas dalam audit/backlog, bukan audit baru seluruh request historis C1–C6. Pencatatan status tidak membuka kembali atau memulai pekerjaan yang ditunda.

| Item | Sisa pekerjaan | Status |
| --- | --- | --- |
| P5-01 | Prioritas/lebar kolom informasi kanan | Aksi kanan selesai; desain kolom belum, Pola 5 ditunda |
| P5-02 | Budget project dan rincian event dalam satu tabel | Belum diimplementasikan; Pola 5 ditunda |
| P5-03 | Mengganti 10 besar anggaran dengan informasi per unit/divisi | Belum disepakati/diimplementasikan; Pola 5 ditunda |
| P5-04 | Posisi setelah simpan dan pemilihan PIC berulang | Belum diimplementasikan; Pola 5 ditunda |
| P5-06 | Cover PDF dan jarak paragraf | Belum diimplementasikan; Pola 5 ditunda |
| Dashboard Finance | Redesain versi pertama dan penetapan istilah | Menunggu umpan balik; versi pertama sudah ada |
| JP penjadwalan | Aturan bentrok dan demand kegiatan guru/murid | Menunggu aturan baru |
| Warna kalender | Tanggal merah dan akhir pekan | Ditunda |
| P4-03 | Konteks token/cache kalender | Di-skip/ditunda |
| P5-05 | Penyamaan urutan event dari tanggal awal | Di-skip pengguna |
| Panduan Persekolahan | Keterangan data yang otomatis ditarik sistem | Ditunda, dikerjakan terakhir |
| P6-03 | Loading kalender dan perbedaan antarperangkat/akun | Belum ditindaklanjuti; mengikuti penundaan kalender |

**Sudah diimplementasikan, menunggu validasi:** P6-01/P6-02 bukan lagi item tanpa implementasi. Optimasi dan indikator loading telah diterapkan; validasi waktu loading pada data lokal pengguna masih tersisa. Full suite terbaru: 1.167 test/6.429 assertion dan 5 test JavaScript lulus pada commit `8df0febe`. Cache persisten/rincian lintas request belum diterapkan dan belum menjadi kebutuhan yang disepakati; jangan otomatis menambahkannya ke daftar pekerjaan wajib.
