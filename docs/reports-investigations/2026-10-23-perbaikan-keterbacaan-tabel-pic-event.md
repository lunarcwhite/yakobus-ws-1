# Keterbacaan tabel role PIC_EVENT

Tanggal: 23 Oktober 2026. Lanjutan penerapan [AGENTS.md Bagian 5.C](../../AGENTS.md) setelah [KEUANGAN](2026-10-22-perbaikan-keterbacaan-tabel-keuangan.md) dan [PIC](2026-10-23-perbaikan-keterbacaan-tabel-pic.md).

## Cakupan berdasarkan akses

Pembacaan relasi permission role `PIC_EVENT` pada database lokal menghasilkan 63 permission. Permission halaman meliputi PengajuanAnggaran, TabelPersiapanEvent, HonorEvent, LpjEvent, NonaktifEvent dan TabelPenggunaanAnggaran. Permission resource meliputi AnggaranProgramKerja, PengajuanPencairanAnggaran, RealisasiAnggaran, TanggalPelaksanaanKegiatan, TanggalFrekuensiPelaksanaanProject dan HonorNonEkskur.

Permission saja tidak membuktikan keberadaan menu. TabelPenggunaanAnggaran berstatus arsip dengan navigasi disembunyikan, tetapi halamannya masih tersedia. RealisasiAnggaranResource tidak memiliki halaman sendiri; tabelnya berada pada detail frekuensi. DashboardPenjadwalan tetap memerlukan permission Shield yang tidak diberikan pada role lokal ini. Daftar role pada pemeriksaan navigasi bukan pemberian permission baru. Tidak ada perubahan ACL atau menu dalam pekerjaan ini.

Resource anggaran, pencairan, event, frekuensi dan honor sudah memakai konfigurasi keterbacaan dari tahap KEUANGAN. Halaman LPJ dan Nonaktif Event serta detail event/frekuensi memakai konfigurasi tahap PIC. Jalur detail Persiapan, Pelaksanaan, LPJ, pengajuan budget dan honor ditelusuri melalui Page/resource terkait; konfigurasi bersama tidak diduplikasi.

Sepuluh markup tabel pada [EventBudgetDetailsHelper](../../app/Utils/Event/EventBudgetDetailsHelper.php) juga diperiksa: budget/desain, pencairan/honor/pengembalian persiapan, penggunaan pelaksanaan, serta realisasi/honor/pengembalian/defisit pelaporan. Tabel tersebut mempertahankan perbandingan kuantitas, harga, sumber dan nominal yang diperlukan untuk rekonsiliasi. Markup telah memakai lebar 100%, pembungkusan teks normal dan kontainer scroll; tidak ada pemotongan teks pada tabel tersebut. Tidak diterapkan penyembunyian kolom atau pengurangan faktor perhitungan. Tabel helper ini tidak termasuk 18 tabel yang diubah dan belum diperiksa ulang satu per satu dalam browser; regresi helper dijalankan lewat EventBudgetDetailsHelperLpjTest.

## Sembilan tabel Filament tambahan

Seluruh profil memakai helper terpusat [TableReadability](../../app/Filament/Tables/TableReadability.php); header dibungkus dan teks berikut tetap lengkap. Kolom numerik, format nominal, status, grouping Project, pencarian, sorting, filter dan aksi proses dipertahankan.

| Tabel | Teks yang dibungkus | Kolom pilihan awal |
|---|---|---|
| [Persiapan Event](../../app/Filament/Pages/Event/TabelPersiapanEvent.php) | Nama event, PIC, jadwal frekuensi | Tanggal mulai/selesai induk |
| [Pengajuan Budget Event](../../app/Filament/Pages/Anggaran/PengajuanAnggaran.php) | Nama event | Tidak ada; tanggal dan tiga nominal tetap utama |
| [Laporan Honor](../../app/Filament/Pages/Honor/HonorEvent.php) | Nama event, PIC | Tidak ada; tanggal dan tiga nominal tetap utama |
| [Penggunaan Budget arsip](../../app/Filament/Pages/Event/TabelPenggunaanAnggaran.php) | Nama event, PIC, jadwal frekuensi | Tanggal mulai/selesai induk |
| [Frekuensi Persiapan](../../app/Filament/Pages/Event/ListFrekuensiPersiapan.php) | Nama event, PIC, jadwal | Tidak ada |
| [Frekuensi Pelaksanaan](../../app/Filament/Pages/Event/ListFrekuensiPelaksanaan.php) | Nama event, PIC, jadwal | Tidak ada |
| [Frekuensi LPJ](../../app/Filament/Pages/Event/ListFrekuensiLpj.php) | Nama event, PIC, jadwal | Tidak ada; status/catatan penolakan dipertahankan |
| [Frekuensi Penggunaan Budget arsip](../../app/Filament/Pages/Event/ListFrekuensiPenggunaanAnggaran.php) | Nama event, PIC, jadwal | Tidak ada |
| [Detail Pengambilan Dana Cash](../../app/Filament/Resources/PengajuanPencairanAnggarans/RelationManagers/PengajuanAnggaranDiambilRelationManager.php) | Nama pengambil, nomor kuitansi, keterangan | Tidak ada; tanggal, nominal dan bukti tetap utama |

