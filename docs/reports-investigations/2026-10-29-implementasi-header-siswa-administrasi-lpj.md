# Implementasi kelompok header Siswa dan Administrasi LPJ

## Metadata

- Tanggal: 29 Oktober 2026, Asia/Jakarta.
- Pemicu: pengguna menyetujui implementasi hasil tinjauan seluruh header.
- HEAD awal: c5f3131f; working tree awal bersih.
- Status: selesai; seluruh test lulus dan preview grup asli diperiksa pada browser.
- Lingkup: dua header halaman; tidak menjalankan import/sync atau perubahan LPJ pada data pengguna.

## Ringkasan

Dua rekomendasi pada [audit 188 deklarasi](2026-10-29-audit-seluruh-header-halaman.md) diterapkan melalui PageHeaderActionGroup yang sudah ada. Halaman Siswa memakai menu Kelola Data Siswa (Import data siswa dan Sync Branch Kelas), sedangkan Tambah tetap langsung. Halaman LPJ memakai Administrasi LPJ (Batalkan Submit LPJ dan Ubah Status LPJ Super Admin); Panduan, Submit/Approve/Reject, status, navigasi dan pengecualian linimasa tetap langsung sesuai kondisi semula.

## Entitas dan preservasi akses

| Aksi | Kontrak yang dipertahankan |
|---|---|
| Import Siswa | Instance ExcelImportAction, importer SiswaImport, schema, label dan visible SUPER_ADMIN |
| Sync Branch Kelas | Nama syncBranchKelas, konfirmasi, handler/transaksi, target siswa dan notifikasi. Tidak menambahkan pembatasan role baru; definisi asal tidak memiliki visible eksplisit untuk aksi ini. |
| Batalkan Submit LPJ | canManageStatus() dan lpj_submitted_at terisi; konfirmasi serta handler draft/rollback asli |
| Ubah Status LPJ | canManageStatus(), daftar status, form/catatan penolakan, callback dan handler asli |

Menu Administrasi LPJ tersembunyi untuk PIC; pada draft Super Admin hanya Ubah Status yang tersedia. Import dari Penggunaan Budget tetap visible(false). Tampilan menu tidak menggantikan otorisasi server SuperAdminLpjStatusHelper.

## Kronologi dan akar masalah

Audit menemukan dua aksi pendukung Siswa belum dikelompokkan serta dua kontrol administrasi LPJ yang dapat dirapikan setelah keputusan pengguna. Commit terbaru dan working tree diperiksa sebelum modifikasi. Baseline pada sandbox gagal membaca vendor/autoload.php, kemudian baseline di luar sandbox lulus.

Pembungkus grup ditambahkan pada [ListSiswas](../../app/Filament/Resources/Siswas/Pages/ListSiswas.php) dan [ViewLpj](../../app/Filament/Resources/TanggalFrekuensiPelaksanaanProjects/Pages/ViewLpj.php). Handler, query, kondisi akses, schema, URL dan parameter tidak ditulis ulang. Tidak ada migration, helper, endpoint, perubahan state machine maupun koreksi data produksi. AGENTS.md Bagian 5.D mencatat keputusan pengelompokan ini.

## Hulu ke hilir

Pengelompokan mengubah presentasi header dan registrasi item menu. Importer Siswa, proses sinkronisasi kelas, helper perubahan status LPJ, efek rollback Cash In/Defisit, approval dan linimasa tetap memakai kode asal. Tidak ada perubahan filter data atau kanal PDF/Excel/API. Test penolakan LPJ tetap memeriksa label status dan Submit Ulang; pencarian action pada test disesuaikan melalui getFlatActions tanpa melemahkan assertion.

## Verifikasi

- Baseline: 29 test, 170 assertion lulus.
- Targeted awal: 37 test, 219 assertion lulus; mencakup dua konfigurasi halaman asli, role Import Siswa dan visibilitas admin LPJ untuk submitted/draft.
- Tambahan test mengeksekusi handler asli dari grup: pembatalan mereset submission/approval, perubahan status menyimpan penolakan dan catatan. Fixture status sempat gagal karena relasi employee akun belum dimuat; relasi nullable dipreload null secara eksplisit untuk merepresentasikan akun Super Admin tanpa pegawai, tanpa menambah kolom/schema fiktif atau mengubah aplikasi.
- Targeted akhir: 39 test, 226 assertion lulus. Schema database LPJ memakai fixture yang sudah tersedia pada SuperAdminLpjAndCancelApprovalTest.
- Full suite: php artisan test --parallel --processes=4 --compact — 2.019 test, 13.087 assertion lulus, 0 failure/error (594,34 detik). Log lokal: storage/logs/header-students-lpj-full-suite.log.
- Sintaks PHP kedua halaman lulus; git diff --check dan tautan dokumentasi diperiksa sebelum commit.
- Browser: localhost:8000 menolak koneksi karena server aplikasi tidak aktif. Preview dari grup halaman asli dirender menggunakan akun/record fixture; server statis dalam sandbox tidak terjangkau, lalu server sementara di luar sandbox berhasil. Menu Siswa pada tema terang dan menu Administrasi LPJ pada tema gelap/390 piksel diperiksa; kedua item terbaca penuh, lebar dokumen sama dengan viewport (390 piksel), Escape mengembalikan fokus ke trigger. Tidak mengklik aksi import/sync/status pada browser. Ini verifikasi fixture grup dengan aset Filament, bukan seluruh halaman terautentikasi beserta data pengguna.
- Server statis dihentikan dan file preview/JavaScript sementara dihapus setelah pemeriksaan.

## Dampak inventaris

Jumlah deklarasi getHeaderActions tetap 188. Jumlah halaman yang memiliki kelompok eksplisit menjadi 10 (sebelumnya 8). Tabel pada audit merekam snapshot sebelum implementasi ini; tiga getActions lama tetap tunggal. Tidak ada penerapan grouping tambahan pada 178 deklarasi lain yang pada audit dipilih tetap langsung/kosong/tunggal.
