# Investigasi periode Budget Overview

- Tanggal: 5 November 2026.
- Pemicu: Preparation April Rp936.400 pada Dashboard Anggaran; pengguna menyetujui pemisahan bulan dan tahun.
- Modul: Dashboard Anggaran, grafik bulanan dan rincian Reporting scorecard.
- Status: selesai; baseline, targeted dan full suite lulus. Batas verifikasi visual dijelaskan di bawah.

## Ringkasan

Grafik mengelompokkan fase hanya berdasarkan nama bulan, sehingga April/Mei/Juni 2026 bercampur dengan bulan yang sama pada 2027. Urutan Juli–Juni menimbulkan kesan seluruh April–Juni berasal dari akhir tahun pelajaran 2026/2027. Filter tahun pelajaran sebenarnya mengikuti project; tanggal kegiatan tidak selalu berada dalam Juli 2026–Juni 2027.

Perbaikan mempertahankan seluruh nominal dan tanggal asli, memisahkan bulan–tahun serta mengurutkan kronologis. Kegiatan sebelum/sesudah periode tahun pelajaran diberi tanda `*`. Tahun pengajuan honor yang kosong ditampilkan eksplisit sebagai `tahun belum diisi`; tidak diasumsikan mengikuti tahun event atau tahun sekarang.

## Entitas dan bukti lokal

Pembacaan database lokal `db_prod_30_okt` menemukan:

| Entitas | Identitas / nilai |
|---|---|
| Tahun pelajaran | ID 1, 2026/2027 |
| Project | ID 128, LAYANAN RAWAT INAP, unit HR |
| Event | ID 149, LAYANAN RAWAT INAP, mulai 1 April 2026 |
| Frekuensi | ID 18779, 1 April 2026 |
| Pencairan | ID 186, Transfer Langsung, Rp936.400 |
| Item pencairan | ID 402, anggaran ID 562, Rp936.400 |
| Planning event | Rp77.900.000 |

Preparation April berasal seluruhnya dari event 149, bukan honor. Pembagian proporsional pada dua baris kategori adalah Rp335.373,04236200254 dan Rp601.026,9576379975; jumlah Rp936.400.

Contoh campuran tahun pada Planning: Pembuatan Materi Promosi PPDB tanggal 4 Mei 2026 versus Seminar Prosiding tanggal 3 Mei 2027; Pembuatan Gift Set & Plakat Yayasan tanggal 1 Juni 2026 versus Graduation TK B tanggal 11 Juni 2027.

Total Planning lokal Rp5.193.834.940 berbeda Rp1.370.000 dari judul screenshot Rp5.192.464.940. Karena konteks seluruh filter/snapshot tidak identik, laporan tidak mengklaim mereproduksi total screenshot. Nominal Preparation April cocok persis.

## Kronologi dan batas audit trail

- Event 149 dibuat 3 Maret 2026; tanggal kegiatan tersimpan 1 April 2026.
- Project memiliki rentang 1 April 2026–31 Maret 2027, tetapi terdaftar pada TA 2026/2027.
- Pengajuan pencairan dibuat 1 September 2026 pukul 08:23:11 dan disetujui pukul 08:39:21.
- Keterangan pengajuan menyebut sudah dibayar 26 Agustus 2026. Ini keterangan tersimpan, bukan verifikasi mutasi bank atau bukti tanggal pembayaran Finance.
- Pelaku dan riwayat mutasi activity log belum diperiksa; timestamp record tidak membuktikan siapa yang mengubah tanggal. Tidak dilakukan koreksi data.

## Akar masalah dan perubahan

1. [BudgetStat](../../app/Utils/Budget/BudgetStat.php) sebelumnya memakai `groupBy('month_name')`. Setiap sumber kini membawa `year_num`; pengelompokan bulanan memakai pasangan tahun dan bulan.
2. Event aktif dan snapshot Design memakai tahun tanggal mulai kegiatan. Pencairan Preparation tetap ditempatkan pada bulan kegiatan, bukan bulan pengajuan/pembayaran.
3. Honor event, ekskur, Bina Prestasi dan Pendalaman Materi memakai tahun serta bulan administrasi pengajuan. Bulan yang sama pada tahun berbeda tidak digabung lebih awal.
4. [AnggaranPerBulanChart](../../app/Filament/Widgets/Anggaran/AnggaranPerBulanChart.php) menampilkan label bertahun, tanda `*` di luar periode Juli–Juni tahun pelajaran terpilih, serta penjelasan bahwa grafik bukan arus kas bulanan.
5. [ScorecardDetailHelper](../../app/Utils/Scorecard/ScorecardDetailHelper.php) menandai bulan berjalan berdasarkan bulan sekaligus tahun.

