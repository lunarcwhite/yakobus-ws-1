# Investigasi Simpan Draf Event Tambahan

## Metadata
Tanggal: 2026-11-16. Pemicu: pengguna melaporkan spinner setelah klik Simpan Draf tanpa hasil terlihat meskipun merasa seluruh isian telah lengkap. Modul: Pengajuan Event Tambahan. Status: celah pesan validasi diperbaiki; penyebab penolakan pada isian pengguna belum terkonfirmasi langsung.

## Ringkasan
Test aksi saveDraft dengan isian lengkap berhasil menyimpan dan mengalihkan ke detail, baik dengan maupun tanpa anggaran. Reproduksi kegagalan validasi menunjukkan tidak adanya ringkasan penolakan yang jelas. Validasi mapper/service memakai path tanpa awalan data, sedangkan form menggunakan state data; sebagian kesalahan server tidak terhubung dengan field form. Sumber Dana belum diberi tanda wajib di UI meskipun mapper mewajibkannya.

## Entitas terdampak
AjukanEventTambahan, EventTambahanBudgetFormData, ProjectBudgetCategoryFields dan pengajuan_event_tambahan. Tidak membuat atau mengubah pengajuan pada database pengguna. Pengujian menggunakan fixture terisolasi.

## Kronologi dan jejak aktivitas
Pemeriksaan sebelumnya terhenti karena alat browser tidak dapat memastikan URL aktif. Pemeriksaan lanjutan memakai kode dan Livewire tests. Tidak ada bukti log mutasi pada data pengguna yang dipakai untuk menyimpulkan penyebab spesifik. ValidationException biasa tidak menjadi bukti kegagalan teknis pada log aplikasi.

## Akar masalah yang terkonfirmasi
Form belum menyediakan ringkasan kesalahan di dekat tombol. Sebagian validasi dijalankan setelah getState oleh mapper/service dengan path data_event atau budgetCategory, tanpa prefix data. Penolakan dapat tampak seperti klik yang tidak bereaksi. Reproduksi dengan alasan kosong gagal menampilkan ringkasan sebelum perbaikan. Reproduksi dua hari BiWeekly yang sama membuktikan error service harus diarahkan kembali ke data.data_event.hari2. Ini belum membuktikan pengguna mengalami aturan validasi yang sama.

## Perbaikan
Save menangkap hanya ValidationException, menormalkan path field, menampilkan notifikasi persisten dan melempar ulang validasi. Tidak menelan exception teknis, tidak melonggarkan validasi dan tidak membuat fallback. Blade menampilkan daftar kesalahan ter-escape dengan role alert di dekat tombol; isian tetap tersedia. Sumber Dana ditandai wajib pada mode pengajuan, tanpa mengubah syarat form anggaran Program Kerja. Save yang berhasil tetap memberi notifikasi sukses dan redirect.

## Verifikasi
Baseline: EventTambahanBudgetFormTest dan EventTambahanPageAccessTest, 8 lulus. Reproduksi sebelum fix: EventTambahanDraftSaveTest, 2 lulus dan 1 gagal karena ringkasan penolakan tidak ada. Setelah fix: EventTambahanDraftSaveTest, EventTambahanBudgetFormTest dan EventTambahanPageAccessTest, 12 lulus (104 assertions). Cakupan: penyimpanan draf dengan/tanpa anggaran, penolakan yang terlihat, data tetap utuh, koreksi lalu simpan ulang, rollback tanpa pengajuan setengah jadi dan akses lintas unit. Full suite tidak dijalankan sesuai arahan pengguna. Browser pengguna belum diverifikasi langsung.

## Kanal hilir dan pembaruan pengguna
Tidak mengubah query, kalkulasi atau kontrak laporan PDF/Excel/API. Data valid tetap melewati service dan transaksi yang sama. Panduan diselaraskan. Materi Apa yang Baru: judul Pesan kegagalan Simpan Draf kini terlihat; kategori Perbaikan; modul Event Tambahan; sasaran UNIT/PIC; manfaat penolakan menampilkan alasan tanpa menghilangkan isian. Langkah: baca daftar kesalahan, perbaiki lalu simpan ulang. Panduan: ../panduan-pengguna/event-tambahan.md. Tanggal berlaku setelah tersedia di lingkungan tujuan; status teks disiapkan, belum dibuat/diterbitkan. Tidak ada perubahan registry tujuan.
