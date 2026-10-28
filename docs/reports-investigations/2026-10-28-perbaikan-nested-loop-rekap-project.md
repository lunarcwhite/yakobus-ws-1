# Pembaruan nested loop tabel Project pada Cetak Rekap

- Tanggal: 28 Oktober 2026.
- Pemicu: pengguna mengharapkan rincian langsung di bawah baris Project dalam tabel yang sama.
- Modul: `/program-kerja/cetak-rekap`, HTML, PDF, dan Excel.
- Status: selesai; baseline, targeted dan full suite lulus; HTML/PDF/Excel diverifikasi dengan batas inspeksi browser manual di bawah.

## Ringkasan

Implementasi sebelumnya menambahkan tabel rincian terpisah sesudah ringkasan. Nominalnya konsisten, tetapi susunannya tidak sesuai permintaan pengguna. Rincian kini memakai nested loop Project → Event → Tanggal Frekuensi pada tabel Project yang sudah ada. Identitas, nominal dan link Project tetap dipertahankan.

Level Project mempertahankan ringkasan. Level Event menambahkan baris Event tepat setelah induk Project. Level Tanggal Frekuensi menambahkan subtotal frekuensi/cakupan dan referensi transaksi di bawah Event. Design/Planning tetap berhenti pada RAB Event karena nominal tidak boleh dibagi atau dikalikan dengan jadwal.

## Entitas dan cakupan

Perubahan hanya pada presentasi dan pemformatan workbook; controller, service kalkulasi, query bisnis, approval dan otorisasi tidak diubah. Sumber tetap `ProgramKerja`, event, frekuensi, pencairan, realisasi LPJ serta pengajuan honor melalui `RekapBudgetDetails`.

Contoh nyata: Project **#347**, Event **#706** (**7 KAIH: Pemberian Makan Gizi Seimbang**), unit **#1 / TK**, tahun aktif 2026/2027. Reporting approved menampilkan Project/Event/Frekuensi **Rp 1.085.500**; transaksi realisasi **#339 Rp 198.000**, **#340 Rp 787.500**, **#341 Rp 100.000** pada frekuensi **#35966 / 31 Agustus 2026**. Preparation **Rp 3.937.500**, terbagi ke frekuensi #35966, #35967, #35968 sebesar Rp 1.277.500, Rp 1.260.000, Rp 1.400.000.

## Kronologi dan aktivitas

1. Pengguna mengoreksi pilihan presentasi berupa tabel tambahan.
2. Baseline dijalankan sebelum perubahan: 69 test / 420 assertion lulus.
3. Partial baris anak disisipkan dalam loop Project pada seluruh keluaran; tabel rincian terpisah dihapus.
4. Tes DOM, file Excel dan render PDF memeriksa posisi anak, jumlah kolom, nominal serta konteks lintas halaman.

Audit lokal menggunakan transaksi MySQL `READ ONLY`, cache/session array dan rollback pada blok `finally`. Tidak ada mutasi data bisnis atau perbaikan record; audit aktivitas pengguna tidak dibutuhkan untuk perubahan presentasi ini. Artefak pemeriksaan berada di folder ignored `storage/framework/testing/rekap-nested-proof/`.

## Akar masalah

Persetujuan pengguna sebelumnya ditafsirkan sebagai penambahan tingkat rincian yang boleh disajikan terpisah. Padahal yang diharapkan adalah pengembangan tabel Project menjadi tabel hierarkis. Tidak ada kendala teknis pada kalkulasi yang mengharuskan tabel terpisah.

## Perbaikan

- [Partial baris anak](../../resources/views/budget/rekap-project-detail-rows.blade.php) dipakai bersama oleh [HTML](../../resources/views/cetak/rekap-program-kerja.blade.php), [PDF](../../resources/views/pdf/rekap-program-kerja.blade.php), dan [sheet utama Excel](../../resources/views/excel/rekap-program-kerja.blade.php). Baris anak mempunyai sembilan kolom efektif yang sejajar dengan induk; colspan footer/empty state HTML yang sebelumnya masih sepuluh dikoreksi menjadi sembilan.
- [Partial pengantar](../../resources/views/budget/rekap-hierarchy.blade.php) hanya berisi penjelasan dan CSS ter-scope; tidak lagi merender tabel rincian tambahan. Indentasi, pembungkusan teks, warna browser terang/gelap dan gaya PDF eksplisit membedakan tingkat.
- Nominal anak sejajar kolom Budget Project. Pembagian BOS/non-BOS tetap tersedia pada induk; sel sumber anak tidak diisi angka perkiraan. Status transaksi tampil di area tiga kolom metadata sebelah kanan.
- Honor tanpa frekuensi dan honor bulanan tetap mengikuti cakupan sumber pada Event. Honor ekskur tetap di bawah Project; [honor terpusat](../../resources/views/budget/rekap-central-detail-rows.blade.php) tampil setelah ringkasan honor terpusat, di luar seluruh Project dalam tabel yang sama.
- Footer memakai agregat sumber yang sudah ada. Baris Project/Event/Frekuensi adalah subtotal, bukan transaksi tambahan.
- [Export utama](../../app/Exports/RekapProgramKerjaExport.php) memberi indentasi dan outline Excel dengan induk di atas baris anak. Nama sheet **Ringkasan Project** tetap dipertahankan. Sheet kedua **Rincian Event/Frekuensi** tetap menyediakan baris nominal dasar tanpa subtotal antara, agar pengguna dapat menjumlahkannya.
- [Dokumentasi fase](../alur-phase/budget_phase.md) diselaraskan. Tidak ada endpoint, resource atau state machine baru. Partial dan exporter utama hanya digunakan pada rantai Cetak Rekap yang ditelusuri.

