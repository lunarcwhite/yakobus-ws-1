# Audit Konsistensi AGENTS.md

## Metadata
- Tanggal: 2026-10-20.
- Pemicu: permintaan pengguna memeriksa kejanggalan AGENTS.md.
- Status: seluruh 10 temuan pada tabel telah ditangani di pedoman. Contoh pengujian bagian 12.F lolos lint; verifikasi runtime tetap menunggu dependensi vendor.
- Cakupan awal: AGENTS.md, 886 baris sebelum perbaikan. Nomor baris tabel adalah snapshot audit awal. Tidak mengaudit seluruh implementasi aplikasi.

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
Perbaiki contoh keamanan terlebih dahulu, kemudian selaraskan kebijakan default, enum, dan test. Pisahkan aturan wajib ringkas dari penjelasan insiden serta contoh implementasi panjang. Perbaikan pedoman kemudian diterapkan bertahap atas instruksi pengguna; rincian dan batas verifikasi dicatat pada bagian tindak lanjut.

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

## Penyelesaian Temuan Tersisa
- Temuan 6: Bagian 9 membedakan kesetaraan schema yang relevan dari DDL identik; adaptasi SQLite/MySQL wajib dicatat. Fitur khusus MySQL wajib diuji pada database test terisolasi atau dilaporkan sebagai blocker.
- Temuan 7: Bagian 1 memperjelas cakupan perubahan aplikasi/test, docs-only, analisis tanpa perubahan file, baseline gagal, serta syarat auto-commit. Full suite tetap wajib untuk perubahan aplikasi/test. Perubahan docs-only memakai pemeriksaan dokumentasi dan mencatat contoh yang belum diuji runtime.
- Temuan 8: Bagian 5 memisahkan aturan tema/layout UI browser dari CSS template cetak yang harus kompatibel dengan renderer dan diverifikasi pada PDF hasil render.
- Temuan 9–10: Rujukan grouping dibetulkan ke 6.E; judul SOP menjadi 4 langkah.
- Konsolidasi tambahan: Bagian 1.B.5 tidak lagi mewajibkan null coalescing untuk semua data; guard eksplisit/nullsafe dibedakan dari default opsional. Bagian 7 menjelaskan bahwa metrik anggaran Execution yang dihapus dari dashboard, sedangkan fase operasional Pelaksanaan tetap berlaku.
Verifikasi perubahan penutup: review diff, konsistensi rujukan bagian, keberadaan tautan laporan/index, lint contoh test bagian 12.F, dan git diff --check. Tidak ada perubahan kode aplikasi dan tidak ada klaim full suite/runtime test lulus. Semua perbaikan ini menyelesaikan temuan pada teks pedoman; implementasi aplikasi dan pengujian runtime tetap merupakan lingkup terpisah.

## Tinjauan Lanjutan Setelah 10 Temuan Awal
Tanggal: 2026-10-20. Status: temuan tambahan terbuka; AGENTS.md belum diubah pada tinjauan ini. Penyelesaian 10 temuan awal tidak berarti seluruh pedoman bebas masalah.
1. Prioritas tinggi, Bagian 12.C: match tab memakai default => null, sehingga nilai activeTab tak dikenal mengembalikan query tanpa filter status. Ini bertentangan dengan larangan silent filter bypass Bagian 13.A. Tolak tab tidak valid secara eksplisit sebelum query dijalankan; ini bukan bukti bypass isolasi organisasi pada aplikasi.
2. Prioritas tinggi, Bagian 8.C: visibilitas tombol dan pemeriksaan organisasi/state machine dibahas, tetapi kewajiban otorisasi ulang di handler setiap mutasi belum eksplisit. Tambahkan pemeriksaan pengguna, peran aktif, organisasi, dan status pada handler/policy; visible/disabled tidak menggantikan validasi server.
3. Prioritas sedang, Bagian 13.A: larangan return false saat otorisasi gagal dievaluasi dapat terbaca sebagai larangan penolakan akses aman. Bedakan fail-closed yang menolak akses dari fallback permisif dan kegagalan teknis yang perlu dilaporkan.
4. Prioritas sedang, Bagian 9: Model::unguard diwajibkan secara global tanpa pasangan reguard atau pemulihan state. Batasi unguard hanya pada fixture yang membutuhkan dan pulihkan state semula agar test berikutnya tidak terpengaruh.
5. Prioritas sedang, Bagian 10.1: pembukaan larangan accessor perlu menegaskan atribut virtual tanpa kolom fisik. Accessor juga dapat mentransformasi kolom fisik; query SQL boleh memakai kolomnya, tetapi SQL tidak mengevaluasi transformasi accessor.
6. Prioritas pemeliharaan: pedoman kini mendekati seribu baris dan memuat banyak contoh/riwayat insiden. Pertimbangkan inti aturan ringkas dengan referensi dokumen rinci; jangan mengubah prioritas atau menghilangkan kewajiban saat memisahkan dokumen.
Metode: review statis pedoman terbaru. Tidak ada perubahan aplikasi atau test runtime; temuan ini adalah masalah contoh/ketegasan aturan, bukan klaim celah aplikasi produksi. vendor/autoload.php kini tersedia saat tinjauan, sehingga blocker dependensi pada langkah sebelumnya adalah catatan historis; runtime contoh filter belum dijalankan ulang.

