# Kajian Panduan Sistem dan Bantuan per Halaman

- Tanggal: 28 Oktober 2026.
- Pemicu: permintaan pengguna untuk menganalisis PanduanSistem dan merancang panduan di setiap halaman.
- Status: kajian kode selesai; rancangan pengembangan belum diimplementasikan.
- Cakupan: halaman panduan, registry, komponen bantuan, pemakaian di halaman pencairan, dokumentasi dan test terkait.

## 1. Ringkasan eksekutif

Panduan di dalam sistem sangat sesuai dengan aplikasi yang memiliki banyak peran, fase kegiatan dan tahapan persetujuan. Rekomendasi utama adalah mempertahankan pusat panduan, lalu menyediakan tombol **Panduan halaman ini** dengan panel samping yang berisi petunjuk operasional sesuai halaman, tugas dan peran aktif. Petunjuk singkat pada field melengkapi keduanya.

Fondasi sudah tersedia. Hambatan terbesar adalah cakupan pemasangan yang masih terbatas dan konten yang berorientasi pada dokumentasi teknis. Menambah tombol di seluruh halaman saja belum cukup; daftar, form pembuatan, detail, persetujuan dan modal memerlukan konteks bantuan yang berbeda.

## 2. Identifikasi komponen

| Komponen | Bukti dan fungsi saat ini |
|---|---|
| [PanduanSistem](../../app/Filament/Pages/Panduan/PanduanSistem.php) | State pencarian/kategori/peran/topik, akses pengguna terautentikasi, menerima query topic dan category |
| [PanduanRegistry](../../app/Services/Panduan/PanduanRegistry.php) | Katalog topik, ringkasan, peran, quick takeaways, pemuatan Markdown, TOC, pencarian metadata |
| [View pusat panduan](../../resources/views/filament/pages/panduan/panduan-sistem.blade.php) | Daftar topik, pembaca artikel, daftar isi, navigasi sebelumnya/selanjutnya, Mermaid |
| [ContextualHelpAction](../../app/Utils/Help/ContextualHelpAction.php) | Action reusable untuk membuka slide-over |
| [View panel bantuan](../../resources/views/filament/components/panduan/contextual-modal.blade.php) | Peran terkait, poin utama dan tautan artikel lengkap |
| [Daftar pencairan](../../app/Filament/Resources/PengajuanPencairanAnggarans/Pages/ListPengajuanPencairanAnggarans.php) | Satu pemakaian helper yang ditemukan melalui pencarian kode aplikasi |
| [Arsitektur panduan](../alur-phase/alur_pusat_panduan_sistem.md) | Dokumentasi implementasi yang sudah tersedia |

Tidak ada record transaksi, unit atau data finansial yang diubah maupun diperiksa. Tidak ada kebutuhan perubahan schema database dalam kajian ini.

## 3. Kronologi dan batas pemeriksaan

1. Membaca halaman, registry, view dan helper serta menelusuri pemakaiannya.
2. Membandingkan ringkasan yang ditampilkan dengan bentuk dokumen sumber dan cakupan test.
3. Menjalankan test panduan yang sudah tersedia.
4. Menyusun rekomendasi; kode aplikasi tidak diubah.

Kajian tidak memeriksa activity log karena tidak sedang menyelidiki mutasi transaksi. Tampilan browser, interaksi keyboard, responsivitas dan keamanan HTML runtime belum diuji. Temuan renderer dan navigasi di bawah berasal dari pembacaan kode.

## 4. Analisis kondisi saat ini

### Fondasi yang layak dipertahankan

- Pemisahan Page, registry dan view sudah memungkinkan bantuan reusable.
- Panel samping memungkinkan pengguna membaca bantuan sambil tetap berada pada pekerjaan.
- Topik memiliki ringkasan dan poin utama sehingga tidak harus langsung membaca artikel panjang.
- Katalog pusat menyediakan pencarian dan kategori; test memeriksa keberadaan file sumber.

### Kesenjangan pengalaman pengguna

