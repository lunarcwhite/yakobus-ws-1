# Rincian cetak rekap Project, Event dan Tanggal Frekuensi

## Kebutuhan dan keputusan

Rekap yang hanya mengelompokkan project sulit dicocokkan dengan pengajuan dan LPJ yang sudah berada pada event/frekuensi. Ditambahkan pilihan **Tingkat Rincian** pada form rekap: Project (awal), Event, Tanggal Frekuensi. Ringkasan project dipertahankan sebagai ikhtisar; rincian muncul di bawahnya. Pilihan rincian tidak mengubah dataset atau total fase.

Input `detail_level` divalidasi di controller, termasuk menolak array dan pilihan tidak dikenal dengan HTTP 422. Kontrol berada dalam `filterForm`, sehingga parameter ikut pada URL ekspor yang dibentuk dari FormData. Tidak ada endpoint baru dan tidak ada perubahan state machine approval.

## Implementasi dan kontrak nominal

- [RekapBudgetDetails](../../app/Services/Budget/RekapBudgetDetails.php) menggunakan project/event terpilih dan agregat batch yang sudah ada; memeriksa ACL kembali dan menolak ketidakcocokan total/FK.
- Tingkat Event menunjukkan kontribusi setiap event. Tingkat Frekuensi mengelompokkan rincian pengajuan/realisasi menurut FK aktual, disertai referensi dan status.
- Design/Planning tetap RAB event, termasuk jika pilihan rincian Frekuensi aktif. Tidak ada pembagian atau penggandaan RAB menurut banyak jadwal.
- Pengajuan tanpa frekuensi diberi cakupan tingkat event. Honor event dikelompokkan menurut bulan/tahun administrasinya. Honor ekskur tetap di tingkat project, honor terpusat di luar project. Tidak ada nominal yang dipaksakan masuk ke tanggal tertentu.
- Preparation tetap Cash proporsional pengambilan + rincian non-Cash + honor sesuai aturan yang sudah berlaku. Reporting tetap LPJ dan honor sesuai approval. Cash In/Defisit tetap pada rekonsiliasi terpisah.
- HTML dan PDF memakai partial hierarki yang sama. Header memuat project dan referensi transaksi memuat ID project/event, sehingga konteks tidak bergantung pada pengulangan header oleh renderer PDF. Kolom jenis/referensi digabung untuk keterbacaan. Tabel memakai Vanilla CSS, variabel tema layar dan aturan PDF terpisah; teks utuh tanpa pengecilan font untuk memaksakan kolom.
- [Workbook Excel](../../app/Exports/RekapProgramKerjaWorkbook.php) memuat Ringkasan Project dan Rincian Event/Frekuensi. Sheet rincian hanya baris nominal dasar dan grand total, tanpa subtotal antara. Nilai numerik kolom H dapat dijumlahkan tanpa menggandakan subtotal. Teks judul/referensi dipertahankan literal; summary exporter juga melindungi teks berawalan `=`.

Service hanya membaca data. Relasi jadwal untuk formatter dimuat batch dan disimpan sebagai relasi Eloquent, bukan atribut SQL/cache buatan. Tidak ada cache nominal lintas request. Format tanggal memakai helper pusat, termasuk perbedaan jadwal single/multi-tanggal.

## Temuan filter tahun historis

Test tambahan dengan tahun aktif berbeda dari tahun pilihan menemukan event historis hilang: `applyFilters()` pada keberadaan RAB/snapshot masih membawa scope tahun aktif pada model anggaran. Relasi tersebut kini melepas scope tahun aktif, mengikuti event/project pada query induk. Hanya scope tahun yang diubah; ACL, filter sumber dan investasi dipertahankan.

Fixture historis peran SUPER_ADMIN mengunci nominal LPJ Rp1.085.500 pada tahun pilihan, kemudian Rp123,45678 setelah mutasi fixture; keduanya terbaca pada request berikutnya. QueryUtils dan aturan otorisasi role tidak direfaktor pada pekerjaan ini.

Verifikasi kolom/FK mengacu migration pengajuan/rincian, realisasi beserta perubahan `id_anggaran_program_kerja`, `2026_06_02_112500_add_id_anggaran_program_kerja_to_rincian_honor_table`, serta `2026_02_25_131209_create_tanggal_frekuensi_pelaksanaan_projects_table`. Nama FK tetap `id_tgl_frekuensi` pada pengajuan/realisasi/LPJ. Audit schema aktual sebelumnya juga menjadi bukti pendukung; tidak ada migration baru.