## Verifikasi

### Pengujian otomatis

- Baseline: `php artisan test tests/Feature/Cetak/RekapBudgetDetailsTest.php tests/Feature/Cetak/RekapBudgetSummaryTest.php --compact` — **69 PASS, 420 assertion**.
- Targeted: `php artisan test tests/Feature/Cetak/RekapBudgetDetailsTest.php tests/Feature/Cetak/RekapBudgetSummaryTest.php tests/Feature/Cetak/CetakProgramKerjaTest.php tests/Feature/Security/UrlAntiIdorAccessTest.php --compact` — **112 PASS, 804 assertion**.
- Pemeriksaan akhir outline Excel setelah menetapkan induk di atas anak: `php artisan test tests/Feature/Cetak/RekapBudgetDetailsTest.php --filter="main Excel" --compact` — **2 PASS, 21 assertion**.
- Full suite: `php artisan test --parallel --processes=4 --compact` — **1.886 PASS, 11.280 assertion, 0 failure/error**, 334,41 detik. Log final `storage/framework/testing/rekap-nested-full-final.log`; run pendahuluan dihentikan untuk menyelesaikan pengaturan outline Excel dan tidak dipakai sebagai bukti lulus.

Kasus baru memeriksa dua Project untuk memastikan rincian tidak ditumpuk sesudah semua Project, satu tabel pada HTML/PDF, urutan Event dan frekuensi yang benar, sembilan kolom efektif, batas kedalaman level Project/Event/Frekuensi, nomor sel Excel numerik, outline/posisi induk dan subtotal yang tetap sama. Tes existing mencakup seluruh fase/sumber/approval, invalid level, unit tidak berizin, tahun historis dan sumber honor di luar frekuensi.

### Data nyata dan keluaran fisik

Seluruh delapan kombinasi berikut cocok dengan level Project; semua baris anak HTML juga ditemukan sebagai baris outline numerik dalam workbook.

| Fase | Level Event dan Frekuensi, unit #1 | Hasil |
| --- | ---: | --- |
| Design | Rp 135.025.000 | Identik di kedua tingkat dan total transaksi/agregat dasar Excel |
| Planning | Rp 140.385.000 | Identik di kedua tingkat dan total transaksi/agregat dasar Excel |
| Preparation | Rp 35.132.500 | Identik di kedua tingkat dan total transaksi/agregat dasar Excel |
| Reporting | Rp 17.197.596 | Identik di kedua tingkat dan total transaksi/agregat dasar Excel |

Delapan workbook dibuka kembali dengan PhpSpreadsheet; binder direset ke default sebelum pembacaan karena binder sheet teks bersifat global pada proses. Kolom D baris anak serta H transaksi dasar numerik dan jumlah transaksi dasar cocok dengan total fase. Bukti matriks: [JSON](2026-10-28-bukti-nested-loop-rekap.json).

PDF fisik unit #1: Preparation/Frekuensi 12 halaman, Reporting/Event 6 halaman, Reporting/Frekuensi 13 halaman. Raster halaman pertama Preparation dan dua halaman awal Reporting diperiksa: Project → Event → frekuensi berurutan; nama, referensi, nominal dan status tidak bertumpuk; header kolom berulang pada halaman lanjutan. Poppler memperingatkan font display Symbol/ArialUnicode tidak tersedia, tetapi teks/angka yang diperiksa terbaca.

Browser localhost dapat diakses tetapi dialihkan ke login pada sesi browser agen, sehingga inspeksi visual HTML setelah login, tema gelap dan layar sempit belum terverifikasi manual. Render HTML asli melalui controller serta struktur DOM telah diuji; tidak ada bypass autentikasi atau perubahan preferensi pengguna.
