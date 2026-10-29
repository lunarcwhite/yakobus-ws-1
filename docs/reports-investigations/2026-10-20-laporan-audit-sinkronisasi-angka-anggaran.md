# Audit sinkronisasi angka anggaran antar kanal

> Tindak lanjut: pengguna telah meminta perbaikan dan menetapkan keyword, basis Design RKT, presisi tampilan dua desimal, serta total pengajuan sebagai basis honor. Temuan di bawah adalah kondisi saat audit awal; implementasi dan verifikasi terbaru ada di [laporan perbaikan](2026-10-20-perbaikan-sinkronisasi-angka-anggaran.md).

## 1. Metadata

- Tanggal: 20 Oktober 2026 (Asia/Jakarta).
- Pemicu: request pengguna mengenai selisih scorecard, rincian, export, dan menu lain.
- Sumber keluhan: [Catatan Target Sistem WS1, tab rekap isu](https://docs.google.com/document/d/1BaRnWkrlA57ri0Pbw1PbY-CrcV6mZ9y6qsFR0EfoDro/edit?tab=t.7nr8spn6ljek).
- Status: audit statis selesai; reproduksi data historis dan keputusan bisnis masih diperlukan.
- Lingkup: Dashboard Budget, drill-down, chart fase, RKT Project, preview rekap, PDF, Excel.
- Tidak ada perubahan kode aplikasi, data bisnis, atau Google Docs.

## 2. Ringkasan eksekutif

Keluhan memiliki dasar pada perbedaan implementasi yang masih terlihat di kode. Temuan paling konkret adalah aturan Approved Planning yang tidak sama, filter unit rekap yang dapat diganti diam-diam (khususnya Finance), dan format nominal PDF yang berbeda dari scorecard/Excel. Penelusuran hingga seluruh event juga belum disajikan di modal saat ini.

Sebagian infrastruktur sinkronisasi sudah tersedia: scorecard dan badge modal menggunakan BudgetStat, rekap tiga kanal memakai satu viewData, dan tombol export meneruskan isi form. Karena itu tidak tepat menyimpulkan seluruh masalah historis masih terjadi atau semua export mengabaikan filter. Nominal historis dalam dokumen belum direproduksi pada data produksi.

## 3. Entitas dan peta aliran data

Tidak ada ID transaksi, ID event, unit, tahun pelajaran, ataupun kombinasi filter lengkap untuk contoh Rp660.493.992 vs Rp607.947.422. Keduanya adalah angka laporan pengguna, bukan hasil pengukuran audit ini.

| Kanal | Implementasi dan basis |
|---|---|
| Dashboard Budget | [BudgetStatsOverview](../../app/Filament/Widgets/Anggaran/BudgetStatsOverview.php), total kategori melalui BudgetStat |
| Modal | [BudgetScorecardDetailHelper](../../app/Utils/Scorecard/BudgetScorecardDetailHelper.php), badge kategori dan query breakdown terpisah |
| Chart fase | [BudgetPhaseChartWidget](../../app/Filament/Widgets/Anggaran/BudgetPhaseChartWidget.php), subquery per-event melalui BudgetPhaseCalculator |
| Preview/PDF/Excel rekap | [CetakProgramKerjaController](../../app/Http/Controllers/Cetak/CetakProgramKerjaController.php), agregasi per-project melalui BudgetPhaseCalculator dan tambahan honor |
| Excel | [RekapProgramKerjaExport](../../app/Exports/RekapProgramKerjaExport.php), FromView dari viewData controller |
| RKT Project | [ProgramKerjasTable](../../app/Filament/Resources/ProgramKerjas/Tables/ProgramKerjasTable.php), getGrandTotalOwnerUnit, formula q1 × q2 × q3 × harga |

Tabel/model terkait: program_kerja, tanggal_pelaksanaan_kegiatan, tanggal_frekuensi_pelaksanaan_projects, anggaran_program_kerja, update_anggaran_program_kerja, sumber_danas, pengajuan_pencairan_anggarans, rincian_item_pencairan_anggarans, pengajuan_anggaran_diambil, realisasi_anggaran, approval_lpj, pengajuan_honors, cash_ins, dan defisits. Nama model/tabel di bagian ini untuk memetakan pembacaan kode; tidak ada query baru atau perubahan schema.

## 4. Kronologi dan audit trail

- September dan 13 Oktober 2026: dokumen sumber mencatat selisih angka dan masalah export berulang.
- 20 Oktober 2026: pengguna meminta penjelasan, lalu menyetujui audit kode sebelum perbaikan.
- Audit ini membaca kode saat ini; tidak mengakses activity_log atau database produksi. Pelaku, timestamp perubahan data, dan penyebab selisih nominal historis belum dapat ditentukan.
- Temuan historis tidak diperlakukan sebagai otorisasi perubahan rumus, perbaikan data, atau perubahan seluruh modul lain.

## 5. Analisis akar masalah dan batas bukti

### A. Approved Planning memakai dua syarat berbeda — prioritas tinggi

[BudgetStat](../../app/Utils/Budget/BudgetStat.php), sekitar baris 344–372, menghitung planning dalam mode strict hanya bila event memiliki backup sesuai filter sumber dana. Sebaliknya [BudgetPhaseCalculator](../../app/Utils/Budget/BudgetPhaseCalculator.php), getPlanningBudget dan getPlanningBudgetSubquery, juga menerima status project DIAPPROVE_PLH meskipun backup tidak ada.

Skenario pembeda: project sudah disetujui PLH, event memiliki anggaran aktif, tidak ada backup, strict_planning=true. Jalur scorecard menghasilkan nol untuk planning event tersebut, sedangkan rekap/chart dapat menghitung anggaran aktif. Ini perbedaan aturan yang terbukti secara statis; jumlah event produksi yang terdampak belum diketahui. Putuskan bukti sah kelulusan planning sebelum menyatukan implementasinya.

### B. Filter unit Finance dapat diganti pada rekap — prioritas tinggi

Pada awal cetakRekap, daftar organizations lintas unit memasukkan PLH, SUPER_ADMIN, YAYASAN, PENGURUS_YAYASAN, tetapi tidak KEUANGAN. Sebaliknya dashboard dan resolveOrganizationId menganggap KEUANGAN lintas unit. Jika unit yang dipilih tidak ada dalam organizations, controller menggantinya dengan organisasi pertama atau all.

Skenario pembeda: Finance memilih unit di dashboard yang tidak menjadi membership akun, kemudian membuka CTA rekap. Parameter unit dapat berubah ke unit lain/all. Ini perubahan konteks yang terlihat di kode; bukan bukti terjadinya kebocoran data karena QueryUtils masih diterapkan. Otorisasi dan matriks role perlu dipertahankan sambil menolak parameter tidak sah secara eksplisit.

### C. Rincian belum menyediakan rekonsiliasi lengkap sampai transaksi/event

Template [modal](../../resources/views/filament/widgets/anggaran/budget-scorecard-detail-modal.blade.php) menampilkan summary, unit, dan kategori, tetapi tidak mengonsumsi payload items. Jadi pengguna belum bisa menelusuri seluruh transaksi pembentuk total langsung dari modal.

Payload items di helper juga belum layak langsung dianggap rincian rekonsiliasi:

- Preparation mengambil hanya 10 pengajuan terbaru, selalu berstatus DIAPPROVE_FINANCE, nominal total_pencairan penuh.
- Kalkulator preparation justru menghitung komponen anggaran sesuai sumber dana; untuk Cash nilainya dikalikan proporsi pengambilan dana. Honor ditambahkan melalui jalur tersendiri.
- Reporting items juga dibatasi 10 dan selalu memfilter approval LPJ, meskipun approved_reporting dimatikan pada total.

Contoh konseptual, bukan transaksi produksi: pengajuan Cash Rp10 juta baru diambil Rp3 juta. Kontribusi non-honor dalam total adalah Rp3 juta, sedangkan payload transaksi menampilkan Rp10 juta. Jangan merender payload ini lalu menjumlahkannya sebagai pembuktian total. Detail harus menampilkan kontribusi terfilter, nominal pengajuan, dana diambil, honor, dan cakupan status secara eksplisit; sediakan seluruh baris atau pagination beserta total seluruh hasil.

### D. Budget Project dan kolom sumber dana memiliki cakupan berbeda

Pada controller sekitar baris 129–176, custom_total_budget mengikuti sumber dana aktif. custom_val_spp selalu menghitung non-BOS dan custom_val_bos selalu menghitung BOS untuk project yang masuk. Akibatnya saat Hanya SPP, Budget Project tidak harus sama dengan SPP + BOS, sementara BOS masih dapat ditampilkan sebagai informasi pembanding.

Perubahan filter juga dapat mengubah daftar project (only_budgeted), sehingga total kolom pembanding dapat ikut berubah. Ini menjelaskan mekanisme yang memungkinkan keluhan, tetapi belum membuktikan selisih historis spesifik. Definisikan apakah kolom pembanding tetap ditampilkan atau seluruh kolom wajib mengikuti filter.

Istilah SPP juga kurang ketat: applyBosFilter mengecualikan BOS dan menerima sumber null maupun sumber non-BOS lain, bukan hanya slug spp. Label perlu sesuai kontrak sumber dana yang disepakati.

### E. Total Budget di RKT bukan metrik fase yang sama

Deskripsi ProgramKerjasTable sekitar baris 142–168 memanggil getGrandTotalOwnerUnit hanya dengan organization_id. Jalur ini mengecualikan BOS/investasi, memakai anggaran aktif dan formula q1 × q2 × q3 × harga; tidak mengikuti filter tabel atau status PLH default dashboard. Dashboard fase menghitung total_budget_line dan snapshot desain.

Cache label total RKT memuat unit dan versi project, tanpa ID tahun pelajaran/peran/pengguna eksplisit di pemanggilan tersebut. Perlu uji pergantian konteks sebelum menyatakan cache menyebabkan selisih nyata.

Perbedaan angka antar menu belum otomatis salah hitung: definisinya memang berbeda di kode. Tentukan apakah label harus diperjelas atau metrik disamakan. Jangan memaksa total aktif menjadi desain tanpa keputusan bisnis.

### F. Presisi tampilan berbeda — terbukti secara statis

[FormatAngkaJadiMataUang](../../app/Utils/Formater/FormatAngkaJadiMataUang.php) mempertahankan hingga lima desimal secara default. PDF rekap menggunakan number_format(..., 0), sedangkan Excel mengeluarkan nilai mentah. Dengan nominal berpecahan, kanal-kanal ini dapat memperlihatkan angka berbeda.

Migration [28 September 2026](../../database/migrations/2026_09_28_121500_update_monetary_columns_to_decimal_18_5.php) mengubah kolom moneter termasuk total_budget_line ke decimal(18,5). Audit ini tidak mengasumsikan schema produksi sudah menjalankan migration. Desimal panjang bukan otomatis bukti floating-point error; kontrak presisi dan pembulatan harus ditetapkan, termasuk pembulatan per baris versus setelah penjumlahan.

### G. Export sudah memiliki propagasi filter, tetapi uji file fisik belum dibuktikan

Preview [rekap](../../resources/views/cetak/rekap-program-kerja.blade.php) sekitar baris 843–860 membuat URL PDF/Excel dari FormData filterForm. Fase dan filter lain pada form diteruskan, serta strict_planning/approved_preparation/approved_reporting dipertahankan lewat hidden inputs. Controller menggunakan viewData yang sama untuk preview, PDF, dan Excel.

Test ScorecardDashboardAnggaranSyncAuditTest mencakup badge modal, nilai viewData controller, honor ekskur lintas unit, dan simulated_org_id. Walaupun nama test menyebut widgets/chart/exports, isi test tidak membuktikan hasil file XLSX/PDF fisik dan perilaku tombol browser. Skenario strict planning tanpa snapshot, Finance lintas unit, toggle approval nondefault, serta pecahan perlu pengujian khusus.

Subtotal project juga tidak selalu sama dengan total preparation/reporting: honor terpusat non-event ditambahkan terpisah. Bandingkan total akhir dengan total akhir, bukan subtotal project dengan scorecard yang memasukkan honor terpusat.

## 6. Solusi dan tindakan perbaikan yang direkomendasikan

1. Tetapkan definisi fase planning; selaraskan syarat strict di BudgetStat, calculator, chart, modal, dan rekap.
2. Samakan pilihan unit berdasarkan role dan tolak konteks tidak sah tanpa menggantinya dengan unit pertama.
3. Buat rincian seluruh kontribusi event/transaksi yang dapat dijumlah ulang, termasuk honor terpusat; pastikan filter nominal/status sama dengan total.
4. Jelaskan Budget Project sebagai total sesuai filter atau sepakati total seluruh sumber. Jelaskan non-BOS/null dan honor tambahan.
5. Tetapkan kontrak presisi; samakan format scorecard, PDF, Excel, serta kebijakan total baris.
6. Uji matriks fase × sumber dana × role/unit × approval × tahun pelajaran, termasuk Cash parsial, tanpa snapshot, campuran BOS/SPP, honor non-event, dan pecahan.
7. Verifikasi file XLSX/PDF nyata dan penelusuran tautan sesuai fase sebelum menutup keluhan. Tidak ada script perbaikan data yang disiapkan karena belum ada bukti record salah.

Rumus saat ini: preparation = pencairan operasional (Cash sesuai proporsi pengambilan) + honor terkait; reporting = realisasi LPJ + honor sesuai jalur; dana keluar bersih = max(0, preparation − Cash In + Defisit); sisa = max(0, planning − dana keluar bersih). Serapan utama memakai preparation/planning, sedangkan dokumen sumber pernah meminta LPJ/planning. Perbedaan definisi ini menunggu keputusan bisnis.

## 7. Verifikasi dan keterbatasan

- Pembacaan kode dan migration bersifat statis; tidak ada pembuktian data produksi atau forensik activity_log.
- Perintah diagnostik: `php artisan test tests/Feature/Scorecard/ScorecardDashboardAnggaranSyncAuditTest.php`. Percobaan dalam sandbox menghasilkan exit code 1: `Cannot open bootstrap script "D:\Gawe\Yakobus web apps\yakobus-workspace-one\vendor/autoload.php"`. Pemeriksaan lanjutan membuktikan file tersedia, tetapi PHP melaporkan `is_readable=false` dalam sandbox; pesan awal bukan bukti dependency hilang.
- Setelah pengguna menyalakan servis PHP, perintah yang sama dijalankan di luar sandbox dengan persetujuan: exit code 0, **3 test PASS, 41 assertions**, durasi 23,92 detik. Skenario yang lulus: agregasi dasar/modal/viewData rekap, honor ekskur dengan bentrok transport lintas unit, dan simulated_org_id. Tidak ada perubahan kode aplikasi/test atau pemasangan dependency. Hasil ini tidak membuktikan seluruh temuan statis ataupun selisih historis telah terselesaikan.
- Full suite tidak dijalankan untuk laporan dokumentasi ini; tidak ada perubahan perilaku aplikasi/test.
- Tidak ada klaim semua keluhan selesai, seluruh test lulus, atau PDF/Excel sudah diverifikasi fisik.
- Pemeriksaan dokumentasi: review isi dilakukan, seluruh tautan lokal laporan tersedia, dan git diff --check lulus. Contoh skenario pembeda dalam temuan A–F belum direproduksi dengan test khusus pada sesi ini; hasil test yang tersedia dibatasi sebagaimana dicatat di atas.
