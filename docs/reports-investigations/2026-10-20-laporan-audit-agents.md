# Audit Konsistensi AGENTS.md

## Metadata
- Tanggal: 2026-10-20.
- Pemicu: permintaan pengguna memeriksa kejanggalan AGENTS.md.
- Status: temuan 1–5 diperbaiki pada pedoman; contoh pengujian bagian 12.F lolos lint, verifikasi runtime menunggu dependensi vendor. Temuan lain belum diubah.
- Cakupan: AGENTS.md, 886 baris. Tidak mengaudit seluruh implementasi aplikasi.

## Ringkasan
Pedoman memiliki tujuan baik tetapi beberapa contoh justru melanggar aturan lain. Prioritas utama adalah contoh otorisasi null, default finansial, konversi enum, dan test preservasi filter yang dapat lulus tanpa menjalankan cabang relevan.

## Objek dan Bukti
| Lokasi AGENTS.md | Temuan | Rekomendasi |
|---|---|---|
| 505–527 | Contoh kepemilikan membandingkan ID nullable. null == null bernilai true; null !== null bernilai false sehingga isReadOnly dapat mengizinkan edit ketika kedua ID kosong. | Wajib autentikasi dan employee ID non-null sebelum membandingkan kepemilikan. |
| 551–564 vs 754–776 | Default faktor 1 dan harga 0 diwajibkan, sementara default palsu untuk data finansial dilarang dan membutuhkan persetujuan. | Bedakan default domain sah, data opsional, dan data wajib yang hilang. |
| 570–577 | Casting status ke int mengubah null, string kosong, dan string nonnumerik menjadi 0 sebelum tryFrom; bisa menghasilkan enum valid yang keliru. | Validasi tipe, null, dan domain sebelum konversi enum. |
| 728–745 vs 659–673 | Test membuat halaman dengan new tanpa boot tabel; guard isset melewati seluruh logika preservasi. Nama test menyebut sync tetapi tidak memanggil sync. | Boot komponen melalui Livewire dan uji tab serta sync secara nyata. |
| 39 vs 370–372 | Bagian awal membolehkan migration atau fillable; bagian rinci meminta keduanya. Fillable bukan bukti keberadaan kolom. | Jadikan migration/schema otoritatif; model sebagai referensi relasi. |
| 324 | Skema SQLite diwajibkan 100% identik dengan produksi MySQL tanpa membedakan nama kolom dan perbedaan dialek. | Wajib kesetaraan kolom relevan dan constraint yang diuji; dokumentasikan perbedaan engine. |
| 9 vs 60–68 | Scope awal perubahan app/, tetapi penyelesaian dan auto-commit menyebut semua task; tidak jelas untuk docs-only atau baseline yang sudah gagal. | Tetapkan scope commit dan prosedur baseline gagal, tanpa memperbaiki modul lain di luar task. |
| 128–135 | Semua view kustom termasuk PDF diwajibkan dark mode dan Grid/Flex tanpa membedakan kemampuan renderer. | Pisahkan aturan UI browser dan dokumen cetak menurut renderer. |
| 170 | Referensi Rule 6.D keliru; contoh grouping ada pada 6.E. | Koreksi referensi. |
| 487–492 | Judul SOP 3 langkah berisi 4 langkah. | Koreksi judul. |

## Kronologi dan Forensik
AGENTS.md dibaca untuk memeriksa konsistensi internal dan contoh kode. Tidak ada investigasi transaksi, akses database produksi, atau mutasi data aplikasi; audit trail transaksi tidak relevan.

## Akar Masalah
Aturan tampak bertambah dari insiden spesifik tanpa konsolidasi cakupan dan pengecualian. Null safety disamakan dengan validasi bisnis dan keamanan; contoh unit test tidak memverifikasi lifecycle yang diwajibkan.

## Solusi yang Diusulkan
Perbaiki contoh keamanan terlebih dahulu, kemudian selaraskan kebijakan default, enum, dan test. Pisahkan aturan wajib ringkas dari penjelasan insiden serta contoh implementasi panjang. AGENTS.md belum diubah karena permintaan saat ini adalah pemeriksaan.

## Verifikasi
Pembacaan statis terhadap pedoman dan alur cabang contoh kode. Tidak menjalankan PHP test suite karena tidak mengubah kode aplikasi. Laporan ini tidak membuktikan keberadaan celah yang sama pada aplikasi produksi.