## Pengujian dan bukti database aktual

- Baseline: **67 test, 336 assertion lulus**.
- Targeted final: **150 test, 1.256 assertion lulus**: empat fase, tiga sumber utama, dua pilihan approval, kesamaan tiga tingkat, kasus 7 KAIH, pengajuan tanpa frekuensi, honor bulanan/project/terpusat, tahun historis, pembacaan terbaru, query batch, FK tidak sesuai, hasil kosong, validasi parameter, PDF, dua sheet Excel dan akses unit.
- Fixture rekap dipindahkan tanpa perubahan isi ke `tests/Fixtures/RekapBudgetFixture.php` agar test lama dan test baru bisa dijalankan sendiri-sendiri.
- Test rincian akhir: **41 test, 366 assertion lulus**, termasuk penolakan project tanpa event yang tidak diotorisasi. Builder memeriksa ACL project dan event.
- Audit database lokal aktual dalam transaksi READ ONLY dan rollback: **48 perbandingan Event/Frekuensi** terhadap Project, ditambah 24 pembacaan acuan Project. Empat fase × tiga sumber × dua pilihan approval; seluruh scope project dan total cocok.
- Semua sumber, approval aktif: 185 project / 375 event. Preparation Rp1.203.896.926 dan Reporting Rp502.879.542 pada ketiga tingkat.
- Empat workbook aktual dibuka ulang: Event memuat 381 baris nominal untuk masing-masing fase; Frekuensi memuat 648 baris Preparation dan 363 baris Reporting. Sel nominal bertipe numerik dan jumlah baris dasar cocok dengan grand total.
- Kasus event #706: Reporting hanya frekuensi #35966 (31 Agustus 2026), nota #339/#340/#341 berjumlah Rp1.085.500 pada approval aktif. Preparation frekuensi #35966/#35967/#35968 berjumlah Rp3.937.500. Rincian tidak mengulang honor ke frekuensi.
- Full suite: **1.878 test, 11.189 assertion lulus**, nol failure/error; `php artisan test --parallel --processes=4 --compact`, durasi run penutup 413,01 detik. Setiap worker menggunakan lingkungan database testing terpisah.
- Peninjauan PDF final: Preparation Frekuensi 150 halaman, Reporting Frekuensi 117 halaman, Reporting Event 64 halaman untuk seluruh unit. Pemeriksaan teks seluruh bagian rincian tidak menemukan halaman bertransaksi tanpa identitas project. Raster halaman 7 KAIH dan lanjutan ditinjau: nominal/referensi utuh, tidak tumpang tindih. Jumlah halaman memang besar pada rincian seluruh unit; tidak ada pemotongan data/pengecilan font.

[Bukti terstruktur](2026-10-28-bukti-rincian-rekap-budget.json) memuat 48 perbandingan, jumlah baris workbook, cakupan, waktu/query per request audit dan rincian event #706. Waktu/query berasal dari proses audit dengan metadata yang sudah hangat, sehingga bukan pembanding langsung benchmark request dingin sebelumnya.

Artefak lokal di `storage/framework/testing/rekap-level-proof/`: HTML, PDF, dua sheet XLSX, hasil perbandingan, serta rincian kasus #706. Log baseline/targeted/full berada di `storage/framework/testing/rekap-level-*.log`.

## Batas verifikasi

Browser awalnya melaporkan `ERR_CONNECTION_REFUSED` ke localhost. Setelah server sementara dijalankan, pembacaan tab error ditolak kebijakan URL Browser Use. Tidak ada bypass; server sementara sudah dihentikan. Interaksi manual browser, layar sempit dan tema gelap belum dapat diklaim terverifikasi. Form/control DOM, aplikasi/controller dan dokumen tetap diuji programatis.

Dokumen Frekuensi seluruh unit dapat panjang karena seluruh event terpilih tetap ditampilkan, termasuk event belum memiliki transaksi; filter record tidak diubah demi memperpendek dokumen. Ringkasan Project tetap pilihan awal. Perubahan pengguna lain yang sudah ada di working tree tidak termasuk commit pekerjaan ini.
