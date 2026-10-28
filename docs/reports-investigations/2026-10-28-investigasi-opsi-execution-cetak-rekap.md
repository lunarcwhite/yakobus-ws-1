# Opsi Execution masih tersedia pada cetak rekap project

## Metadata dan ringkasan

- Tanggal audit: 28 Oktober 2026.
- Pemicu: pengguna melihat pilihan Pelaksanaan (Execution) pada filter Fase Budget di `/program-kerja/cetak-rekap` meskipun metrik tersebut telah dihentikan pada Dashboard Anggaran.
- Status: penyebab terverifikasi melalui kode dan riwayat Git; aplikasi belum diubah dalam pemeriksaan ini.
- Cakupan: dropdown cetak rekap, controller, PDF dan Excel; tidak ada audit record/transaksi atau mutasi database.

Opsi ini merupakan sisa implementasi lama yang belum diselaraskan dengan penghentian metrik Execution pada dashboard. Bukan penambahan ulang pada perbaikan modal Monitoring Budget commit `701a9364`. Audit sebelumnya belum menandai ketertinggalan dropdown ini.

## Entitas dan kronologi

Tidak ada ID event/unit khusus yang diperiksa. `git blame` menempatkan baris opsi Execution pada commit `57369b71`, tanggal 10 Juli 2026. `git log -S 'value="execution"'` untuk file dropdown hanya menunjukkan commit penambahan itu; pada riwayat lokal yang diperiksa tidak ditemukan penghapusan lalu penambahan ulang literal tersebut.

Dokumentasi [budget_phase.md](../alur-phase/budget_phase.md) menyatakan metrik Execution tidak dipakai lagi oleh widget dashboard sejak 30 Juli 2026. Helper internal sengaja dipertahankan untuk kompatibilitas. Fase operasional Pelaksanaan beserta tugas/gate menuju LPJ tetap berlaku; penghentian metrik budget tidak menghapus fase operasional tersebut.

Commit `701a9364` memperbaiki modal Monitoring dan menambah ekspor rincian terfilter. Daftar file commit tersebut tidak mencakup dropdown maupun controller/template rekap project lama.

## Akar masalah dan peta hilir

| Kanal | Implementasi yang masih tersisa |
|---|---|
| [Dropdown cetak](../../resources/views/cetak/rekap-program-kerja.blade.php) | `<option value="execution">Pelaksanaan (Execution)</option>` pada filter Fase Budget |
| [Controller rekap](../../app/Http/Controllers/Cetak/CetakProgramKerjaController.php) | Menerima `budget_phase=execution` dan menghitung melalui `getExecutionBudget()` |
| [PDF rekap](../../resources/views/pdf/rekap-program-kerja.blade.php) | Cabang penjelasan penggunaan dana fase Execution masih tersedia |
| [Excel rekap](../../resources/views/excel/rekap-program-kerja.blade.php) | Cabang penjelasan penggunaan dana fase Execution masih tersedia |
| [Kalkulator](../../app/Utils/Budget/BudgetPhaseCalculator.php) | Method/subquery Execution dipertahankan untuk kompatibilitas internal; tidak otomatis menjadi izin menampilkan opsi fase di UI |

Karena itu opsi tetap muncul dari Blade sumber, tanpa perlu mengasumsikan masalah cache browser. Backend juga masih menerima pilihan tersebut, sehingga menghapus opsi HTML saja belum menutup seluruh jalurnya.

## Rekomendasi perbaikan

1. Selaraskan pilihan UI rekap dengan Design, Planning, Preparation dan Reporting.
2. Tetapkan penolakan eksplisit untuk parameter Execution pada rekap HTML/PDF/Excel; jangan diam-diam menggantinya dengan Planning atau Reporting.
3. Bersihkan cabang presentasi Execution yang tidak lagi dapat dipilih, sambil mempertahankan helper internal dan fase operasional sesuai kontrak yang masih berlaku.
4. Tambahkan regresi render dropdown dan request parameter fase pada ketiga format, kemudian jalankan baseline, targeted dan full suite untuk implementasi.

## Verifikasi dan batas klaim

Pemeriksaan yang dilakukan: pencarian seluruh cabang Execution di sumber rekap, `git blame`, `git log -S`, daftar file commit perbaikan sebelumnya, serta pencocokan dengan AGENTS.md dan dokumentasi fase. Tidak ada perubahan runtime, test, query atau data aplikasi. Suite aplikasi tidak dijalankan untuk laporan audit dokumentasi ini; pemeriksaan tautan dan whitespace dilakukan sebelum commit.
