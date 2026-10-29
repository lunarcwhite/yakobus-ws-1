# Pengelompokan aksi header halaman

## Metadata

- Tanggal: 29 Oktober 2026, Asia/Jakarta.
- Pemicu: tombol header halaman mendesak judul dan melebar, berdasarkan screenshot Perencanaan Frekuensi.
- Status: implementasi dan seluruh test akhir lulus; browser memakai fixture Filament, bukan seluruh halaman terautentikasi.
- Lingkup: presentasi header halaman; tidak ada mutasi data pengguna.

## Ringkasan dan pemeriksaan commit

Working tree awal bersih pada c5c2b059 (merge feat/penjadwalan ke dev). Commit f56e96a9 memuat salin rencana antarfrekuensi, dan 235d1329 menambah ekspor status warna. Kedua fitur dipertahankan. Selama pekerjaan, HEAD bertambah ke 2d72372a, hanya laporan PDF Live-in dan indeks dokumentasi; tidak menyentuh header. Pemeriksaan terakhir wajib diulang sebelum commit.

Pencarian menemukan 188 deklarasi aktif getHeaderActions pada app/Filament (file .bak.php dikecualikan). Pengelompokan eksplisit diterapkan pada delapan halaman berikut. Halaman dengan aksi tunggal, kombinasi Tambah/View/Delete, Panduan/navigasi tunggal, atau aksi proses utama tetap memakai konfigurasi asal. Ini bukan klaim pemeriksaan visual seluruh 188 halaman. Header bagian schema dan header tabel tidak diubah.

## Inventaris

| Halaman | Kelompok dan aksi |
|---|---|
| Perencanaan Frekuensi | Perencanaan: loadAllEventData dan grup Ubah Perencanaan yang sudah ada (ubah_tanggal, ubah_panitia, ubah_materi, ubah_sdm, ubah_kebutuhan, ubah_rundown) |
| Monitoring Event | Pemeliharaan: monitoring_duplikat_budget, cleansing_frekuensi; Impor / Ekspor: import_status_warna_kegiatan, export_status_warna_kegiatan, export_jadwal |
| Monitoring Duplikat Budget | Pemeliharaan: clean_all_duplicates, repair_null_events; Kembali tetap langsung |
| Approval Honor Keuangan | Pemeliharaan: tarik_data_honor_ws2, fix_data_ws2, tarik_data_ekskur; Panduan tetap langsung |
| Detail Cash In | Cetak: cetak, cetak_bkm; Edit, Panduan dan Lihat LPJ tetap langsung |
| Detail Defisit | Cetak: cetak, cetak_bkk; Edit, Panduan dan Lihat LPJ tetap langsung |
| Detail Project Report | Ekspor / Cetak: cetak_project_report, export_csv_project_report; status dan proses approval tetap langsung |
| Monitoring Keterlibatan | Ekspor / Cetak: cetak_kalender_keterlibatan, export_sebaran_fase |

## Kronologi dan akar masalah

Vendor Filament memakai kontainer aksi header shrink-0, sehingga banyak tombol panjang dapat mengurangi lebar judul. Tombol pendukung sebelumnya belum dikelompokkan konsisten. Tidak membaca activity_logs atau mengambil kredensial; tidak menjalankan cleansing/sinkronisasi pada data pengguna.

Baseline di sandbox terhalang pembacaan vendor/autoload.php; pengujian dilanjutkan di luar sandbox. Baseline 77 test/923 assertion lulus. Baseline tambahan filter/URL Monitoring Keterlibatan 1 test/4 assertion lulus sebelum halaman itu diubah.

## Solusi dan preservasi perilaku

Factory [PageHeaderActionGroup](../../app/Filament/Actions/PageHeaderActionGroup.php) memakai presentasi dropdown bersama HeaderActionGroup tanpa mengikatnya ke tabel. Anggota ditentukan pada masing-masing halaman. Nama aksi, schema/modal, URL/filter, tab baru, konfirmasi, callback, handler dan kondisi akses tetap sama. Grup Ubah Perencanaan mempertahankan visibility aslinya sebagai anak grup Perencanaan; visibility Salin Rencana tidak ditimpa dengan kondisi grup lain.