## Perbaikan Temuan Lanjutan 1–2
Atas instruksi pengguna, Bagian 12.C mengganti default match tab dengan InvalidArgumentException dan menegaskan validasi berlaku meski activeTab diubah langsung. Bagian 12.F mewajibkan test tab kosong/tidak dikenal sebelum record diambil. Bagian 8.C membedakan visibilitas UI dari otorisasi server serta mewajibkan validasi ulang pengguna, peran aktif, akses organisasi, izin operasi/status, dan setiap record bulk action sebelum mutasi/efek samping. Pedoman meminta test panggilan langsung yang melewati UI serta skenario sukses.
Verifikasi: ekspresi match diekstrak langsung dari Markdown, dieksekusi dengan enum proyek dan query double; 4 tab valid beserta filter status/rekap dan 6 input tidak valid lulus (10 skenario). git diff --check lulus. Ini bukan test Livewire atau audit implementasi otorisasi aplikasi. Tidak mengubah app/ atau test aplikasi. Temuan lanjutan 3–6 masih terbuka.

## Perbaikan Temuan Lanjutan 3–4
Bagian 13.A kini membedakan izin permisif tanpa bukti dari penolakan akses fail-closed sesuai kontrak method. return false pada policy dan true pada isReadOnly untuk menolak edit adalah sah. Kegagalan teknis otorisasi tetap harus dipropagasikan/dilaporkan tanpa mengizinkan operasi; Bagian 13.C menegaskan penolakan sah tidak membutuhkan persetujuan fallback.
Bagian 9 tidak lagi mewajibkan unguard global. Gunakan factory/atribut diizinkan atau callback Model::unguarded hanya untuk fixture; kode aplikasi diuji di luar callback. Setup manual harus menyimpan dan memulihkan state awal di finally/teardown, tanpa menelan exception.
Verifikasi: implementasi GuardsAttributes Laravel lokal diperiksa; 8 skenario runtime terhadap Model asli lulus (state awal guarded/unguarded, callback/manual, sukses/exception) dengan pengecekan state dipulihkan dan exception tetap diteruskan. git diff --check lulus. Perubahan hanya pedoman dan laporan; tidak menjalankan suite aplikasi. Temuan lanjutan 5–6 masih terbuka.

## Perbaikan Temuan Lanjutan 5–6
Bagian 10.1 membedakan atribut virtual tanpa kolom fisik dari accessor yang mentransformasi kolom fisik. Query SQL pada kolom fisik tetap sah, tetapi filter/sort database tidak menjalankan transformasi PHP; evaluasi accessor melalui model/Collection jika hasil transformasinya dibutuhkan.
Contoh lengkap memoization bagian 10.6 dan preservasi filter bagian 12 dipindahkan ke docs/alur-phase/pedoman-agent-contoh-teknis.md. AGENTS.md mempertahankan aturan inti, nomor bagian utama, dan kewajiban membaca/menerapkan rincian pada area terkait. Kedua bagian dipindahkan utuh dengan penyesuaian tautan relatif test. Indeks docs diperbarui. Panjang AGENTS.md menjadi 707 baris. Ini peringkasan terarah, bukan penghapusan aturan atau pemisahan seluruh contoh sekaligus.
Verifikasi otomatis terhadap git HEAD membuktikan kedua bagian lama tetap terkandung verbatim pada dokumen pendukung setelah penyesuaian tautan. 17 target tautan lokal AGENTS.md/dokumen pendukung valid; contoh test filter di lokasi baru lolos php -l; git diff --check lulus. Tidak ada perubahan aplikasi dan runtime test Livewire belum diverifikasi. Semua enam temuan lanjutan telah ditangani pada pedoman.
