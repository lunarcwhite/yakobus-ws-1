# Implementasi Gate LPJ Project Report dan Rollback Submit Lama

## Header & Metadata

- **Tanggal:** 2026-12-09
- **Pemicu:** Instruksi pimpinan bahwa Project Report hanya boleh disubmit setelah seluruh LPJ terkait disetujui penuh.
- **Status:** Selesai (kode dan test), menunggu dry-run inventory produksi dan eksekusi rollback oleh operator.
- **Modul terdampak:** Fase 5 Pelaporan — Project Report, LPJ per frekuensi, antrean approval, notifikasi, daftar Project Report, cetak PDF, dan ekspor CSV.

## Ringkasan Eksekutif

Sebelum perubahan ini, tombol Submit Project Report tidak memeriksa kelengkapan LPJ. Project dapat disubmit, disetujui Kepala Unit, disetujui PLH, bahkan final approved, walaupun LPJ event belum seluruhnya selesai.

Perubahan ini menambahkan hard gate: submit dan submit ulang hanya dapat dieksekusi bila **seluruh kewajiban LPJ berstatus `StatusApprovalProposal::DIAPPROVE_EXECUTIVE_DIRECTOR`**. Event beranggaran dan tidak beranggaran mengikuti definisi final yang sama. Artisan command one-off disediakan untuk me-rollback submit lama yang tidak memenuhi gate, termasuk yang sudah final approved, menjadi belum submit. Record rejected dipertahankan beserta catatannya, tetapi submit ulangnya ikut diblokir gate.

## Identifikasi Entitas & Data Terdampak

| Entitas | Tabel/relasi | Peran dalam perubahan |
|---|---|---|
| `ProgramKerja` | `program_kerja` | Satu Project Report per program kerja |
| `TanggalPelaksanaanKegiatan` | `tanggal_pelaksanaan_kegiatan` | Event induk; kolom `frekuensi` menentukan single/multi-tanggal |
| `TanggalFrekuensiPelaksanaanProject` | `tanggal_frekuensi_pelaksanaan_projects` | Periode/sesi kewajiban LPJ |
| `ApprovalLpj` | `approval_lpj.id_tgl_frekuensi` | Status approval LPJ per frekuensi |
| `ApprovalProjectReport` | `approval_project_report.id_program_kerja` | Status submit/approval Project Report |

Belum ada data produksi yang diubah oleh pekerjaan kode ini. Jumlah project produksi yang menjadi kandidat rollback baru diketahui setelah dry-run command dijalankan pada environment target.

## Kronologi & Keputusan

1. Pemeriksaan awal memastikan tidak ada gate LPJ pada `visible()` maupun handler `submit_project_report`; hitungan LPJ pada halaman daftar hanya indikator visual.
2. Keputusan awal mempertimbangkan ambang “sudah submit LPJ”, kemudian dikoreksi oleh pimpinan: semua LPJ wajib **approved penuh** terlebih dahulu.
3. LPJ rejected dihitung belum memenuhi rule karena wajib resubmit dan approved.
4. Hitungan mengikuti rekomendasi: multi-tanggal per frekuensi; single-tanggal satu kewajiban per event.
5. Gate berlaku untuk reguler, Manajemen, dan Super Admin.
6. Project tanpa event atau event tanpa frekuensi memblokir submit.
7. Tombol tampil disabled dengan tooltip, bukan disembunyikan.
8. Rollback memakai kondisi LPJ terkini saat execute dan menghapus baris `ApprovalProjectReport`.
9. Final approved ikut dirollback bila gate tidak lengkap. Rejected dipertahankan; submit ulangnya diblokir sampai gate lengkap.
10. Makna “approved” dikunci sebagai final approved Executive Director saja, bukan status antara `DIAPPROVE_KEPALA_UNIT`/`DIAPPROVE_FINANCE`.

## Analisis Akar Masalah

- Handler submit di `ViewProjectReport` hanya memeriksa aktor dan status Project Report melalui `visible()`, lalu langsung `updateOrCreate`.
- Tidak ada evaluasi `ApprovalLpj` pada jalur submit, model `ApprovalProjectReport`, maupun halaman daftar yang diteruskan sebagai syarat.
- Dokumentasi lama berisi dua pernyataan bertentangan: prasyarat LPJ disebut seolah wajib, sedangkan caveat menyatakan soft dan tidak di-enforce. Kode aktual mengikuti caveat.
- Jalur approval LPJ beranggaran berakhir di `DIAPPROVE_EXECUTIVE_DIRECTOR` setelah Kepala Unit → Keuangan → PLH. Jalur tidak beranggaran langsung berakhir di status yang sama saat Kepala Unit approve. Karena terminalnya sama, satu predikat final cukup untuk keduanya.

## Solusi & Tindakan Perbaikan

### Gate submit

- `app/Utils/Budget/LpjBudgetHelper.php`: method baru `evaluateProgramKerjaLpjCompletion()` menghitung kewajiban per event:
  - multi-tanggal: satu kewajiban per frekuensi;
  - single-tanggal termasuk `frekuensi = null`: satu kewajiban per event, lolos bila ada sibling ber-LPJ final approved;
  - event tanpa frekuensi menjadi blocker, Program Kerja tanpa event menghasilkan total nol dan tidak lolos.
- `app/Filament/Resources/ProgramKerjas/Pages/ViewProjectReport.php`: action `submit_project_report` sekarang memakai helper yang sama untuk `disabled()` dan `tooltip()`, serta memeriksa ulang aktor, status approval, dan gate di dalam `action()` sebelum menulis data. Kegagalan menampilkan notifikasi danger dan tidak mengubah record.

### Rollback submit lama

