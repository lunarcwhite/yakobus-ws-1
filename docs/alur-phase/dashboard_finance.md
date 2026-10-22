# Dashboard Finance

Dashboard Finance adalah halaman baca-saja untuk role `KEUANGAN`. Halaman ini merangkum pencairan, LPJ yang menunggu Finance, dan monitoring event berbudget tahun pelajaran aktif. Approval dan perubahan transaksi tetap dilakukan melalui halaman proses yang sudah ada.

## Metrik Pencairan

- **Pengajuan Dicairkan Penuh (%)** = jumlah pengajuan pencairan yang seluruh nominalnya sudah diterima / jumlah pengajuan pencairan yang disetujui Finance dan bernilai positif.
- **Realisasi Pencairan (%)** = nominal yang tercatat sudah diterima / total nominal pengajuan yang disetujui Finance dan bernilai positif.
- Cash dihitung dari total `jumlah_anggaran_yang_diambil` pada kwitansi `pengajuan_anggaran_diambil`. Cash parsial masuk ke metrik nominal; hanya Cash yang total pengambilannya mencapai nominal pengajuan yang masuk hitungan penuh.
- Transfer (`Transfer Langsung` maupun `Transfer PIC`) dianggap dibayar ketika `tanggal_pembayaran` pada `pengajuan_anggaran_transfer` telah dicatat. Transfer yang tanggal pembayarannya kosong tetap menjadi penyebut, belum menjadi realisasi.
- Kedua metrik mengikuti scope tahun pelajaran aktif dan hanya mencakup pengajuan berstatus `DIAPPROVE_FINANCE`. Jika penyebut belum tersedia, tampilan menunjukkan `—`.

## Panel Monitoring

- **LPJ Berbudget Menunggu Finance** hanya menampilkan LPJ berstatus persetujuan Kepala Unit, yang sudah diajukan ke tahap Finance, dan event induknya memiliki alokasi anggaran positif. Nilai untuk LPJ menggunakan `LpjBudgetHelper::calculateTotalAnggaran()` agar aturan Cash yang telah diambil dan Transfer yang disetujui tetap konsisten dengan proses LPJ.
- **Monitoring Event Berbudget** menampilkan project, unit, jadwal, anggaran perencanaan, dan status project. Event tanpa alokasi anggaran positif dikecualikan.
- Tenggat kepatuhan LPJ tetap mengacu pada aturan H+30 yang sudah ditampilkan di Dashboard Evaluasi Kuartal. Dashboard Finance menyediakan tautan ke halaman itu, tanpa membuat ulang logika evaluasi.
- Tautan Proposal, Monitoring Event, dan Approval LPJ menuju halaman proses yang sudah ada; dashboard tidak menambahkan aksi mutasi.
- Nama event dan project membungkus ke baris berikutnya agar tetap terbaca utuh. Kolom Project tersedia melalui pemilih kolom pada kedua tabel monitoring; pilihan kolom tidak mengubah record atau nilai anggaran yang dihitung.
- Pada matriks Evaluasi Kuartal, role aktif KEUANGAN mulai dari kelompok Kepatuhan LPJ. Pemilih indikator menyediakan kelompok lainnya serta Semua indikator. Pilihan tersebut hanya mengatur kolom layar; ekspor Excel tetap memuat seluruh indikator sesuai filter unit, tahun pelajaran, dan kuartal.

## Akses

Navigasi dan akses langsung halaman dibatasi untuk role aktif `KEUANGAN`. Scoping project/event menggunakan `QueryUtils::applyAccessControl()` agar konteks simulasi unit tetap dihormati.
