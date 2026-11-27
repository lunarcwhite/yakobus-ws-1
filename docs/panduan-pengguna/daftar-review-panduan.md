# Daftar Review Panduan per Halaman

Tanggal penyusunan: 28 Oktober 2026; diperbarui 12 November 2026. Terdapat **41 halaman** dengan **38 artikel operasional**. Dua pasang halaman tambah/edit dan pasangan daftar/detail Event Tambahan berbagi artikel karena menggunakan tugas yang sama.

Tautan aplikasi memakai alamat lokal http://localhost:8000. Login lalu pilih peran aktif yang hendak diperiksa. Pada halaman aplikasi, buka **Panduan halaman ini**; kolom Panduan membuka artikel yang sama di Pusat Panduan.

Role yang tercantum adalah sasaran catatan kerja, bukan pemberian izin akses. Untuk halaman detail, tautan masuk melalui daftar induk agar Anda dapat memilih record yang memang ingin diperiksa.

## Pencairan

| Halaman / tugas | Buka aplikasi | Panduan | Role terkait |
|---|---|---|---|
| Memilih Event untuk Pengajuan Budget | [Buka halaman](http://localhost:8000/admin/pengajuan-anggaran) | [Baca](http://localhost:8000/admin/panduan-sistem?topic=pencairan-event) | PIC_EVENT, MANAJEMEN |
| Membuat dan Mengirim Pengajuan Pencairan | [Pilih record dari daftar](http://localhost:8000/admin/pengajuan-anggaran) | [Baca](http://localhost:8000/admin/panduan-sistem?topic=pencairan-pengajuan) | PIC_EVENT, KEUANGAN, SUPER_ADMIN |
| Memeriksa Antrean Pencairan | [Buka halaman](http://localhost:8000/admin/pengajuan-pencairan-anggarans) | [Baca](http://localhost:8000/admin/panduan-sistem?topic=pencairan-verifikasi) | KEUANGAN, SUPER_ADMIN |
| Detail, Persetujuan dan Tindak Lanjut Pencairan | [Pilih record dari daftar](http://localhost:8000/admin/pengajuan-pencairan-anggarans) | [Baca](http://localhost:8000/admin/panduan-sistem?topic=pencairan-detail) | KEUANGAN, PIC_EVENT, SUPER_ADMIN |
| Mencatat Transfer Pengajuan | [Buka halaman](http://localhost:8000/admin/transfer-pengajuan) | [Baca](http://localhost:8000/admin/panduan-sistem?topic=pencairan-transfer) | KEUANGAN, SUPER_ADMIN |
| Mencatat Pengambilan Dana Tunai | [Buka halaman](http://localhost:8000/admin/pengambilan-dana) | [Baca](http://localhost:8000/admin/panduan-sistem?topic=pencairan-cash) | KEUANGAN, PIC_EVENT, SUPER_ADMIN |

## Perencanaan

| Halaman / tugas | Buka aplikasi | Panduan | Role terkait |
|---|---|---|---|
| Daftar Pengajuan Event Tambahan | [Buka halaman](http://localhost:8000/admin/pengajuan-event-tambahans) | [Baca](http://localhost:8000/admin/panduan-sistem?topic=event-tambahan) | PIC, UNIT, KEPALA_UNIT, PLH, SUPER_ADMIN |
| Detail dan Persetujuan Event Tambahan | [Pilih record dari daftar](http://localhost:8000/admin/pengajuan-event-tambahans) | [Baca](http://localhost:8000/admin/panduan-sistem?topic=event-tambahan) | PIC, UNIT, KEPALA_UNIT, PLH, SUPER_ADMIN |
| Memilih Project untuk Perencanaan | [Buka halaman](http://localhost:8000/admin/perencanaan-program-kerja) | [Baca](http://localhost:8000/admin/panduan-sistem?topic=perencanaan-project) | PIC, KEPALA_UNIT, MANAJEMEN, SUPER_ADMIN |
| Menemukan Event dan Status Proposal | [Buka halaman](http://localhost:8000/admin/tanggal-pelaksanaan-kegiatans) | [Baca](http://localhost:8000/admin/panduan-sistem?topic=perencanaan-event) | PIC_EVENT, KEPALA_UNIT, MANAJEMEN, SUPER_ADMIN |
| Melengkapi dan Memproses Proposal Event | [Pilih record dari daftar](http://localhost:8000/admin/tanggal-pelaksanaan-kegiatans) | [Baca](http://localhost:8000/admin/panduan-sistem?topic=perencanaan-proposal) | PIC_EVENT, KEPALA_UNIT, KEUANGAN, PLH, YAYASAN, SUPER_ADMIN |
| Memilih Periode Perencanaan Berulang | [Buka halaman](http://localhost:8000/admin/perencanaan-berulang) | [Baca](http://localhost:8000/admin/panduan-sistem?topic=perencanaan-berulang) | PIC_EVENT, KEPALA_UNIT, SUPER_ADMIN |
| Mengerjakan Perencanaan per Frekuensi | [Pilih record dari daftar](http://localhost:8000/admin/perencanaan-berulang) | [Baca](http://localhost:8000/admin/panduan-sistem?topic=perencanaan-frekuensi) | PIC, PIC_EVENT, KEPALA_UNIT, SUPER_ADMIN |
| Memeriksa Approval Perencanaan Berulang | [Buka halaman](http://localhost:8000/admin/approval-perencanaan) | [Baca](http://localhost:8000/admin/panduan-sistem?topic=perencanaan-approval) | KEPALA_UNIT, SUPER_ADMIN |

## LPJ

| Halaman / tugas | Buka aplikasi | Panduan | Role terkait |
|---|---|---|---|
| Memilih Event untuk LPJ | [Buka halaman](http://localhost:8000/admin/lpj-event) | [Baca](http://localhost:8000/admin/panduan-sistem?topic=lpj-event) | PIC_EVENT, KEPALA_UNIT, SUPER_ADMIN |
| Memilih Frekuensi LPJ dan Menangani Revisi | [Pilih record dari daftar](http://localhost:8000/admin/lpj-event) | [Baca](http://localhost:8000/admin/panduan-sistem?topic=lpj-frekuensi) | PIC_EVENT, KEPALA_UNIT, SUPER_ADMIN |
| Melengkapi dan Mengirim LPJ Event | [Pilih record dari daftar](http://localhost:8000/admin/lpj-event) | [Baca](http://localhost:8000/admin/panduan-sistem?topic=lpj-pengisian) | PIC_EVENT, KEPALA_UNIT, KEUANGAN, PLH, SUPER_ADMIN |
| Memeriksa dan Menyetujui LPJ | [Buka halaman](http://localhost:8000/admin/approval-lpj) | [Baca](http://localhost:8000/admin/panduan-sistem?topic=lpj-approval) | KEPALA_UNIT, KEUANGAN, PLH, SUPER_ADMIN |

## Cash In

| Halaman / tugas | Buka aplikasi | Panduan | Role terkait |
|---|---|---|---|
| Memeriksa Daftar Cash In | [Buka halaman](http://localhost:8000/admin/cash-ins) | [Baca](http://localhost:8000/admin/panduan-sistem?topic=cash-in-daftar) | KEUANGAN, PIC_EVENT, KEPALA_UNIT, SUPER_ADMIN |
| Mencatat atau Memperbaiki Cash In — tambah | [Buka halaman](http://localhost:8000/admin/cash-ins/create) | [Baca](http://localhost:8000/admin/panduan-sistem?topic=cash-in-input) | KEUANGAN, PIC_EVENT, KEPALA_UNIT, SUPER_ADMIN |
| Mencatat atau Memperbaiki Cash In — edit | [Pilih record dari daftar](http://localhost:8000/admin/cash-ins) | [Baca](http://localhost:8000/admin/panduan-sistem?topic=cash-in-input) | KEUANGAN, PIC_EVENT, KEPALA_UNIT, SUPER_ADMIN |
| Memeriksa Bukti dan Cetakan Cash In | [Pilih record dari daftar](http://localhost:8000/admin/cash-ins) | [Baca](http://localhost:8000/admin/panduan-sistem?topic=cash-in-detail) | KEUANGAN, PIC_EVENT, KEPALA_UNIT, SUPER_ADMIN |
| Melengkapi Transfer Cash In | [Buka halaman](http://localhost:8000/admin/transfer-cash-in) | [Baca](http://localhost:8000/admin/panduan-sistem?topic=cash-in-transfer) | KEUANGAN, SUPER_ADMIN |

## Defisit

| Halaman / tugas | Buka aplikasi | Panduan | Role terkait |
|---|---|---|---|
| Memeriksa Defisit dan Reimburse | [Buka halaman](http://localhost:8000/admin/defisits) | [Baca](http://localhost:8000/admin/panduan-sistem?topic=defisit-daftar) | KEUANGAN, PIC_EVENT, KEPALA_UNIT, SUPER_ADMIN |
| Mencatat atau Memperbaiki Defisit — tambah | [Buka halaman](http://localhost:8000/admin/defisits/create) | [Baca](http://localhost:8000/admin/panduan-sistem?topic=defisit-input) | KEUANGAN, PIC_EVENT, KEPALA_UNIT, SUPER_ADMIN |
| Mencatat atau Memperbaiki Defisit — edit | [Pilih record dari daftar](http://localhost:8000/admin/defisits) | [Baca](http://localhost:8000/admin/panduan-sistem?topic=defisit-input) | KEUANGAN, PIC_EVENT, KEPALA_UNIT, SUPER_ADMIN |
| Memeriksa Bukti dan Cetakan Defisit | [Pilih record dari daftar](http://localhost:8000/admin/defisits) | [Baca](http://localhost:8000/admin/panduan-sistem?topic=defisit-detail) | KEUANGAN, PIC_EVENT, KEPALA_UNIT, SUPER_ADMIN |
| Melengkapi Transfer Defisit | [Buka halaman](http://localhost:8000/admin/transfer-defisit) | [Baca](http://localhost:8000/admin/panduan-sistem?topic=defisit-transfer) | KEUANGAN, SUPER_ADMIN |

## Honor

| Halaman / tugas | Buka aplikasi | Panduan | Role terkait |
|---|---|---|---|
| Memilih Event untuk Laporan Honor | [Buka halaman](http://localhost:8000/admin/honor-event) | [Baca](http://localhost:8000/admin/panduan-sistem?topic=honor-event) | PIC_EVENT, KEPALA_UNIT, SUPER_ADMIN |
| Membuat dan Mengirim Laporan Honor Event | [Pilih record dari daftar](http://localhost:8000/admin/honor-event) | [Baca](http://localhost:8000/admin/panduan-sistem?topic=honor-pengajuan) | PIC_EVENT, KEPALA_UNIT, KEUANGAN, SUPER_ADMIN |
| Memeriksa Approval Honor Kepala Unit | [Buka halaman](http://localhost:8000/admin/approval-honor-kepala-unit) | [Baca](http://localhost:8000/admin/panduan-sistem?topic=honor-approval-unit) | KEPALA_UNIT, SUPER_ADMIN |
| Memeriksa Approval Honor Keuangan | [Buka halaman](http://localhost:8000/admin/approval-honor-keuangan) | [Baca](http://localhost:8000/admin/panduan-sistem?topic=honor-approval-finance) | KEUANGAN, SUPER_ADMIN |
| Membaca Rekap Honor per Unit | [Buka halaman](http://localhost:8000/admin/rekap-honor-per-unit) | [Baca](http://localhost:8000/admin/panduan-sistem?topic=honor-rekap-unit) | KEUANGAN, KEPALA_UNIT, PLH, SUPER_ADMIN |
| Memeriksa Rekap Honor per Orang | [Buka halaman](http://localhost:8000/admin/rekap-honor-per-orangs) | [Baca](http://localhost:8000/admin/panduan-sistem?topic=honor-rekap-orang) | KEUANGAN, SUPER_ADMIN |
| Memperbarui Catatan Pembayaran Honor — edit | [Pilih record dari daftar](http://localhost:8000/admin/rekap-honor-per-orangs) | [Baca](http://localhost:8000/admin/panduan-sistem?topic=honor-rekap-pembayaran) | KEUANGAN, SUPER_ADMIN |
| Memeriksa Laporan Honor Bina Prestasi Akademik | [Buka halaman](http://localhost:8000/admin/laporan-honor-bina-prestasi-akademik) | [Baca](http://localhost:8000/admin/panduan-sistem?topic=honor-sumber-akademik) | KEUANGAN, PLH, YAYASAN, PENGURUS_YAYASAN, SUPER_ADMIN |
| Memeriksa Laporan Honor Bina Prestasi Non-Akademik | [Buka halaman](http://localhost:8000/admin/laporan-honor-bina-prestasi-non-akademik) | [Baca](http://localhost:8000/admin/panduan-sistem?topic=honor-sumber-nonakademik) | KEUANGAN, PLH, YAYASAN, PENGURUS_YAYASAN, SUPER_ADMIN |
| Memeriksa Laporan Honor Pendalaman Materi | [Buka halaman](http://localhost:8000/admin/laporan-honor-pendalaman-materi) | [Baca](http://localhost:8000/admin/panduan-sistem?topic=honor-sumber-pendalaman) | KEUANGAN, PLH, YAYASAN, PENGURUS_YAYASAN, SUPER_ADMIN |
| Memeriksa Antrean Honor Ekskur | [Buka halaman](http://localhost:8000/admin/honor-ekskurs) | [Baca](http://localhost:8000/admin/panduan-sistem?topic=honor-sumber-ekskur) | KEUANGAN, SUPER_ADMIN |
| Memeriksa Antrean Honor Non-Ekskur | [Buka halaman](http://localhost:8000/admin/honor-non-ekskurs) | [Baca](http://localhost:8000/admin/panduan-sistem?topic=honor-sumber-nonekskur) | KEUANGAN, SUPER_ADMIN |
| Memeriksa Kehadiran Pelatih Ekskur | [Buka halaman](http://localhost:8000/admin/laporan-kehadiran-pelatih-ekskur) | [Baca](http://localhost:8000/admin/panduan-sistem?topic=honor-kehadiran-ekskur) | KEUANGAN, SUPER_ADMIN |