Persiapan Event dan Penggunaan Budget arsip mulai dengan empat dari enam kolom data. Jadwal frekuensi tetap utama karena menunjukkan waktu pelaksanaan; dua tanggal induk tetap tersedia melalui pemilih kolom. Preferensi yang tersimpan tidak dihapus. Pada detail dana, batas 50 karakter pada keterangan dihapus; nominal dan nomor kuitansi tetap dapat diperiksa.

## Sembilan tabel Blade tambahan

Pemeriksaan detail LPJ juga menemukan empat tabel pada [modal pelaksanaan](../../resources/views/filament/components/pelaksanaan-detail-modal.blade.php) dan lima tampilan rekap: dua mode [peserta](../../resources/views/filament/components/kehadiran-rekap.blade.php), [panitia](../../resources/views/filament/components/kehadiran-panitia-rekap.blade.php), [SDM](../../resources/views/filament/components/kehadiran-sdm-rekap.blade.php) dan [rundown](../../resources/views/filament/components/realisasi-rundown-rekap.blade.php). Total pekerjaan ini **18 konfigurasi tabel tambahan**: sembilan Filament dan sembilan Blade (dua mode rekap peserta ditampilkan bergantian).

Header tabel Blade diberi class opt-in `table-readable-headings`. Sel nama, kategori, jenjang, unit, peran, tugas, sumber, aktivitas, PIC/lokasi dan materi yang relevan diberi `table-readable-text` secara eksplisit. Angka target/aktual, persentase, status, jadwal, pencarian tab dan bukti kehadiran tidak diubah. Rekap rundown hanya membutuhkan pembungkusan header karena isi identitasnya berupa tanggal.

[CSS terpusat](../../resources/views/filament/components/table-readability-theme.blade.php) menambahkan pembungkusan header untuk class opt-in tersebut, pembungkusan badge peran netral di modal, serta lebar minimum nomor (3rem) dan jadwal (6rem) khusus modal pelaksanaan. Pemeriksaan ponsel menemukan header nomor/tanggal terlalu terdesak; lebar minimum ini memperbaikinya tanpa mengecilkan font. Aturan hanya berlaku pada media screen.

## Pengujian dan fixture

- [PicEventTableReadabilityTest](../../tests/Feature/Tables/PicEventTableReadabilityTest.php) membangun sembilan konfigurasi asli sebagai PIC_EVENT, memeriksa profil, scoping employee dan status read-only detail dana; merender keterangan panjang dan tautan cetak untuk dua record; serta memunculkan kembali dua tanggal melalui pemilih kolom asli tanpa mengubah SQL/binding query.
- [LpjDetailPelaksanaanModalTest](../../tests/Feature/Phases/Pelaporan/LpjDetailPelaksanaanModalTest.php) merender rekap panitia/SDM/rundown dengan data, memeriksa nama peran lengkap serta jumlah target dan aktual. Test rekap peserta global pada [RealisasiSasaranPesertaTest](../../tests/Unit/Phases/Pelaksanaan/RealisasiSasaranPesertaTest.php) tetap memeriksa target/realisasi. Data fixture [modal empat tab](../../tests/Fixtures/PicEventExecutionReadabilityData.php) digunakan untuk render Blade asli dan preview browser dengan nama/tugas panjang serta referensi tanpa spasi.
- [PicTableReadabilityTest](../../tests/Feature/Tables/PicTableReadabilityTest.php) kini menjalankan 39 konfigurasi bersama dengan role PIC dan PIC_EVENT. Ini pengujian kompatibilitas konstruktor, bukan pernyataan bahwa seluruh 39 tabel merupakan menu langsung PIC_EVENT.
- Fixture memakai migration asli untuk daftar referensi. Saat memperluas matriks role, dua pengujian mula-mula gagal karena fixture belum memuat migration `2026_04_08_152001_add_field_lokasi_and_id_employee_on_tanggal_pelaksanaan_kegiatan_table.php`. Migration tersebut ditambahkan pada setup; query/otorisasi produksi tidak diubah. Catatan schema drift `is_active` mengikuti bukti fisik dan batas SQLite yang dicatat pada laporan PIC; tidak ada migration produksi baru.
- [Fixture detail dana](../../tests/Fixtures/PicEventCashReadabilityComponent.php) memakai kolom dan aksi asli dengan record dalam memori; header create dikosongkan untuk menghindari query bisnis pada preview. Fixture visual tidak menjalankan lifecycle otorisasi RelationManager penuh, sehingga tampilan menu edit/delete pada preview bukan bukti pemberian hak edit. Status read-only PIC_EVENT diperiksa terpisah pada instance RelationManager asli.
- [Fixture Persiapan](../../tests/Fixtures/PicEventPreparationReadabilityComponent.php) memakai konfigurasi tabel asli dan record kosong untuk menguji pemilih kolom tanpa menjalankan query nominal bisnis.