[Tema header](../../resources/views/filament/components/page-header-actions-theme.blade.php) memakai Vanilla CSS screen-only, ter-scope ke struktur header halaman Filament yang sebenarnya. Judul mendapat ruang wajar; kontainer aksi dapat membungkus; label tombol/menu panjang tampil utuh. Tidak menambahkan warna baru atau ukuran font khusus; warna mengikuti Filament terang/gelap. Vendor, header tabel dan layout PDF/Excel tidak berubah. AGENTS.md Bagian 5.D merekam aturan ini, termasuk pengecualian linimasa yang sudah disepakati.

## Hulu ke hilir dan verifikasi

- Test baru mencakup delapan konfigurasi halaman asli, cache/registrasi aksi Filament, render header dan handler/form dalam grup melalui Livewire, hidden/disabled/konfirmasi, serta URL dan parameter ekspor.
- Test salin rencana tetap menjalankan closure sumber, konfirmasi penggantian, validasi scope, transaksi rollback, approval dan output PDF rundown nyata.
- Test Project Report tetap menguji CSV nyata serta akses Super Admin/Kepala Unit. Test panduan menguji URL receipt/voucher. Test WS-2 tetap menguji parsing input dan dispatch job dengan HTTP/queue fixture; tidak mengirim ke layanan WS-2 nyata.
- Ekspor/impor status warna terbaru tetap menjadi bagian regresi. Query dataset, route, parameter dan template dokumen tidak diubah. Test pencarian aksi yang sebelumnya mengasumsikan semua elemen header adalah Action disesuaikan memakai getFlatActions; assertion bisnis tetap sama.
- Targeted awal: 57 test/309 assertion lulus. Targeted akhir: 678 test/5.044 assertion lulus; tambahan konfigurasi/filter Monitoring Keterlibatan dan header final: 11 test/75 assertion lulus. Full suite akhir: 1.988 test/12.900 assertion lulus, 0 failure/error (401,16 detik).
- Browser memakai hasil render fixture Livewire dan aset Filament lokal, bukan data halaman asli terautentikasi. Tema terang pada viewport desktop dan tema gelap pada 390 piksel diperiksa; dropdown terbuka, label panjang utuh, document.scrollWidth sama dengan innerWidth pada 390 piksel. CSS awal yang terpotong pada label diperbaiki dan preview dirender ulang. Escape menutup menu dan fokus kembali ke trigger. Pemeriksaan ini tidak membuktikan seluruh kombinasi role/status pada seluruh halaman melalui browser.
- Preview publik sementara dan script pembuatnya dihapus setelah verifikasi. Pint pada file baru sempat terhalang write sandbox; dilanjutkan di luar sandbox.

Perubahan paralel di luar lingkup terdeteksi pada app/Http/Controllers/Web/SubmitPerencanaanProjectController.php setelah baseline; tidak diedit atau di-stage oleh pekerjaan header. Full suite menggunakan working tree bersama saat perintah dimulai; perubahan eksternal ini dicatat sebagai konteks, bukan bagian commit header.

## Regresi awal dan pengujian ulang

Full suite pertama: 1.984 lulus, 4 gagal, 12.867 assertion (337,51 detik). Satu kegagalan berasal dari pencarian action pada StandaloneDefisitAndCashInTest yang memanggil getName() pada ActionGroup; pencarian diperbarui melalui getFlatActions tanpa mengubah daftar aksi yang diwajibkan. Tiga kegagalan lain berasal dari tambahan test PDF yang berubah paralel pada UrlAntiIdorAccessTest (kolom satuan_kuantitas dan tabel linimasa_program_kerjas belum tersedia pada fixture saat run pertama). File test/controller tersebut tidak dimodifikasi pekerjaan header.

Pengujian ulang pada working tree terkini: StandaloneDefisitAndCashInTest, PageHeaderActionsPresentationTest dan UrlAntiIdorAccessTest — 40 lulus, 420 assertion. Full suite akhir dijalankan ulang setelah hasil tersebut lulus: php artisan test --parallel --processes=4 --compact — 1.988 test, 12.900 assertion lulus, 0 failure/error (401,16 detik), log storage/logs/page-header-full-suite-final.log. Perubahan paralel tetap tidak termasuk daftar stage/commit header.

Pemeriksaan akhir HEAD tetap 2d72372a. Perubahan paralel pada controller SubmitPerencanaanProjectController, UrlAntiIdorAccessTest, laporan PDF Live-in dan baris indeksnya dibiarkan; hanya penambahan baris laporan header pada README yang disiapkan untuk commit ini.
