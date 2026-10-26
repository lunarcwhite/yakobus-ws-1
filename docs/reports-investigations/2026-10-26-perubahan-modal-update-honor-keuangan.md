# Perubahan modal update honor Keuangan

- Tanggal: 26 Oktober 2026 (Asia/Jakarta).
- Pemicu: pengguna menyetujui usulan mengganti edit inline dengan modal Ubah Honor.
- Modul: ApprovalHonorKeuangan; status verifikasi dicatat di bawah.

## Ringkasan

Sebelumnya nominal honor dapat diubah lewat TextInputColumn dan modal Ubah Nominal, sedangkan transport memakai CheckboxColumn. Kedua jalur nominal memiliki handler terpisah. Perubahan ini mengarahkan perubahan fee melalui modal Ubah Honor, yang juga menyediakan opsi transport. Hanya kolom Honor menjadi tampilan uang; CheckboxColumn transport tetap dipertahankan sesuai koreksi pengguna.

## Data dan entitas

PengajuanHonor (`pengajuan_honors`), RekapHonorPerOrang (`rekap_honor_per_orangs`), serta model sumber honor. Tidak ada data produksi atau ID transaksi tertentu yang diubah selama pekerjaan ini. Kolom id, fee, transport, total_amount, status_approval, rekap_honor_per_orang_id dan dibayarkan diperiksa pada migration `2026_06_04_001000_create_pengajuan_honors_table.php` serta `2026_06_04_074500_create_rekap_honor_per_orangs_table.php`. Perubahan lanjutan tabel ditelusuri melalui pencarian migration; tidak ada perubahan skema dalam pekerjaan ini.

## Kronologi dan audit trail

Audit statis sebelumnya menemukan duplikasi jalur edit nominal. Pada 26 Oktober 2026 pengguna menyetujui implementasi modal dan menegaskan bahwa kolom Transport harus tetap CheckboxColumn. Pengguna juga meminta toggle modal terisi nilai awal. Baseline dua file test honor lulus 13 test / 67 assertion. Tidak dilakukan pemeriksaan log aktivitas produksi. Mutasi aplikasi tetap melewati event model dan observer global yang sudah tersedia.

## Akar masalah

Duplikasi kontrol input menciptakan dua jalur untuk fee dengan normalisasi terpisah dan pemeriksaan pembayaran saat render. Modal lama belum memeriksa ulang pembayaran saat handler dieksekusi. Tidak ada pengukuran yang membuktikan TextInputColumn sendiri merupakan masalah performa.

Setelah perubahan awal pengguna melaporkan modal record berikutnya menampilkan konteks record pertama. Pengujian tambahan mereproduksi kebocoran konteks komponen form: dua clone action memakai instance field yang sama ketika schema didaftarkan sebagai array statis. Schema untuk record kedua mengikat ulang container field milik record pertama (total 110000 terbaca 280000). Schema diubah menjadi factory closure yang membuat instance field baru setiap evaluasi. Test Livewire membuka A → B, menyimpan B, lalu membuka ulang A → B; A harus tidak berubah dan B menampilkan nilai tersimpan yang baru. Test isolasi antar-clone gagal sebelum perbaikan dan lulus sesudahnya.

## Perubahan

Pengguna kemudian menegaskan bahwa seluruh tombol pada banyak halaman mengalami gejala sama. Investigasi pusat mereproduksi handler tombol Beta membawa recordKey Alpha karena grup dibentuk setelah mounted action diselesaikan. Perbaikan utama dilakukan pada urutan pembentukan grup di Table; workaround render penuh khusus honor dihapus. Lihat [investigasi grouping pusat](2026-10-26-investigasi-record-aksi-tabel-tertahan.md). Factory schema di atas hanya menyelesaikan isolasi field dan tidak dianggap cukup untuk menyelesaikan bug global.

- Kolom Honor memakai TextColumn uang; CheckboxColumn Transport dan aturan disabled semula dipertahankan.
- Nama action `edit_nominal` dipertahankan; label Ubah Honor, tombol Simpan.
- Modal menampilkan konteks record, periode, total tersimpan, input fee dan transport. Form dimuat dari record terbaru saat dibuka; toggle memiliki default berbasis record serta isian boolean eksplisit.
- Schema form dibuat lewat closure agar field tidak dibagi antar-clone action/record.
- Handler memeriksa role aktif, validasi, status server dan pembayaran terbaru dalam transaksi. KEUANGAN/SUPER_ADMIN mempunyai wewenang lintas unit; role lain ditolak.
- Model hooks tetap memperbarui total, rekap, sumber honor dan cache.
- Pengelompokan aksi, filter dan ekspor tidak diubah. Perapian duplikasi cache/query lain berada di luar cakupan.

## Verifikasi

Hasil akhir setelah perbaikan grouping pusat: targeted **560 test / 3.570 assertion lulus**; full suite `php artisan test --compact` **1.697 test / 9.928 assertion lulus**, tanpa failure/error. Detail reproduksi request browser dan hasil suite ada di laporan grouping pusat. Run suite sebelumnya dihentikan karena kode masih dikoreksi, sehingga bukan bukti verifikasi versi akhir.

Test targeted mencakup schema modal dan closure tampilan, role yang berhak/tidak berhak, pergantian role aktif, guest, status di luar lingkup, nominal tidak valid, nol, transport aktif/nonaktif, pembayaran berubah sesudah modal dibuka, total rekap, sumber honor, preview HTML serta PDF aktual setelah penyimpanan. Lifecycle mount modal juga dieksekusi untuk membuktikan toggle terisi false/true dan mengambil ulang perubahan transport yang dibuat melalui record lain. Regresi terkait setelah koreksi checkbox dan isolasi schema: **62 test lulus / 272 assertion**. Hasil akhir full suite dicatat setelah eksekusi selesai; run sebelumnya dihentikan ketika kode dikoreksi agar suite diulang pada kode final.

Keterbatasan: test menggunakan SQLite. Perilaku persaingan transaksi/row lock MySQL belum diuji pada database MySQL terisolasi. Pemeriksaan visual modal pada browser dengan login nyata dicoba melalui Firefox, tetapi alat computer-use menghentikan akses karena dukungan kebijakan URL browser Windows belum tersedia. Tidak ada aksi UI dijalankan atau data nyata disimpan melalui browser. Tidak ada jalur Excel langsung pada halaman ApprovalHonorKeuangan; pembaca laporan menggunakan data PengajuanHonor yang sama.