1. **Cakupan halaman:** pencarian ContextualHelpAction di app/ hanya menemukan pemasangan pada daftar pencairan. Belum ada pemetaan eksplisit semua halaman ke panduannya.
2. **Isi teknis:** artikel mengambil docs/alur-phase/ secara utuh. Contoh dokumen persiapan menjelaskan enum, helper, path file dan state machine. Informasi ini berguna bagi pengembang, tetapi pengguna membutuhkan urutan klik, syarat data, hasil dan penanganan kendala.
3. **Peran:** mount membaca peran aktif, tetapi blok sesudahnya tidak mengubah state atau isi bantuan. Filter peran hanya menyaring daftar topik; artikel dan quick takeaways belum memiliki langkah khusus untuk tiap peran.
4. **Pencarian:** searchTopics memeriksa judul, ringkasan, kategori dan daftar peran, belum isi artikel atau sinonim kendala pengguna.
5. **Konteks:** topik fase-persiapan terlalu luas bila dipakai untuk semua halaman persiapan. Pengajuan oleh PIC dan verifikasi oleh Keuangan perlu langkah berbeda walaupun terkait fase yang sama.
6. **Pemeliharaan:** ringkasan/quick takeaways berada di PHP sementara penjelasan rinci di Markdown. Mengambil dokumen secara dinamis belum menjamin seluruh narasi tetap sinkron.

### Perbaikan teknis yang perlu dijadwalkan

- extractToc menghapus akhiran dalam kurung, sedangkan renderMarkdown membuat slug dari teks heading lengkap. Heading seperti Mekanisme Penyelesaian Fase Persiapan (Progress Score) berpotensi menghasilkan target anchor berbeda. Gunakan satu mekanisme pembentukan ID dan tangani heading berulang.
- selectTopic belum memperbarui URL. Query topic dibaca saat mount, sehingga tautan salinan dan refresh setelah pergantian topik belum mengikuti topik terbaru.
- setCategory dan setRole menerima nilai tanpa validasi domain; parameter query non-string juga perlu diuji. Invalid input sebaiknya ditangani secara eksplisit.
- Tautan lengkap pada panel memakai path /admin/panduan-sistem yang ditulis langsung. Gunakan URL Page/panel yang terpusat saat pengembangan berikutnya.
- renderMarkdown memakai Str::markdown tanpa opsi sanitasi eksplisit di method tersebut, dan Mermaid memakai securityLevel loose. Tinjau batas kepercayaan konten sebelum memperluas sumber/editor; kajian ini tidak membuktikan eksploitasi XSS.
- Mermaid diimpor dari CDN. Pertimbangkan aset lokal mengikuti build aplikasi dan uji pergantian topik/tema serta kegagalan render.
- Item pemilih topik menggunakan div dengan wire:click. Gunakan kontrol semantik yang dapat dioperasikan lewat keyboard.
- Filter peran tidak sama dengan otorisasi artikel. Tetapkan apakah artikel teknis/admin boleh dibaca semua pengguna terautentikasi; metadata roles saat ini bukan pembatas akses.

## 5. Rancangan yang direkomendasikan

### Tiga lapisan bantuan

| Lapisan | Lokasi | Isi |
|---|---|---|
| Petunjuk singkat | Field atau area tindakan yang rawan salah | Format input, arti status, syarat tombol, cakupan filter/ekspor |
| Panduan halaman ini | Tombol konsisten di header halaman, membuka panel samping | Tujuan, persiapan, langkah kerja, hasil, kendala dan topik terkait |
| Pusat panduan | Menu Panduan Sistem | Pencarian lintas modul, pembelajaran menyeluruh, istilah dan alur antarhalaman |

Tombol bantuan sebaiknya tampil langsung dengan nama dan posisi konsisten. Hindari membuka panel otomatis berulang kali. Pada layar kecil, panel dapat memakai lebar penuh. Pertahankan isian form dan filter ketika bantuan dibuka atau ditutup. Tabel detail atau modal yang memiliki tugas tersendiri perlu bantuan pada konteks itu, tanpa menumpuk modal yang membingungkan.

### Struktur isi setiap panduan halaman

1. Tujuan halaman dan pengguna yang mengerjakan tugas.
2. Data/dokumen yang perlu disiapkan.
3. Tiga sampai tujuh langkah dengan nama menu, tab dan tombol yang sesuai aplikasi.
4. Hasil setelah tindakan serta pihak yang memproses berikutnya.
5. Kendala umum, misalnya data tidak muncul, tombol tidak tersedia atau pengajuan perlu revisi.
6. Penjelasan filter dan keluaran cetak/ekspor, jika tersedia.
7. Panduan terkait, penanggung jawab konten dan tanggal verifikasi.