Kolom fisik diperiksa melalui migration tanggal kegiatan (pembuatan, perubahan datetime, penghapusan dan penambahan ulang pada 12 Februari 2026) dan migration `2026_07_07_142255_add_tahun_to_pengajuan_honors_table.php` yang menambahkan tahun nullable. Tidak ada perubahan schema, filter SQL, ACL atau data produksi.

## Hulu dan hilir

- Filter dashboard → BudgetChartWidget → BudgetStat → series/kategori/sumbu/tooltip bulanan: tahun dipertahankan, nominal tidak dibuang.
- Grafik kategori, scorecard, modal, rekap web/PDF/Excel: nominal fase tetap memakai sumber dan filter yang sama. Metadata tahun tambahan tidak menjadi filter record atau filter keluaran resmi.
- Konsumen bulanan lain yang ditemukan adalah rincian Reporting scorecard; label kini bertahun dan penanda bulan berjalan disesuaikan.
- Sumber honor non-event pada modal tetap mengikuti pengelompokan sumber bulanan yang sudah berlaku; perubahan ini tidak mengubah kontrak rekap honor.
- Ekspor CSV event tanpa sumber dana pada halaman dashboard tidak memakai agregasi bulanan ini.
- Tidak ada endpoint/API baru atau perubahan otorisasi.

## Verifikasi

- Baseline `php artisan test tests/Feature/Scorecard/ScorecardDashboardAnggaranSyncAuditTest.php --compact`: 47 PASS, 542 assertion.
- [BudgetMonthlyCalendarPeriodTest](../../tests/Feature/Scorecard/BudgetMonthlyCalendarPeriodTest.php): test tanggal 2026/2027 pada TA yang sama, nominal Rp936.400 tetap April 2026 meski pengajuan September, label dan series widget Livewire asli, penanda di luar TA, penanda bulan berjalan, tahun honor event/ekskur/terpusat serta tahun kosong. Total bulanan dibanding kategori dan rekap; XLSX dibuka kembali dan respons PDF dihasilkan.
- Artefak regresi: `storage/framework/testing/budget-monthly-period/planning.xlsx` dan `planning.pdf`.
- Targeted `php artisan test tests/Feature/Scorecard/BudgetMonthlyCalendarPeriodTest.php tests/Feature/Scorecard/ScorecardDashboardAnggaranSyncAuditTest.php tests/Unit/Scorecard --compact`: 87 PASS, 885 assertion. Log: `storage/framework/testing/budget-monthly-targeted.log`.
- Full suite `php artisan test --parallel --processes=8 --compact`: **2.159 PASS, 14.242 assertion, 0 failure/error**, exit 0; durasi 502,48 detik. Log: `storage/framework/testing/budget-monthly-full-parallel.log`.
- Full suite serial sebelumnya dihentikan setelah lebih dari 800 penanda lulus tanpa failure/error; proses tetap aktif tetapi lambat. Pengulangan memakai delapan proses sesuai pola verifikasi terdahulu repository. Hasil serial parsial bukan bukti seluruh suite lulus; hasil lengkap di atas menjadi dasar verifikasi.
- PHP lint dan `git diff --check` lulus saat implementasi. Runner sandbox sempat gagal membuka `vendor/autoload.php` meskipun file tersedia; targeted berhasil setelah dijalankan di luar sandbox dengan persetujuan, dan full suite memakai jalur yang sama.
- Tampilan browser terautentikasi dan inspeksi visual PDF belum dilakukan; pengujian menggunakan fixture Livewire dan file keluaran. Layout cetak tidak diubah.

## Tindak lanjut data

Tinjau event di luar periode TA bersama pemilik kegiatan. Kegiatan persiapan awal dapat sah; jangan mengubah tahunnya atau menghapus anggarannya secara otomatis. Bila perlu analisis arus kas, gunakan grafik terpisah berbasis tanggal pengambilan/pembayaran dengan definisi honor yang disepakati.
