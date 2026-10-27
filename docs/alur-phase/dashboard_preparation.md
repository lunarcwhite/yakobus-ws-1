# Dashboard Preparation: Planning dan pengajuan

Tanggal kontrak: 2026-10-27. Dasar: keputusan pengguna pada pemisahan dashboard budget.

## Konteks dan prinsip bisnis

Halaman baru membandingkan Planning dengan seluruh pengajuan Preparation. Ini tahap pertama pemisahan dashboard; Dashboard Anggaran lama dan definisi metrik lamanya belum diganti. Dashboard Reporting terpisah belum dibuat pada tahap ini.

| Metrik | Sumber dan makna |
|---|---|
| Planning | Jumlah `anggaran_program_kerja.total_budget_line` pada event/project yang dapat diakses; Approved Planning hanya memasukkan proposal berstatus final sesuai helper yang berlaku |
| Pengajuan operasional | `pengajuan_pencairan_anggarans.total_pencairan`, direkonsiliasi ke seluruh rincian `jumlah_pengajuan`; termasuk draft, menunggu, disetujui dan ditolak |
| Pengajuan honor | `pengajuan_honors.total_amount`, seluruh status; Non-Ekskur, Ekskur, Bina Prestasi Akademik/Non-Akademik dan Pendalaman Materi |
| Preparation | Pengajuan operasional + pengajuan honor |
| Cash diambil | Jumlah `pengajuan_anggaran_diambil.jumlah_anggaran_yang_diambil`; pembayaran sebagian tetap sejumlah yang diambil |
| Transfer tercatat | Nominal pengajuan Transfer PIC/Langsung ketika ada `pengajuan_anggaran_transfer.tanggal_pembayaran`; beberapa catatan transfer tidak menggandakan satu pengajuan |
| Honor dibayarkan | Alokasi proporsional `rekap_honor_per_orangs.dibayarkan` hanya saat `tanggal_dibayarkan` terisi |
| Diterima/dibayarkan | Cash diambil + transfer tercatat + honor dibayarkan |
| Selisih | Preparation - diterima/dibayarkan; tetap bertanda, dapat negatif; bukan saldo kas, penghematan atau seluruhnya belum dipertanggungjawabkan |
| Disetujui belum diterima/dibayar | Jumlah sisa positif pada setiap pengajuan Approved Finance setelah penerimaan aktualnya; tidak mencakup pengajuan menunggu atau ditolak |

Penerimaan adalah bruto. Cash In, defisit dan realisasi LPJ tidak mengurangi Preparation dan akan ditangani dalam konteks Reporting. Transfer Langsung berarti pembayaran sesuai catatan Finance, bukan klaim uang tunai diterima PIC.

Dashboard baru tidak menyediakan filter BOS/non-BOS atau investasi/non-investasi. Seluruh sumber dana masuk; project investasi ditandai dari keberadaan relasi `program_kerja_investasis`, tanpa join yang menggandakan project. Planning dapat dibandingkan dengan Dashboard Anggaran lama pada pilihan Tampilkan Semua dan konteks tahun/unit/approval yang identik.

## Alur data

```mermaid
flowchart TD
    A[Filter tahun, unit, approval project dan pencarian] --> B[Validasi parameter, role aktif dan akses]
    B --> C[Project dan event yang dapat diakses]
    C --> D[Planning aktif dan pengajuan operasional]
    C --> E[Pengajuan honor terkait event atau project]
    B --> F[Honor di luar project menurut unit dan bulan/tahun administratif]
    G[Seluruh pengajuan dalam rekap pembayaran] --> H[Alokasi proporsional sebelum filter unit/project]
    D --> I[PreparationBudgetReport]
    E --> I
    F --> I
    H --> I
    I --> J[Kartu dan tabel halaman]
    I --> K[Modal rincian sumber]
    I --> L[PDF]
    I --> M[Excel: ringkasan, sumber Preparation, sumber Planning]
```

## Formula dan periode

Alokasi honor = Dibayarkan rekap × total_amount pengajuan / jumlah total_amount seluruh pengajuan dalam rekap. Dasar alokasi dihitung sebelum filter tampilan, termasuk pengajuan unit atau periode lain dalam rekap yang sama. Rincian yang ditampilkan tetap dibatasi akses. Pembulatan alokasi lima desimal; residu ditempatkan pada pengajuan positif terakhir berdasarkan ID agar jumlah alokasi kembali ke nominal pembayaran. Baris honor nominal nol tidak menerima residu.

