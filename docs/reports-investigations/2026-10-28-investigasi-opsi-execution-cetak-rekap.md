# Audit dan perbaikan opsi Execution pada cetak rekap project

## Metadata dan ringkasan

- Tanggal audit: 28 Oktober 2026.
- Pemicu: pengguna melihat pilihan Pelaksanaan (Execution) pada filter Fase Budget di `/program-kerja/cetak-rekap` meskipun metrik tersebut telah dihentikan pada Dashboard Anggaran.
- Status: perbaikan selesai; baseline, targeted test dan full suite lulus.
- Cakupan: dropdown cetak rekap, controller, PDF dan Excel; tidak ada audit record/transaksi atau mutasi database.

Opsi ini merupakan sisa implementasi lama yang belum diselaraskan dengan penghentian metrik Execution pada dashboard. Bukan penambahan ulang pada perbaikan modal Monitoring Budget commit `701a9364`. Audit sebelumnya belum menandai ketertinggalan dropdown ini.

## Entitas dan kronologi

Tidak ada ID event/unit khusus yang diperiksa. `git blame` menempatkan baris opsi Execution pada commit `57369b71`, tanggal 10 Juli 2026. `git log -S 'value="execution"'` untuk file dropdown hanya menunjukkan commit penambahan itu; pada riwayat lokal yang diperiksa tidak ditemukan penghapusan lalu penambahan ulang literal tersebut.

Dokumentasi [budget_phase.md](../alur-phase/budget_phase.md) menyatakan metrik Execution tidak dipakai lagi oleh widget dashboard sejak 30 Juli 2026. Helper internal sengaja dipertahankan untuk kompatibilitas. Fase operasional Pelaksanaan beserta tugas/gate menuju LPJ tetap berlaku; penghentian metrik budget tidak menghapus fase operasional tersebut.

Commit `701a9364` memperbaiki modal Monitoring dan menambah ekspor rincian terfilter. Daftar file commit tersebut tidak mencakup dropdown maupun controller/template rekap project lama.

## Akar masalah dan peta hilir sebelum perbaikan

| Kanal | Implementasi yang ditemukan pada audit awal |
|---|---|
| [Dropdown cetak](../../resources/views/cetak/rekap-program-kerja.blade.php) | `<option value="execution">Pelaksanaan (Execution)</option>` pada filter Fase Budget |
| [Controller rekap](../../app/Http/Controllers/Cetak/CetakProgramKerjaController.php) | Menerima `budget_phase=execution` dan menghitung melalui `getExecutionBudget()` |
| [PDF rekap](../../resources/views/pdf/rekap-program-kerja.blade.php) | Cabang penjelasan penggunaan dana fase Execution masih tersedia |
| [Excel rekap](../../resources/views/excel/rekap-program-kerja.blade.php) | Cabang penjelasan penggunaan dana fase Execution masih tersedia |
| [Kalkulator](../../app/Utils/Budget/BudgetPhaseCalculator.php) | Method/subquery Execution dipertahankan untuk kompatibilitas internal; tidak otomatis menjadi izin menampilkan opsi fase di UI |

Karena itu opsi tetap muncul dari Blade sumber, tanpa perlu mengasumsikan masalah cache browser. Backend juga masih menerima pilihan tersebut, sehingga menghapus opsi HTML saja belum menutup seluruh jalurnya.

## Rekomendasi perbaikan dari audit awal

1. Selaraskan pilihan UI rekap dengan Design, Planning, Preparation dan Reporting.
2. Tetapkan penolakan eksplisit untuk parameter Execution pada rekap HTML/PDF/Excel; jangan diam-diam menggantinya dengan Planning atau Reporting.
3. Bersihkan cabang presentasi Execution yang tidak lagi dapat dipilih, sambil mempertahankan helper internal dan fase operasional sesuai kontrak yang masih berlaku.
4. Tambahkan regresi render dropdown dan request parameter fase pada ketiga format, kemudian jalankan baseline, targeted dan full suite untuk implementasi.