- `app/Console/Commands/RollbackIncompleteProjectReportSubmitsCommand.php`:
  - default dry-run; `--execute` untuk menjalankan penghapusan;
  - opsi `--id={programKerjaId}` untuk pilot satu project dan `--csv={path}` untuk bukti daftar;
  - kandidat adalah `status_report = 1` berstatus `PENDING`, `DIAJUKAN`, `DIAPPROVE_KEPALA_UNIT`, `DIAJUKAN_KE_PLH`, atau `DIAPPROVE_PLH` dengan gate tidak lengkap;
  - rejected dilewati agar catatan penolakan tidak hilang;
  - setiap penghapusan dijalankan dalam transaksi per record dengan `lockForUpdate` serta evaluasi ulang status dan gate, sehingga perubahan antara dry-run dan execute dilewati;
  - command idempotent.
- Urutan rilis wajib: dry-run inventory, deploy gate, lalu execute rollback. Rollback sebelum gate live tidak aman karena PIC dapat langsung submit ulang dalam kondisi yang sama.

### Dokumentasi

- `docs/alur-phase/5.pelaporan/alur_project_report.md` diperbarui: gate hard, definisi approved, hitungan single/multi, event kosong, guard server-side, dan command rollback.
- `docs/alur-phase/alur_role_manajemen.md` diperbarui: gate berlaku juga untuk submit Project Report Manajemen langsung ke PLH.

## Hasil Verifikasi & Bukti Pengujian

Baseline sebelum perubahan (empat file terkait): 33 test lulus.

Targeted setelah perubahan mencakup gate/action/command baru, lifecycle Project Report, reassign PIC, workflow Manajemen, ekspor CSV Project Report, dan presentasi header halaman:

- `php artisan test` atas tujuh file terkait: **65 passed (348 assertions)**.

Full suite:

- `php artisan test --parallel --processes=4`: **2456 passed (16202 assertions)**, 0 failure, 0 error.

Test baru di `tests/Feature/Phases/Pelaporan/ProjectReportLpjGateTest.php` mengeksekusi closure Filament nyata (`visible`, `disabled`, `tooltip`, dan action function) serta command rollback, mencakup:

- multi-tanggal final approved, menunggu Finance, menunggu PLH, baru submit, rejected, dan tanpa record LPJ;
- single-tanggal satu sibling final approved dan sibling belum approved;
- `frekuensi = null` sebagai single-tanggal;
- project tanpa event dan event tanpa frekuensi;
- PIC berhasil submit, handler langsung menolak saat gate belum lengkap, dan user tanpa role PIC ditolak;
- rejected Project Report dipertahankan, submit ulang terblokir, lalu berhasil setelah LPJ final approved;
- Manajemen langsung ke antrean PLH bila gate lengkap;
- dry-run tidak menghapus, execute menghapus kandidat termasuk final approved, record lengkap dan rejected tidak disentuh, execute kedua idempotent;
- mode `--id` dan penulisan CSV.

Hilir yang terverifikasi melalui targeted/full suite: halaman daftar Project Report, antrean approval, ekspor CSV, workflow Manajemen, dan presentasi header. Cetak PDF tidak diubah oleh gate maupun rollback; controller cetak tidak memeriksa approval Project Report. Dokumen yang sudah terlanjur dicetak pengguna sebelum rollback tidak dapat ditarik oleh command dan memerlukan pemberitahuan manual ke unit terdampak.

## Tindak Lanjut Operasional

1. Jalankan dry-run pada environment target, simpan CSV dan ringkasannya.
2. Tinjau kandidat, terutama jumlah final approved yang akan dirollback dan status LPJ legacy berstatus antara.
3. Deploy kode gate, kemudian jalankan `--execute` sesuai jendela rilis yang disepakati.
4. Periksa daftar Project Report, antrean approval, Notification Hub/banner, satu contoh cetak PDF, dan satu contoh CSV setelah rollback.
5. Beri tahu unit terdampak bahwa status Project Report kembali Draft sampai seluruh LPJ final approved lalu disubmit ulang.
6. Terbitkan pengumuman **Apa yang Baru** melalui menu Kelola Pembaruan Sistem oleh Super Admin. Draf siap pakai berikut belum dibuat sebagai entri menu dan belum diterbitkan:

> **Judul:** Submit Project Report kini wajib menunggu seluruh LPJ disetujui penuh  
> **Kategori/Modul:** Pelaporan — Project Report  
> **Ringkasan:** Tombol Submit/Submit Ulang Project Report menjadi nonaktif sampai semua LPJ pada seluruh event dan frekuensi project berstatus disetujui penuh oleh Executive Director. Project yang sudah terlanjur disubmit sebelum aturan ini dengan LPJ belum lengkap dikembalikan menjadi belum submit dan dapat disubmit ulang setelah LPJ selesai disetujui.  
> **Peran sasaran:** PIC, PIC_EVENT, UNIT, MANAJEMEN  
> **Langkah penggunaan:** Selesaikan approval LPJ pada setiap event/frekuensi sampai berstatus Approved by Executive Director, lalu buka Project Report dan gunakan Submit Project Report. Tooltip pada tombol menunjukkan jumlah LPJ yang belum disetujui penuh.

## Batas dan Risiko Tersisa

- Jumlah kandidat rollback produksi belum diketahui sampai dry-run dijalankan.
- Status LPJ legacy seperti `DIAPPROVE_FINANCE` diperlakukan belum final dan akan memblokir submit/rollback sesuai definisi final approved.
- Handler approve/reject Project Report existing belum mempunyai pemeriksaan ulang otorisasi server setara submit; ruang lingkup tersebut berada di luar perubahan ini.
- Command mengikuti scope tahun pelajaran aktif aplikasi, sama seperti query Project Report pada umumnya.