Honor Non-Ekskur mengikuti tahun project/event asal; Ekskur mengikuti project asal. Bina Prestasi/Pendalaman Materi di luar project mengikuti bulan administratif 7–12 pada tahun awal dan 1–6 pada tahun akhir. Tahun/bulan wajib lengkap; ketidaklengkapan menghentikan perhitungan secara eksplisit. Honor di luar project tidak difilter dengan approval project karena tidak memiliki project; UI dan dokumen menjelaskan pengecualian ini.

Approved Planning hanya membatasi nominal Planning, tidak menghilangkan pengajuan Preparation. Tahun historis tidak boleh dibatasi lagi oleh scope tahun aktif. ACL PIC Event membatasi event yang ditugaskan; mode role gabungan tetap mengikuti hak yang relevan.

## Implementasi dan UI

### Penutupan sementara

Konfigurasi `budget.preparation_dashboard_enabled` bernilai `false`. Seluruh role, termasuk SUPER_ADMIN, tidak mendapatkan menu maupun akses halaman, kalkulator laporan, PDF dan Excel Preparation. Penolakan halaman admin mengikuti handler aplikasi (notifikasi dan pengalihan ke `/admin`); endpoint dokumen menolak dengan 403. Pengujian fungsi Preparation mengaktifkan konfigurasi hanya dalam proses test.

- [Halaman](../../app/Filament/Pages/Anggaran/DashboardPreparation.php): HasFiltersForm, tabel Filament melalui factory framework, dataset array terotorisasi dan pagination 10/25/50.
- [Kalkulator bersama](../../app/Services/Budget/PreparationBudgetReport.php): sumber tunggal data kartu/tabel, rincian dan dokumen; tidak mengubah transaksi atau melakukan caching lintas request.
- [Controller dokumen](../../app/Http/Controllers/Cetak/CetakPreparationController.php): endpoint auth `/budget/preparation/export`, pemeriksaan ulang role/unit/parameter, format PDF atau Excel.
- [Exporter](../../app/Exports/PreparationBudgetExport.php): tiga worksheet, nominal numerik, teks sumber tidak dieksekusi sebagai formula; value binder dipulihkan sesudah ekspor.
- [Template PDF](../../resources/views/pdf/dashboard-preparation.blade.php): A4 landscape, total dan sumber Planning/Preparation.

Inventaris tabel: identitas project/sumber honor, unit dan penanda Investasi; Planning, Preparation, diterima/dibayarkan dan selisih menjadi kolom utama. Pengajuan operasional, honor, cash, transfer, honor dibayarkan, disetujui, menunggu, ditolak dan disetujui-belum-diterima menjadi kolom pilihan. Profil eksplisit memakai TableReadability. Preferensi kolom dipertahankan saat filter berubah.

Pencarian berlaku pada nama project/sumber honor dan unit, memengaruhi kartu, seluruh halaman tabel dan ekspor. Sorting tabel tidak mengubah dataset atau total. Kolom pilihan layar tidak menyaring data dokumen. Satu aksi per baris, Rincian Sumber, berada di kanan melalui komponen tabel terpusat; tidak ada mutasi atau bulk action pada dashboard ini. Tabel rincian modal tanpa aksi record, memakai header membungkus teks dan scroll dalam kontainer. Tema terang/gelap dan layar sempit memakai Vanilla CSS ter-scope.

## Kegagalan data dan verifikasi

Nominal wajib null/nonnumerik/negatif, status tidak valid, total pencairan tidak sama dengan rincian, referensi anggaran lintas event, relasi event/frekuensi tidak konsisten, rekap hilang dan pembayaran positif tanpa dasar alokasi positif ditolak. Halaman menampilkan pesan sumber tanpa total nol palsu; endpoint dokumen menolak dengan validasi 422. Data pembayaran yang belum dicatat memang bernilai nol sesuai kontrak pembayaran, bukan pengganti data wajib yang hilang.

[Test fitur](../../tests/Feature/Budget/DashboardPreparationTest.php) mengeksekusi halaman/filter/kolom/action asli, ACL dan simulasi, tahun historis, pengambilan parsial, transfer bertanggal, alokasi lintas unit, pembulatan, komponen honor tambahan, penolakan data invalid dan hasil fisik PDF/XLSX. Bukti browser menggunakan fixture terisolasi, bukan sesi login produksi.