## Tindak Lanjut Pertama
Contoh bagian 11.A telah diperbaiki: pengguna dan owner wajib tersedia, bypass Super Admin dievaluasi setelah guard tersebut, dan kepemilikan membutuhkan kedua ID non-null dengan perbandingan ketat. Verifikasi ekspresi PHP: 5 skenario lulus (kedua ID null, salah satu null, ID berbeda, ID sama). git diff --check lulus. Tidak ada perubahan app/; suite aplikasi tidak dijalankan. Referensi nomor baris pada tabel temuan adalah snapshot sebelum perubahan.

## Tindak Lanjut Kedua
Bagian 11.C kini mewajibkan validasi operand wajib sebelum kalkulasi, menghapus contoh default faktor 1/harga 0, dan membedakan SUM himpunan kosong dari AVG/value yang tidak tersedia. Default domain terdokumentasi serta placeholder tampilan opsional dibedakan dari fallback baru; Bagian 13.A merujuk batasan yang sama. Contoh PHP diekstrak langsung dari Markdown dan dieksekusi: 8 skenario lulus (operand lengkap, nol numerik/string, null, kosong, teks, boolean, dan model null). git diff --check lulus. Tidak ada perubahan aplikasi atau aturan nominal bisnis; suite aplikasi tidak dijalankan.

## Tindak Lanjut Ketiga
Bagian 11.D menghapus casting integer pada status mentah. Contoh menerima instance StatusApprovalProposal, integer case sah, atau string persis backing value case; input lain menghasilkan DomainException. Status nullable harus ditangani eksplisit sesuai kontrak. Penjelasan ValueError/TypeError dibedakan dan tryFrom tidak lagi dianggap pengganti validasi tipe. Contoh diekstrak dari Markdown, diberi import enum pada lingkup eval, dan dieksekusi terhadap enum proyek melalui vendor/autoload.php: 58 skenario lulus (13 case dalam 3 bentuk, 18 input tidak valid, record null). Tidak ada perubahan app/; suite aplikasi tidak dijalankan.

## Tindak Lanjut Keempat
Bagian 12.F mengganti contoh halaman tanpa boot dengan contoh terarah ApprovalHonorKeuangan yang mem-boot tabel, memastikan instans tabel tersedia, memanggil selectTab dan memeriksa binding status sebelum/sesudah tab, lalu memasang cache completed dan memanggil checkSyncStatus. Assert mencakup preservasi filter, isSyncing false, dan pembersihan cache; finally mengisolasi cache. Prasyarat fixture dan pengguna KEUANGAN disebut eksplisit. Pedoman juga mewajibkan fixture record cocok/tidak cocok serta test Livewire untuk membuktikan data terfilter, bukan hanya state filter. Tidak ada perubahan app/ atau test aplikasi.
Verifikasi: contoh diekstrak dari Markdown dan php -l lulus; git diff --check lulus. Percobaan targeted test Ws2HonorFixDataServiceTest (booted table/dynamic query) tidak dapat dimulai karena vendor/autoload.php tidak tersedia. Tidak ada klaim runtime test lulus dan dependensi tidak diinstal dalam perubahan dokumentasi ini.

## Tindak Lanjut Kelima
Bagian 1.B.4, 10.1, dan 10.4 diselaraskan: migration/schema beserta perubahan lanjutannya menjadi bukti struktur, sedangkan fillable, cast, accessor, dan relasi hanya referensi model. SOP membedakan kolom FK dari constraint FK serta schema repository dari kondisi database yang sedang berjalan. Jika bukti tidak lengkap atau ada indikasi drift, inspeksi read-only pada koneksi relevan dilakukan hanya jika akses tersedia dan diizinkan; keterbatasan dilaporkan tanpa menebak atau mengubah schema. Tidak ada perubahan query, migration, model, atau aplikasi.
Verifikasi: review diff ketiga bagian dan pencarian seluruh referensi fillable/migration pada AGENTS.md; git diff --check lulus. Test aplikasi tidak dijalankan untuk perubahan teks pedoman ini. Ketentuan kesetaraan schema test SQLite/MySQL adalah temuan terpisah yang belum diubah.
