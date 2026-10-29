# Dashboard Keuangan

Pada dashboard utama, role aktif `KEUANGAN` melihat dua tabel baca-saja: proposal event beranggaran dan LPJ kegiatan beranggaran. Kartu sambutan dan scorecard dashboard utama tetap ditampilkan; widget lain digantikan dua tabel Keuangan. Halaman Dashboard Finance terpisah telah dihapus. Approval dan perubahan transaksi tetap dilakukan pada halaman proses masing-masing.

## Data dan nilai

- Kedua tabel menampilkan seluruh status record proposal atau approval LPJ pada tahun pelajaran aktif. Event tanpa baris anggaran positif pada anggaran aktif maupun snapshot dikecualikan. LPJ yang belum diajukan juga ditampilkan dengan status Belum diajukan. Untuk event bertanggal tunggal, satu frekuensi mewakili LPJ event; event berkala menampilkan setiap frekuensi.
- Proposal menampilkan unit, event, status dan anggaran perencanaan. Project tersedia melalui pemilih kolom. Tautan menuju halaman approval proposal.
- LPJ menampilkan unit, event, status, tanggal pengajuan, cash, transfer dan total untuk LPJ. Project tersedia melalui pemilih kolom dan tautan event menuju rincian LPJ.
- Nilai cash adalah jumlah yang telah diambil; transfer mencakup pengajuan Transfer Langsung dan Transfer PIC yang disetujui Keuangan. Total adalah penjumlahan keduanya, mengikuti `LpjBudgetHelper::calculateTotalAnggaran()`. Transfer disetujui tidak selalu berarti tanggal pembayaran sudah tercatat.
- Perhitungan menggunakan cakupan event untuk event bertanggal tunggal dan cakupan frekuensi untuk event berulang, sesuai helper LPJ. Pilihan kolom hanya memengaruhi tampilan.

## Akses dan keluaran

Pemilihan dashboard mengikuti role aktif, termasuk simulasi role. Query memakai scope tahun pelajaran aktif dan `QueryUtils::applyAccessControl()` untuk menghormati konteks simulasi unit. Tabel dashboard tidak menyediakan ekspor atau cetak; halaman proses dan dokumen resmi mempertahankan filter dan perhitungannya sendiri.

Pada matriks Evaluasi Kuartal, role aktif KEUANGAN mulai dari kelompok Kepatuhan LPJ. Pilihan indikator hanya mengatur kolom layar; ekspor Excel tetap memuat seluruh indikator sesuai filter unit, tahun pelajaran, dan kuartal.