Baseline utama: **209 test / 1.197 assertion PASS**. Baseline null-safety, honor dan cetak honor: **175 test / 959 assertion PASS**. Percobaan awal menyebut direktori `tests/Feature/Honor` yang tidak tersedia; perintah diperbaiki ke lokasi test yang ada. Pengujian fokus setelah koreksi fixture: **89 test / 546 assertion PASS**; tambahan pemilih kolom: **11 test / 74 assertion PASS** (sebagian test berulang, bukan jumlah unik).

Perintah regresi terarah menggunakan filter kelas karena ParaTest menerima satu path, bukan daftar banyak path:

```powershell
php artisan test --parallel --processes=4 --filter="(TableReadabilityTest|TableActionsPresentationTest|HeaderActionsPresentationTest|HonorReportTableActionsTest|Pola4MenuVisibilityTest|Tests.Feature.Phases|UrlAntiIdorAccessTest|Tests.Feature.Cetak|EventPagesNullEmployeeSafetyTest|EventBudgetDetailsHelperLpjTest|RealisasiSasaranPesertaTest)" --compact
php artisan test --parallel --processes=4 --compact
```

Baseline tambahan modal/rekap: **8 test / 34 assertion PASS**. Pengujian render modal, rekap dan tabel terkait: **21 test / 135 assertion PASS**. Full suite yang berjalan selama audit dihentikan ketika cakupan Blade bertambah dan saat koreksi lebar ponsel; hasil parsial tersebut tidak diklaim lulus. Targeted final: **290 test / 1.693 assertion PASS**, 93,18 detik. Full suite final: **1.312 test / 7.338 assertion PASS**, 336,77 detik, empat proses, **0 failure / 0 error**. Pemeriksaan sintaks PHP, tautan relatif dokumentasi dan `git diff --check` juga lulus.

## Kanal hilir dan batas visual

Perubahan hanya konfigurasi presentasi kolom. Tidak ada perubahan query bisnis, parameter/filter request, perhitungan, state machine, export/controller atau template cetak. Perluasan CSS bersama dibatasi pada class opt-in dan modal pelaksanaan. Tautan cetak pengambilan dana tetap menuju record masing-masing dengan tab baru pada konfigurasi asli. Pilihan kolom browser tidak dikirim ke PDF/Excel.

Regresi terarah mencakup seluruh `tests/Feature/Cetak`, termasuk pembuatan PDF aktual, keluaran Excel dan keselarasan filter web/PDF/Excel pada CetakProgramKerjaTest, serta anti-IDOR endpoint. Tidak ada perubahan layout dokumen sehingga tidak dilakukan audit visual ulang semua PDF.

Browser diperiksa memakai fixture tabel dana dengan konfigurasi produksi, nama/keterangan panjang dan nomor kuitansi tanpa spasi. Pada 1.280 px seluruh kolom muat; pada 768 dan 390 px scroll berada dalam tabel dan Aksi tetap sticky. Tema terang/gelap serta menu baris pertama/terakhir diperiksa; menu muncul di atas baris lain dan tidak terpotong kontainer. Lebar browser dikembalikan setelah pemeriksaan.

Konten modal empat tab juga diperiksa melalui Blade asli di dalam bingkai fixture: perpindahan tab peserta/panitia/SDM/rundown, badge peran panjang, tema terang/gelap dan lebar ponsel 390 px. Lebar halaman tetap dalam viewport; navigasi tab dan tabel dapat digulir terpisah. Ini bukan pemeriksaan focus trap atau lifecycle modal Filament penuh.

Bukti lokal (diabaikan Git): `storage/framework/testing/pic-event-readability-desktop.png`, `pic-event-readability-dark-menu.png`, `pic-event-modal-panitia.png` dan `pic-event-modal-mobile.png`; log `pic-event-readability-baseline.log`, `pic-event-readability-baseline-honor.log`, `pic-event-readability-focus.log`, `pic-event-readability-chooser.log`, `pic-event-readability-targeted.log` dan `pic-event-readability-full.log`.

Belum ada pemeriksaan browser satu per satu dengan sesi login PIC_EVENT nyata atau modal setiap halaman. Bukti visual terbatas pada fixture dana dan konten modal; perilaku pemilih kolom Persiapan diperiksa lewat Livewire server. Pekerjaan ini tidak mengklaim seluruh tabel repositori selesai atau scroll horizontal hilang pada ponsel.
