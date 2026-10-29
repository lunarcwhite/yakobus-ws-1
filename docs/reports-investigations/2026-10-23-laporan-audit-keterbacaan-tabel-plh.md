# Audit keterbacaan tabel PLH

## Metadata dan ringkasan

- Tanggal: 23 Oktober 2026.
- Pemicu: pengguna meminta melewati PIC_LINIMASA dan mengaudit PLH dahulu.
- Status: audit kode selesai; belum ada implementasi perubahan aplikasi.
- Cakupan: permission PLH lokal, navigasi/resource, tabel induk/detail dan dashboard yang relevan.
- Metode: pembacaan permission database secara read-only dan inspeksi kode. Tidak memakai sesi login PLH atau pengukuran browser.

Banyak tabel PLH telah memperoleh konfigurasi bersama dari tahap [KEUANGAN](2026-10-22-perbaikan-keterbacaan-tabel-keuangan.md), [PIC](2026-10-23-perbaikan-keterbacaan-tabel-pic.md), [PIC_EVENT](2026-10-23-perbaikan-keterbacaan-tabel-pic-event.md) dan [KEPALA_UNIT](2026-10-23-perbaikan-keterbacaan-tabel-kepala-unit.md). Audit menemukan **15 titik yang belum memakai standar keterbacaan terpusat**: enam konfigurasi Filament, delapan tabel Blade bersyarat pada modal scorecard, serta satu halaman Filament yang aksesnya bersyarat.

Jumlah tersebut bukan 15 menu langsung dan bukan bukti bahwa semuanya terlalu lebar. Risiko paling jelas ialah header modal scorecard yang dipaksa `nowrap`, disusul banyaknya kolom utama pada master organisasi dan MPP. Tabel dua/tiga kolom lebih rendah prioritasnya. Tidak ada perubahan query, role, handler, kolom atau CSS dalam audit ini.

## Data, entitas dan pemetaan akses

Role `PLH` di database lokal memiliki **123 permission**. Pembacaan dilakukan melalui relasi permission role, tanpa mengambil atau mengubah transaksi/record bisnis.

- `ApprovalProgramKerjaUnit` dipetakan ke [ApprovalProgramKerjaPLHResource](../../app/Filament/Resources/ApprovalProgramKerjaPLHS/ApprovalProgramKerjaPLHResource.php), dengan label Unit/Division Projects Approval. Nama permission tidak diperlakukan sebagai nama menu.
- Permission `RevisiProgramKerja` tidak otomatis menampilkan resource approval kepala unit: [ApprovalProgramKerjaResource](../../app/Filament/Resources/ApprovalProgramKerjas/ApprovalProgramKerjaResource.php) membatasi navigasinya ke KEPALA_UNIT/SUPER_ADMIN.
- Resource LinimasaProgramKerja, RealisasiAnggaran dan PengajuanAnggaranDiambil tidak menyediakan halaman daftar mandiri; jalurnya ditelusuri ke tabel detail terkait.
- [PengembanganProject](../../app/Filament/Pages/ProgramKerja/PengembanganProject.php) memiliki pemeriksaan `canAccess()` berdasarkan relasi organisasi pengguna dan PIC. Permission halaman saja tidak menjamin akses; HR atau kondisi organisasi kosong pada logika saat ini memengaruhi hasil. Audit tidak mengubah atau mengesahkan aturan akses tersebut.
- Project Recycle Bin tidak memiliki permission halaman pada role lokal ini. Purchasing Project membatasi navigasi ke PURCHASING/SUPER_ADMIN. Keduanya tidak dimasukkan sebagai menu PLH dalam hitungan kandidat.

Tabel Program Kerja/investasi, anggaran, proposal, pencairan/pengambilan dana, Group Cek, penerimaan/Cash In, fee/honor/master fee, Kelas, penjadwalan, Approval LPJ/Event/Project Report serta Monitoring telah menggunakan perbaikan bersama yang relevan. Kesamaan konfigurasi tersebut belum membuktikan seluruh closure/handler telah diuji ulang khusus PLH. Tabel Relation Manager project/event dan rincian budget tetap mengikuti cakupan serta batas laporan sebelumnya.

## Inventaris kandidat dan akar penyebab