Contoh editorial untuk daftar approval pencairan: jelaskan cara memilih antrean, membuka pengajuan, memeriksa dokumen dan nominal, mengambil keputusan sesuai wewenang, serta memantau hasilnya. Nama tombol, syarat persetujuan dan tahap berikutnya harus diverifikasi pada action asli sebelum contoh dijadikan panduan produksi.

### Arsitektur dan konten

- Perluas registry yang ada dengan pemetaan **halaman + jenis tugas + peran aktif** ke artikel/section yang ditentukan secara eksplisit. Jangan menebak topik dari nama class atau URL.
- Pertahankan satu komponen panel bantuan untuk seluruh aplikasi. Gunakan integrasi terpusat untuk konsistensi presentasi, dengan pemetaan isi yang tetap eksplisit per halaman.
- Pisahkan panduan operasional dari uraian implementasi. docs/alur-phase/ tetap menjadi sumber aturan bisnis; konten pengguna merujuk aturan tersebut dengan bahasa tugas. Perubahan proses wajib meninjau kedua dokumen, bukan menjanjikan sinkronisasi otomatis dua narasi berbeda.
- Mulai dari file versioned dalam repository. Editor database/CMS dapat dievaluasi bila pengelolaan oleh staf nonteknis sudah menjadi kebutuhan nyata; jika dibuat, diperlukan proses tinjau dan publikasi.
- Gunakan role resmi aplikasi ketika menyusun pemetaan, termasuk penilaian PLH/DIREKTUR dan mode gabungan. Jangan menyalin asumsi label filter saat ini tanpa audit role.
- Panduan statis diterapkan lebih dahulu. Penjelasan dinamis berdasarkan status record merupakan tahap lanjutan dan harus memakai policy serta scope yang sama dengan tindakan aslinya.
- Halaman tanpa pemetaan harus dicatat sebagai belum tercakup dan terdeteksi oleh pemeriksaan kelengkapan; jangan menampilkan artikel generik seolah-olah sudah sesuai konteks.

### Tahapan pelaksanaan

1. Inventaris halaman per role: daftar, create/edit, detail, approval, tab dan modal penting; catat tindakan, filter dan keluaran dokumen.
2. Pilot satu alur lengkap pencairan: pengajuan PIC, approval Keuangan dan pencatatan transfer/pengambilan. Validasi isi bersama pengguna sebenarnya.
3. Rapikan registry, URL, TOC dan komponen bersama berdasarkan hasil pilot.
4. Perluas ke Perencanaan, LPJ, Cash In, Defisit dan Honor sesuai kebutuhan bantuan tertinggi.
5. Tambahkan pemeriksaan cakupan dan jadikan pembaruan panduan bagian wajib setiap perubahan fitur.

Tur interaktif dan chatbot dapat dievaluasi setelah isi dasar akurat. Keduanya menambah pemeliharaan dan belum diperlukan untuk mencapai tujuan awal pengguna.

## 6. Verifikasi dan kriteria penerimaan

Perintah yang dijalankan:

    php artisan test tests/Unit/Panduan/PanduanRegistryTest.php tests/Feature/Panduan/PanduanSistemTest.php --compact

Hasil: **9 test lulus, 151 assertion**. Ini memverifikasi cakupan test yang ada, bukan seluruh halaman atau seluruh rekomendasi. Full suite tidak dijalankan karena perubahan hanya berupa laporan; tidak ada perubahan perilaku aplikasi.

Saat implementasi, tambahkan test untuk pemetaan halaman, peran, input invalid, deep link/refresh, konsistensi anchor, artikel hilang dan render action nyata. Periksa browser pada tema terang/gelap, mobile, keyboard, serta form yang belum disimpan. Bantuan tidak boleh mereset filter atau melakukan mutasi transaksi. Bila panduan menjelaskan PDF/Excel, verifikasi informasi terhadap keluaran asli dan cakupan filter yang sebenarnya.

Usulan dalam laporan ini belum diuji runtime dan tidak menyatakan fitur bantuan per halaman telah selesai.
