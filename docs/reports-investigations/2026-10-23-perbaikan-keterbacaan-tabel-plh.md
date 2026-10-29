# Perbaikan keterbacaan tabel PLH

## Metadata dan ringkasan

- Tanggal: 23 Oktober 2026.
- Pemicu: pengguna meminta menerapkan hasil audit tabel PLH; PIC_LINIMASA dilewati sebagai tahap role tersendiri.
- Referensi: [audit PLH](2026-10-23-laporan-audit-keterbacaan-tabel-plh.md).
- Cakupan: tujuh konfigurasi Filament (termasuk halaman bersyarat) dan delapan tabel Blade dalam detail scorecard.

Lima belas titik hasil audit memakai standar keterbacaan terpusat. Header dan nama panjang membungkus tanpa memotong nilai atau mengecilkan font. Kolom pendukung tetap tersedia melalui pemilih kolom. Perubahan pada komponen bersama berlaku juga bagi role lain yang mengaksesnya.

## Inventaris dan keputusan kolom

| Konfigurasi | Teks dibungkus | Kolom pendukung tambahan |
|---|---|---|
| [Approval PLH](../../app/Filament/Resources/ApprovalProgramKerjaPLHS/Tables/ApprovalProgramKerjaPLHSTable.php) | Nama organisasi | Tidak ada; nominal, jumlah antrean dan validasi tetap terlihat |
| [Organisasi](../../app/Filament/Resources/Organizations/Tables/OrganizationsTable.php) | Nama singkat dan nama lengkap | Nama lengkap organisasi; nama singkat tetap menjadi identitas utama |
| [Riwayat organisasi](../../app/Filament/Resources/Organizations/RelationManagers/ActivitiesRelationManager.php) | Deskripsi dan pelaku | Tidak ada |
| [Kepala Unit](../../app/Filament/Resources/KepalaUnits/Tables/KepalaUnitsTable.php) | Unit dan nama pegawai | Tidak ada |
| [MPP](../../app/Filament/Resources/MppTeacherAssignment/MppTeacherAssignmentResource.php) | Unit, pengajar, wali kelas, posisi, cabang utama dan struktural | Cabang utama dan struktural; unit, tahun, pengajar, wali kelas, posisi dan vacant tetap terlihat |
| [Tujuan Strategis](../../app/Filament/Widgets/TujuanStrategis/TujuanStrategisDetailWidget.php) | Tujuan strategis | Tidak ada; jumlah program kerja tetap terlihat |
| [Project Pengembangan](../../app/Filament/Pages/ProgramKerja/PengembanganProject.php) | Project, unit dan PIC | Tidak ada; akses bersyarat asli dipertahankan |

Profil menggunakan `TableReadability::apply()` sesudah kolom terdaftar. Organisasi berubah dari sembilan menjadi delapan kolom data awal untuk PLH; MPP dari delapan menjadi enam. Metadata audit dan kolom pilihan sebelumnya tetap mengikuti konfigurasi asal. Status aktif organisasi yang terbatas SUPER_ADMIN tidak dijadikan kolom pilihan untuk PLH. Preferensi kolom tersimpan tidak direset.

[Detail scorecard](../../resources/views/filament/widgets/scorecard/scorecard-detail-modal.blade.php) memuat delapan tabel: project terbaru, antrean approval ED/KU, kategori anggaran, perencanaan selesai, realisasi bulanan, capaian outcome, pencairan dan honor. Semuanya memakai `table-readable-headings`; sel nama project/kegiatan/unit/PIC/kategori dibungkus secara eksplisit dengan `table-readable-text`. `nowrap` header lama dilepas. Nilai uang, tanggal, persentase, badge, jumlah indikator serta aksi dan link tetap utuh. Kedua varian approval ED/KU berbagi satu layout tabel.

## Akar masalah dan perubahan

Header modal sebelumnya memakai `white-space: nowrap`, sedangkan tujuh konfigurasi Filament belum memiliki profil keterbacaan eksplisit. MPP dan master organisasi menampilkan rincian tambahan pada konfigurasi awal. Implementasi memakai helper dan tema yang sudah ada; tidak menambahkan aturan global penyembunyian kolom atau CSS duplikat.