| Prioritas | Titik | Bukti dan kebutuhan |
|---|---|---|
| Tinggi | [ApprovalProgramKerjaPLHSTable](../../app/Filament/Resources/ApprovalProgramKerjaPLHS/Tables/ApprovalProgramKerjaPLHSTable.php) | Tujuh kolom: unit, dua hitungan project, tiga nominal, validasi isu. Belum memakai TableReadability. Nama unit/header perlu dibungkus; nominal, jumlah perlu approve dan akses validasi tetap utama. Jangan menyembunyikan angka rekonsiliasi secara otomatis. |
| Tinggi | [OrganizationsTable](../../app/Filament/Resources/Organizations/Tables/OrganizationsTable.php) | Sekitar sembilan kolom data pada konfigurasi awal PLH; checkbox Active hanya untuk SUPER_ADMIN dan dua timestamp tersembunyi. Nama singkat/full name serta beberapa indikator budget menambah lebar. Nama lengkap dapat menjadi kolom pilihan; keputusan kolom budget perlu mempertahankan konteks evaluasi unit. |
| Tinggi | [MppTeacherAssignmentResource](../../app/Filament/Resources/MppTeacherAssignment/MppTeacherAssignmentResource.php) | 11 kolom terdaftar, tiga tersembunyi awal, sehingga delapan kolom data utama. Unit, nama pegawai, jabatan, wali kelas, main branch dan structural jobs dapat panjang. Employee ID/piket/non-teacher roles sudah opsional; pertahankan ketersediaan dan kontrak ekspor Excel. |
| Rendah | [KepalaUnitsTable](../../app/Filament/Resources/KepalaUnits/Tables/KepalaUnitsTable.php) | Dua kolom utama unit/pegawai, dua timestamp opsional. Belum memakai helper; tidak ada alasan mengurangi kolom utama. |
| Rendah | [ActivitiesRelationManager organisasi](../../app/Filament/Resources/Organizations/RelationManagers/ActivitiesRelationManager.php) | Tiga kolom riwayat baseline: deskripsi, pelaku, waktu. Deskripsi sudah wrap, tetapi belum memakai standar terpusat. Pertahankan waktu dan pelaku untuk audit. |
| Rendah | [TujuanStrategisDetailWidget](../../app/Filament/Widgets/TujuanStrategis/TujuanStrategisDetailWidget.php) | Dua kolom: strategic objectives dan jumlah project. Teks sudah wrap; helper/header dapat diselaraskan. Modal distribusi memakai kartu, bukan tabel baru. |
| Bersyarat | [PengembanganProject](../../app/Filament/Pages/ProgramKerja/PengembanganProject.php) | Empat kolom termasuk nomor; nama project dan unit sudah wrap, PIC belum distandardisasi. Tangani hanya setelah konteks akses pengguna PLH dipastikan. |

Enam kandidat pertama adalah konfigurasi Filament. Kandidat bersyarat menjadi konfigurasi ketujuh hanya untuk pengguna yang memenuhi pemeriksaan akses halaman.

### Delapan tabel modal scorecard

[ScorecardStatsWidget](../../app/Filament/Widgets/Scorecard/ScorecardStatsWidget.php) memanggil [scorecard-detail-modal.blade.php](../../resources/views/filament/widgets/scorecard/scorecard-detail-modal.blade.php). Di dalam Blade tersebut terdapat delapan markup `<table class="sc-table">` bersyarat:

1. Daftar Program Kerja: nama, unit, PIC, status, tanggal dibuat, aksi.
2. Pengajuan Program Kerja: nama, unit, PIC, jadwal, anggaran, tanggal diajukan, aksi.
3. Rincian kategori anggaran: planning, pencairan, realisasi, serapan dan sisa.
4. Aktivitas/event: nama, project induk, unit, PIC, frekuensi, jadwal, status perencanaan, aksi.
5. Rincian bulanan anggaran: planning, pencairan, realisasi dan persentase.
6. Capaian outcome: project, unit, jumlah indikator, persentase capaian, aksi.
7. Pencairan kegiatan: nama, project induk, unit, frekuensi, jadwal, nominal, tanggal pengajuan, aksi.
8. Honor pengajar/pelatih: nama, project induk, unit, bulan, total honor, aksi.

Aturan `.sc-table th` masih menetapkan `white-space: nowrap`. Tabel belum memakai class opt-in `table-readable-headings`/`table-readable-text`. Ini bukti kode yang dapat memperbesar kebutuhan lebar, bukan pengukuran scroll aktual. Pembungkusan nama/header menjadi langkah pertama; tabel angka bulanan/kategori tidak perlu kehilangan indikator. Menu aksi kanan, sticky dan handler asli harus dipertahankan.

## Kronologi dan tindakan yang disarankan

Pada sesi 23 Oktober 2026, working tree awal bersih. Audit membaca permission PLH, memetakan resource berdasarkan model, menelusuri navigasi/akses bersyarat, kemudian memeriksa tabel dan modal dashboard. Tidak ada mutasi data bisnis atau penelusuran insiden transaksi, sehingga tidak ada causer/transaksi/activity log yang diklaim terkait.

Urutan implementasi yang disarankan: Approval RKT per unit dan master organisasi; MPP Teacher Assignments; delapan varian modal scorecard; lalu penyelarasan tabel sederhana dan halaman Pengembangan bila aksesnya relevan. Gunakan [standar AGENTS.md Bagian 5.C](../../AGENTS.md), pilih kolom pendukung per tabel dan jangan menduplikasi profil tabel bersama yang sudah diperbaiki. PIC_LINIMASA tetap dilewati sebagai tahap role, walaupun komponen bersama dapat berdampak lintas role.

## Verifikasi dan batas audit

Tidak ada perubahan aplikasi/test, sehingga baseline/targeted/full suite tidak dijalankan dan tidak ada klaim hasil runtime PLH baru. Laporan diperiksa isinya, tautan relatifnya dan `git diff --check`. Audit belum memverifikasi preferensi kolom pengguna, lebar laptop/ponsel, tema/modal/fokus, atau output ekspor dengan sesi PLH nyata.

Jika dilanjutkan ke implementasi, rujukan regresi mencakup TableReadabilityTest, TableActionsPresentationTest, ApprovalProgramKerjaTableEmptyStateTest, OrganizationRefactorTest, MppTeacherAssignmentExportTest, ScorecardDetailHelperTest dan feature scorecard/security terkait. Jalankan baseline sebelum perubahan, evaluasi closure yang terdampak, targeted dan full suite. Pastikan pemilihan kolom layar tidak mengurangi data PDF/Excel dan tetap mempertahankan akses lintas unit PLH sesuai kontraknya.

## Tindak lanjut

Implementasi setelah audit dicatat pada [laporan perbaikan PLH](2026-10-23-perbaikan-keterbacaan-tabel-plh.md). Status di atas adalah kondisi saat audit awal.
