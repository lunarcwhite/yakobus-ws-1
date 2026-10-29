# Pengelompokan tombol header tabel

- Tanggal: 22 Oktober 2026
- Pemicu: permintaan pengguna untuk merapikan tombol header tabel.
- Status: implementasi dan seluruh test lulus; verifikasi visual panel asli masih membutuhkan login.
- Cakupan: presentasi header tabel Filament; tidak ada mutasi data pengguna.

## Ringkasan

Inventaris menemukan 35 deklarasi header tabel pada Resource, Page dan Relation Manager. Delapan tabel memiliki aksi sejenis yang layak dikelompokkan. Header bagian schema/infolist bukan header tabel dan tidak diubah. Tombol tunggal dan kombinasi tambah/validasi/cetak yang berbeda fungsi tetap langsung terlihat.

## Entitas dan inventaris perubahan

| Tabel | Kelompok | Anggota |
|---|---|---|
| ProgramKerjasTable | Pemeliharaan | fixBrokenOccurrences, syncStatusInputProject, syncAnggaranOrganization |
| PengembanganProject | Ekspor / Cetak | export_excel, cetak_pdf |
| LinimasaEventFrekuensiRelationManager | Pemeliharaan | generate_pelaksanaan_tasks, restore_additional_tasks, sync, sync_status_from_blueprint |
| LinimasaProgramKerjaRelationManager | Pemeliharaan | restore_additional_tasks, sync |
| AnggaranProgramKerjaRelationManager | Pemeliharaan | reset_to_design_budget, force_sync_baseline, set_all_as_new_planning_budget |
| RincianPesertaEventFrekuensiRelationManager | Tarik Data | tarikDataSiswa, tarikDataGuru, tarikDataKepalaUnit |
| KehadiranPesertaRelationManager | Pengisian Massal | salin_target_peserta, check_all |
| KehadiranPesertaRelationManager | Bukti Kehadiran | upload_bukti, lihat_bukti |
| RealisasiRundownRelationManager | Pengisian Realisasi | salin_target_ke_realisasi, set_tanggal_aktual |

## Kronologi dan aktivitas

Tidak ada audit transaksi maupun aksi perbaikan/sinkronisasi pada database pengguna. Baseline awal terhalang pembacaan vendor/autoload.php oleh proses test. Composer dump-autoload --no-scripts menyelesaikan regenerasi lokal; baseline tabel kemudian lulus. Pengujian berikutnya membutuhkan eksekusi di luar sandbox karena bootstrap tidak terbaca di proses test dalam sandbox.

## Analisis dan solusi

Tombol pendukung sebelumnya dirender sejajar sehingga memenuhi header. Factory HeaderActionGroup memusatkan presentasi dropdown bottom-end dengan teleport bawaan Filament. Anggota ditentukan eksplisit pada masing-masing tabel, bukan dengan tebakan nama action. Instance aksi, handler, visibilitas, disabled, konfirmasi, URL dan parameter ekspor dipertahankan. Tidak ada query bisnis, route, schema produksi, atau template dokumen yang diubah.

## Verifikasi hulu ke hilir

- Baseline: php artisan test tests/Feature/Tables --compact — 12 lulus, 79 assertion.
- Targeted akhir: php artisan test tests/Feature/Tables tests/Feature/Cetak/CetakProgramKerjaTest.php --compact — 26 lulus, 190 assertion.
- HeaderActionsPresentationTest — 4 lulus, 46 assertion; meliputi render dan handler Livewire, menu tersembunyi, disabled, konfirmasi, registrasi serta tujuan PDF. Konfigurasi asli Program Kerja dan Project Pengembangan diperiksa.
- Fixture referensi RACI memakai migration asli organization, employee, peran dan darci pada SQLite terisolasi. Ini memverifikasi konstruksi tabel, bukan kesetaraan engine MySQL.
- CetakProgramKerjaTest mengeksekusi output PDF/Excel serta paritas filter web/PDF/Excel. Aksi ekspor Project Pengembangan dipertahankan instance dan URL-nya; download khusus Project Pengembangan belum diuji dari browser.
- Browser: panel asli berada pada halaman login. Preview sementara hasil render fixture Livewire membuktikan dropdown bisa dibuka pada tema terang serta tema gelap dengan viewport 390 piksel. Preview tidak memuat seluruh shell/style panel; pemeriksaan visual penuh pada halaman asli masih terbatas oleh autentikasi.
- Full suite pertama: 1.166 lulus, 4 gagal, 6.440 assertion. Empat kegagalan berada pada RealisasiRundownRelationManagerTest dan SuperAdminBudgetResetTest: pencarian aksi mengasumsikan setiap elemen header adalah Action dan memanggil getName() pada ActionGroup.
- Perbaikan test: pencarian menggunakan getAction($name), tanpa mengubah assertion handler, query, form reaktif maupun izin. Targeted regresi: 31 lulus, 213 assertion.
- Full suite akhir: php artisan test --parallel --processes=4 --compact — 1.172 lulus, 6.488 assertion, 0 failure/error (292,73 detik).
- Sintaks PHP, Pint untuk tiga file PHP baru, git diff --check dan tautan lokal laporan lulus.
- Tidak ada perubahan perilaku query/filter atau parameter dokumen.

## Penyesuaian: tombol linimasa tampil langsung

Pengguna memilih seluruh enam tombol linimasa untuk tampil langsung, tanpa dropdown. Pada Linimasa Perencanaan Event: Pulihkan Linimasa Default dan Tarik data linimasa event. Pada Linimasa per Frekuensi: Generate Linimasa Default Fase Pelaksanaan, Generate Linimasa Default Fase Persiapan, Tarik data linimasa event, serta Sinkronkan Status dari Perencanaan. Tombol tambah tetap langsung tampil sesuai kondisi sebelumnya.

Pembungkus HeaderActionGroup dan import di kedua Relation Manager dihapus. Handler, kondisi fase/peran, konfirmasi, callback, dan schema form tidak berubah. Tidak ada query, route, filter atau keluaran PDF/Excel/API yang diubah; pengujian alur penyalinan/generasi linimasa tetap dijalankan. Inventaris sembilan dropdown pada delapan tabel di atas merekam implementasi awal; setelah pengecualian ini tersisa tujuh dropdown pada enam tabel. AGENTS.md Bagian 5.B kini melarang pengelompokan tombol header pada kedua tabel linimasa ini.

- Baseline: 18 test, 118 assertion lulus.
- Targeted: 42 test, 274 assertion lulus; meliputi test konfigurasi langsung dua tabel, alur linimasa, optimasi event dan presentasi tabel lain.
- Sintaks kedua Relation Manager, Pint test presentasi dan git diff --check lulus.
- Full suite perubahan linimasa: php artisan test --parallel --processes=4 --compact — 1.174 test, 6.522 assertion lulus, 0 failure/error; 198,21 detik.
- Batas visual: panel lokal sebelumnya memerlukan login; pemeriksaan browser halaman asli belum dilakukan untuk perubahan ini. Test memastikan instance aksi terdaftar langsung pada header dengan view non-grouped.