Ini perubahan presentasi: tidak ada mutasi data bisnis, query produksi baru, migration, perubahan role atau state machine. Tidak ada transaksi/ID pengguna nyata yang perlu dilacak melalui activity log. Akses Project Pengembangan yang bergantung organisasi/PIC dipertahankan, bukan diperluas.

## Pengujian

- Baseline: **584 test / 3.528 assertion PASS**, 86,75 detik.
- [PlhTableReadabilityTest](../../tests/Feature/Tables/PlhTableReadabilityTest.php): **20 test / 94 assertion PASS**. Mencakup tujuh konfigurasi asli, closure visibilitas approval, sembilan varian data scorecard, tujuan link dan nilai nominal, tiga kondisi akses Project Pengembangan, serta pemunculan cabang/struktural MPP melalui column manager dan evaluasi state struktural asli.
- [PicTableReadabilityTest](../../tests/Feature/Tables/PicTableReadabilityTest.php): tambahan role PLH pada 39 konfigurasi bersama.
- [Fixture MPP](../../tests/Fixtures/PlhMppReadabilityComponent.php) mempertahankan kolom/aksi produksi dan memakai relasi dalam memori; filter referensi serta header ekspor dihapus hanya dalam fixture. [Data scorecard](../../tests/Fixtures/PlhScorecardReadabilityData.php) memakai label panjang dan nominal eksplisit.
- Fokus pertama gagal pada tiga kasus akses karena accessor `organization` memanggil `defaultOrganization()`, bukan relasi yang diset fixture. Mock diperbaiki pada method accessor yang sebenarnya; tidak ada perubahan akses produksi. Eksekusi sandbox berikutnya terhalang akses bootstrap vendor; pengujian diulang di lingkungan yang diizinkan dan lulus.
- Setup referensi memakai migration asli. Adaptasi SQLite `is_active` event mengikuti bukti schema fisik yang terdokumentasi pada fixture; tidak dianggap migration produksi baru.

Perintah regresi final:

```powershell
php artisan test --parallel --processes=4 --filter="(TableReadabilityTest|TableActionsPresentationTest|HeaderActionsPresentationTest|HonorReportTableActionsTest|Tests.Feature.Phases|Tests.Unit.Phases|Tests.Feature.Security|Tests.Feature.Scorecard|Tests.Unit.Scorecard|OrganizationRefactorTest|MppTeacherAssignmentExportTest|Tests.Feature.Cetak|Tests.Feature.Export|Tests.Feature.Api)" --compact
php artisan test --parallel --processes=4 --compact
```

Targeted final: **728 test / 4.304 assertion PASS**, 127,09 detik. Full suite final: **1.427 test / 7.994 assertion PASS**, 219,29 detik, empat proses, **0 failure / 0 error**. Sintaks seluruh PHP yang diubah, tautan laporan dan `git diff --check` lulus. AGENTS.md diperbarui dengan rujukan implementasi PLH serta keputusan melewati tahap PIC_LINIMASA.

## Hulu-hilir dan batas verifikasi

Pilihan kolom layar tidak diteruskan sebagai filter record/ekspor. Definisi ekspor MPP tetap sebelas kolom, termasuk cabang dan struktural. Query/scoping, grouping, sorting, pencarian, filter, pagination, nominal, URL/parameter, tab baru, action, konfirmasi dan otorisasi dipertahankan. Regresi mencakup ekspor MPP, cetak/ekspor/API, fase, keamanan, organisasi dan scorecard. Layout PDF/Excel tidak diubah; audit visual seluruh dokumen cetak tidak diulang.

Browser fixture memakai konfigurasi MPP dan Blade scorecard asli dengan data terisolasi, bukan login PLH nyata. Diperiksa pada 1280 px terang dan 390 px gelap: teks utuh, header membungkus, menu Aksi terbaca/tidak terpotong, Escape menutup menu dan aksi tetap sticky setelah scroll. Pada 390 px, lebar dokumen 375 px; tabel lebih lebar daripada kontainernya dan scroll tetap lokal. Viewport dikembalikan. Delapan varian scorecard diuji server; browser hanya menampilkan varian project terbaru. Focus trap modal Filament penuh dan setiap halaman PLH tidak diuji satu per satu.

Artefak lokal diabaikan Git berada di `storage/framework/testing/plh-readability-*`, termasuk log dan screenshot desktop. Tidak mengklaim semua scroll hilang pada ponsel atau seluruh role repositori selesai.