## Verifikasi dan batas klaim

Pemeriksaan audit awal: pencarian seluruh cabang Execution di sumber rekap, `git blame`, `git log -S`, daftar file commit perbaikan sebelumnya, serta pencocokan dengan AGENTS.md dan dokumentasi fase. Audit awal tidak mengubah aplikasi dan disimpan dalam commit dokumentasi `8a41784b`.

## Implementasi perbaikan setelah persetujuan pengguna

- Opsi Execution dihapus dari dropdown pada Blade cetak.
- Controller menerima empat fase didukung beserta alias lama `realisasi` dan `all`; parameter Execution, fase tidak dikenal atau tipe parameter tidak valid ditolak dengan HTTP 422 dan penjelasan eksplisit. Default Planning untuk request tanpa parameter fase tetap berlaku.
- Cabang perhitungan `getExecutionBudget()` di controller rekap dihapus; cabang penjelasan Execution pada PDF dan Excel juga dihapus. Query dan perhitungan empat fase lain tidak diubah.
- Helper/metode Execution di kalkulator, agregasi internal BudgetStat, model PenggunaanAnggaran dan fase operasional Pelaksanaan tidak dihapus.
- Hulu: pilihan formulir hanya empat fase. Tengah: validasi whitelist sebelum kalkulasi rekap. Hilir: HTML/PDF/XLSX melalui controller yang sama, sehingga URL lama atau parameter manual tidak dapat melewati penghapusan opsi UI.
- Regresi: DOM dropdown diperiksa langsung; penolakan diuji pada HTML/PDF/Excel termasuk klien JSON; enam fase/alias sah diuji pada preview, PDF nyata dan workbook Excel nyata. Pengujian sinkronisasi scorecard/rekap juga dijalankan.
- Tidak ada endpoint, service, query SQL, migration atau mutasi data baru. Template hanya menghapus opsi/cabang fase yang dihentikan; styling/layout fase lain dipertahankan.

### Pemakai lain yang ditemukan saat perbaikan

Pencarian menyeluruh menemukan jalur **Cetak Rekap Project Investasi** yang terpisah: [controller investasi](../../app/Http/Controllers/Cetak/CetakProgramKerjaInvestasi.php) masih memanggil `getExecutionBudget()`, dan [dropdown rekap investasi](../../resources/views/cetak/rekap-program-kerja-investasi.blade.php) masih menawarkan Execution. Halaman itu bukan konsumen controller rekap project utama yang diminta pengguna, sehingga belum diubah pada perbaikan ini. Temuan sudah dilaporkan kepada pengguna; keberadaannya juga menjadi alasan konkret untuk mempertahankan helper Execution, bukan menghapusnya secara global.

### Hasil pengujian perbaikan

- Baseline: `php artisan test tests/Feature/Cetak/CetakProgramKerjaTest.php --compact` — **10 passed / 65 assertions**.
- Targeted: `php artisan test tests/Feature/Cetak/CetakProgramKerjaTest.php tests/Feature/Scorecard/ScorecardDashboardAnggaranSyncAuditTest.php --compact` — **72 passed / 683 assertions**. Tidak ada kegagalan/error. Mencakup sembilan kombinasi parameter tidak sah/format keluaran dan enam fase/alias sah pada HTML, PDF dan Excel nyata.
- Full suite: `php artisan test --compact` — **1.804 passed / 10.761 assertions**, exit code 0, 0 failure/error; durasi **1.723,94 detik**. Kode aplikasi/test tidak diubah selama run final, diverifikasi melalui manifest hash sebelum staging.
- Pemeriksaan sintaks PHP, `git diff --check` dan tautan dokumentasi lulus. Dropdown diperiksa dari DOM HTML response; PDF dan Excel dieksekusi nyata dalam test. Tidak ada klaim pemeriksaan interaksi browser manual pada sesi ini.
