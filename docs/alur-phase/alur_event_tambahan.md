# Alur Event Tambahan

Event Tambahan adalah asal event permanen, bukan status proposal. Pengaju adalah PIC Project atau Unit pada project `DIAPPROVE_PLH`. Kepala Unit memeriksa unitnya dan ED memakai peran `PLH`. Peran aktif/simulasi tetap berlaku.

```mermaid
flowchart TD
    A[Draf terpisah] --> B[Menunggu Kepala Unit]
    B --> C[Menunggu ED]
    B --> D[Ditolak dengan catatan]
    C --> D
    D --> A
    C --> E[Disetujui ED]
    E --> F[Event operasional dan anggaran Planning]
    F --> G[Perencanaan dan proposal biasa]
    A --> H[Pembatalan atau arsip Super Admin]
    B --> H
    C --> H
    E --> I[Nonaktif event atau penghapusan aman Super Admin]
```

Pengajuan baru dibuka dari **Pengajuan → Ajukan Event Tambahan** pada detail project ke halaman `/{record}/ajukan-event-tambahan` dalam resource Program Kerja. Aksi per baris **Ajukan Event Tambahan** pada daftar Program Kerja menuju halaman yang sama dengan pemeriksaan ketersediaan yang sama. Daftar Pengajuan Event Tambahan juga menyediakan tombol Ajukan Event Tambahan bagi UNIT/PIC dengan akses Program Kerja; pemilih project hanya memuat project disetujui ED yang lolos canSubmit, dan pilihan diperiksa ulang sebelum redirect. Halaman memakai schema pengajuan bersama, memeriksa izin saat dibuka dan disimpan, serta menyediakan Simpan Draf, Ajukan ke Kepala Unit dan Kembali. Revisi pengajuan yang sudah ada tetap melalui aksi Ubah / Ajukan.

## Penyimpanan dan lifecycle

`pengajuan_event_tambahan` menyimpan project, pengaju, status, versi, JSON event, pilihan tanpa anggaran, soft delete dan FK unik event hasil. Rincian berada pada `pengajuan_event_tambahan_anggaran`. `pengajuan_event_tambahan_riwayat` bersifat append-only melalui model, menyimpan snapshot dan keputusan setiap aksi. Tidak ada operasi pengajuan sementara yang menulis tabel anggaran/event operasional.

`PengajuanEventTambahanService` mengotorisasi ulang setiap mutasi. Project dan pengajuan dibaca dari server dengan lock transaksi; revisi memakai versi optimistis. Pengajuan terkunci ketika menunggu pemeriksaan. Penolakan ED atau Kepala Unit selalu kembali ke Kepala Unit setelah revisi. Persetujuan ED berulang pada pengajuan yang sudah disetujui tidak membuat event kedua.

Validasi mencakup referensi fisik master, jadwal, dua hari BiWeekly berbeda, pilihan anggaran serta kelengkapan rincian. Total baris dihitung desimal dengan Brick Math: kuantitas × frekuensi × volume × harga. Nilai total dari klien diabaikan; kapasitas `decimal(18,5)` diperiksa. Sumber dana dan ketiga satuan wajib tersedia jika ada anggaran.

## Pembentukan operasional

Dalam transaksi persetujuan ED, sistem membuat `tanggal_pelaksanaan_kegiatan` dengan `is_event_tambahan = true`, PIC, klasifikasi kalender, tanggal/jam/frekuensi/lokasi; target peserta serta konfigurasi BiWeekly disalin. Baris `anggaran_program_kerja` dibuat dengan `input_phase = Planning`. Snapshot desain project lama dan baseline organisasi tidak ditulis.

`GenerateOccuranceDatesProject` dipanggil sinkron dalam transaksi, tanpa job terpisah. Kegagalan me-rollback seluruh pembuatan. Rentang yang tidak menghasilkan occurrence ditolak. Sekali kontinu mempertahankan tanggal akhir pada occurrence tunggal. Cache kalender/budget diinvalisasi kembali setelah commit. Tidak ada `approval_proposal` otomatis: submit gate dan approval proposal yang ada tetap wajib, termasuk batas 105%/eskalasi pada tahap proposal.

## Riwayat, pembatalan dan penghapusan

Penanda tersimpan pada event sehingga tidak hilang ketika pengajuan diarsipkan. Relasi pengajuan pada event memasukkan arsip. Pembatalan/arsip oleh Super Admin menonaktifkan event dan mempertahankan seluruh transaksi. PIC menggunakan Nonaktif Event setelah ED menyetujui.

Penghapusan fisik oleh Super Admin memeriksa FK dari metadata database, termasuk ketergantungan ke jadwal dan anggaran. Data proses lanjutan menghentikan penghapusan; gunakan nonaktif. Untuk event yang belum digunakan, hapus rincian awal dalam transaksi dan simpan snapshot event ID serta alasan. FK pengajuan menjadi null; pengajuan/riwayat tidak dihapus dan tidak dapat disetujui ulang.

## UI, akses dan kanal hilir

Tombol berada di detail project. Menu **Pengajuan Event Tambahan** berada pada **Perencanaan Project**, dengan filter project/status. Daftar memakai `QueryUtils`, `HasRecordAccessControl`, keterbacaan dan menu aksi tabel terpusat. Detail menampilkan snapshot dan riwayat, handler mutasi tetap memvalidasi server.

Kalender/API membaca occurrence operasional saja; payload project/kalender menyertakan boolean `is_event_tambahan`. Draf tidak masuk dashboard/jadwal/scorecard/cetak/ekspor. Setelah persetujuan, Planning dan cetak/Excel memakai data operasional; Design tidak bertambah dan Approved Planning masih menyaring berdasarkan proposal. Panduan: [Event Tambahan](../panduan-pengguna/event-tambahan.md).

## Teks pembaruan siap ditinjau (2026-11-16)

- Judul: Ajukan Event Tambahan kini memakai halaman tersendiri.
- Kategori: Peningkatan; modul: Perencanaan Project; sasaran: UNIT dan PIC Project.
- Manfaat: Form pengajuan dapat diisi pada halaman penuh dari detail project.
- Langkah: Dari daftar Program Kerja pilih Ajukan Event Tambahan pada aksi baris project yang disetujui ED, atau buka detail project → Pengajuan → Ajukan Event Tambahan; isi form lalu pilih Simpan Draf atau Ajukan ke Kepala Unit. Gunakan Kembali untuk kembali ke project.
- Panduan: [Event Tambahan](../panduan-pengguna/event-tambahan.md).
- Tanggal berlaku: ditentukan SUPER_ADMIN setelah tersedia di lingkungan tujuan. Penanda penting: tidak diperlukan.
- Status: teks disiapkan, belum dibuat atau diterbitkan di Kelola Pembaruan Sistem; belum memeriksa pengumuman pada lingkungan tujuan. Tujuan fitur tidak ditambahkan ke registry.

## Penyesuaian pengajuan: PIC ditetapkan pada Perencanaan (2026-11-16)

Pengajuan baru maupun revisi tidak menyediakan PIC Event. Validasi membuang atribut PIC yang dikirim klien, termasuk saat pengajuan lama disetujui. ED membuat event dan jadwal tanpa PIC serta tidak memberikan peran PIC_EVENT; penetapan PIC mengikuti alur Perencanaan Event yang sudah ada. Tidak ada perubahan pada SyncLinimasa atau alur perencanaan. Snapshot historis tetap menampilkan PIC lama bila tercatat.

Materi Apa yang Baru siap ditinjau: **PIC Event ditetapkan saat Perencanaan**, kategori Peningkatan, modul Event Tambahan, sasaran UNIT/PIC/KEPALA_UNIT/PLH. Isi: pengajuan penambahan tidak lagi meminta PIC; setelah ED menyetujui, lanjutkan Perencanaan Event dan tetapkan PIC melalui tarik linimasa. Panduan: [Event Tambahan](../panduan-pengguna/event-tambahan.md). Tanggal berlaku ditentukan setelah tersedia di lingkungan tujuan. Entri belum dibuat atau diterbitkan; tidak ada perubahan registry tujuan.

## Patokan form Desain (2026-11-16)

Isian event tambahan mengacu pada bagian Tanggal Pelaksanaan Project di ProgramKerjaForm: nama, tanggal/jam, frekuensi, hari dua kali seminggu, akhir pekan serta jenjang/jumlah peserta. Form tidak meminta PIC, lokasi, klasifikasi kalender atau kelompok peserta. Alasan dan anggaran tetap khusus pengajuan tambahan. Nilai lokasi/klasifikasi/PIC dari klien tidak dipakai membuat event; snapshot lama tetap dapat dibaca. Kelompok peserta pada snapshot lama tetap didukung, tetapi tidak wajib untuk pengajuan baru. Jam selesai harus lebih besar hanya bila tanggal mulai dan selesai sama. Persetujuan ED tidak membuat snapshot Desain dan tidak mengubah alur Perencanaan. Kalender terklasifikasi baru memuat event setelah klasifikasi dilengkapi melalui Perencanaan, sesuai filter kalender yang sudah berlaku.

Materi pembaruan siap ditinjau: **Form Event Tambahan mengikuti isian Desain Program Kerja**; kategori Peningkatan; sasaran UNIT/PIC/KEPALA_UNIT/PLH; manfaat: pengajuan tidak meminta rincian yang baru ditentukan pada Perencanaan. Panduan: [Event Tambahan](../panduan-pengguna/event-tambahan.md). Tanggal berlaku setelah tersedia di lingkungan tujuan; status disiapkan, belum dibuat/diterbitkan.

## Komponen form bersama (2026-11-16)

ProgramKerjaForm dan EventTambahanAction menggunakan EventDesignFields::make(), bukan dua salinan schema. Layout nama event, grid tanggal/jam, pemilih tanggal non-native d M Y, pengisian tanggal selesai jika kosong, aturan jam, opsi/default Harian, fieldset dua hari, checkbox weekend, panel total peserta, pencarian/tambah jenjang, jumlah otomatis dari kelas, penomoran/label dan clone peserta mengikuti form Program Kerja. Mode relasional menyimpan melalui relasi Program Kerja; mode pengajuan menampung state data_event dan peserta sampai persetujuan. Pengajuan tetap satu event per permintaan dan tidak menyimpan event operasional saat mengisi form. Alasan dan anggaran berada pada bagian terpisah.

Pilihan frekuensi pada UI memakai StatusFrekuensi::getOptions() sama dengan Program Kerja; opsi Sekali Secara Kontinu tidak ada dalam daftar tersebut. Dukungan service terhadap data frekuensi kontinu yang sudah tersimpan tidak dihapus. Tidak menambahkan fallback baru; perilaku jumlah peserta dari kelas mempertahankan perilaku form acuan.

## Komponen anggaran bersama (2026-11-16)

AnggaranProgramKerjaForm dan EventTambahanAction memakai ProjectBudgetCategoryFields: kategori → item/sumber dana → tabel budget line, dengan pilihan item per kategori, rate/satuan dari master, aturan edit dan batas perubahan rate, duplikasi line serta subtotal item/kategori. Dropdown Kebutuhan Anggaran dan form rincian datar dihapus dari pengajuan. Daftar kategori kosong secara eksplisit berarti tanpa anggaran; kategori/item yang sudah ditambahkan harus lengkap.

EventTambahanBudgetFormData memetakan form bertingkat ke kontrak service lama (tanpa_anggaran dan anggaran datar), memeriksa kategori item, serta menyusun draf lama kembali menjadi kategori/item/line saat revisi. Sumber dana dan presisi nominal tetap dipertahankan. Draf tetap terpisah dari tabel anggaran operasional hingga ED menyetujui. Validasi dan kalkulasi desimal otoritatif tetap dijalankan PengajuanEventTambahanService; subtotal UI mengikuti komponen Program Kerja. Tidak ada migrasi atau penulisan ulang data lama.

Materi Apa yang Baru siap ditinjau: **Anggaran Event Tambahan mengikuti form anggaran Program Kerja**, kategori Peningkatan, modul Event Tambahan, sasaran UNIT/PIC/KEPALA_UNIT/PLH. Manfaat: susunan kategori/item/budget line serta rate/satuan dari master konsisten. Langkah mengikuti [panduan Event Tambahan](../panduan-pengguna/event-tambahan.md); tanpa biaya cukup biarkan kategori kosong. Berlaku setelah tersedia di lingkungan tujuan. Status disiapkan, belum dibuat atau diterbitkan di Kelola Pembaruan Sistem.

Rate pada ProjectBudgetCategoryFields memakai macro TextInput::moneyInput() dari AppServiceProvider (5 desimal), sehingga berlaku pada anggaran Program Kerja dan pengajuan tambahan. Batas perubahan rate, hint dan total line membersihkan pemisah ribuan koma sebelum perhitungan; nilai numerik dikirim ke service. Provider/macro tidak diubah. Panduan input diperbarui; materi pembaruan anggaran di atas mencakup format rate ini, belum diterbitkan.

Total baris pada komponen anggaran bersama, total pengajuan dan total project menggunakan FormatAngkaJadiMataUang::rupiah: misalnya Rp 250.000, bukan IDR 250,000.00. Angka bulat tanpa desimal; pecahan mengikuti formatter aplikasi (maksimal dua desimal). Perubahan ini hanya tampilan; rate tetap mendukung lima desimal dan kalkulasi/penyimpanan tidak berubah. Termasuk materi pembaruan anggaran yang disiapkan di atas, belum diterbitkan.

## Istilah antarmuka (2026-11-16)

Antarmuka Pengajuan Event Tambahan memakai istilah Budget pada judul bagian, deskripsi, riwayat snapshot, dan pesan penolakan. Nama atribut/relasi/tabel teknis anggaran tetap dipertahankan. Panduan operasional mengikuti istilah Budget. Termasuk pembaruan tampilan yang disiapkan di atas, belum diterbitkan. Perubahan istilah tidak mengubah kalkulasi, data, atau kanal laporan.

## Keterbacaan detail pengajuan (2026-11-16)

Detail dan snapshot riwayat memakai bagian identitas/alasan, jadwal, peserta dan rincian budget. Kolom kuantitas/frekuensi/volume disatukan secara presentasi dalam Perhitungan tanpa menghilangkan nilai/satuan; nama item, catatan, sumber, rate dan total tetap terlihat utuh. Tabel memakai scroll lokal bila layar sempit. Tema terang/gelap menggunakan CSS variables ter-scope. Total dihitung dari total_budget_line snapshot, tidak dari nilai master terkini. Hari pertama/kedua hanya tampil untuk BiWeekly; metadata lama ditampilkan bila tercatat. Tidak mengubah penyimpanan, approval, PDF/Excel/API atau data historis. Materi pembaruan: Detail Event Tambahan lebih mudah dibaca, kategori Peningkatan, sasaran seluruh peran yang memiliki akses; tanggal berlaku setelah tersedia. Status teks disiapkan, belum diterbitkan.

## Aksi pengajuan pada header detail (2026-11-16)

Header detail menyediakan Ajukan ke Kepala Unit sebagai aksi utama langsung untuk pengaju berizin pada DRAF/DITOLAK_KEPALA_UNIT/DITOLAK_ED. Konfirmasi mengajukan data tersimpan melalui service submit, tanpa saveDraft atau kenaikan versi suntingan. Aksi modal tetap menyimpan perubahan dan submit dalam transaksi yang sama. Service tetap memeriksa ulang izin, status dan data. Sesudah submit, record direfresh dan tombol header disembunyikan. Tidak mengubah alur persetujuan atau kanal hilir. Materi pembaruan untuk UNIT/PIC: Pengajuan dapat dikirim langsung dari header detail; kategori Peningkatan; tanggal berlaku setelah tersedia; teks disiapkan, belum dibuat/diterbitkan.

## Badge dan antrean notifikasi (2026-11-16)

EventTambahanApprovalQueue menjadi sumber bersama untuk badge resource, kategori Persetujuan pada NotificationHubService, dan kartu Persetujuan Pending Unit di dashboard Kepala Unit. Kepala Unit hanya mendapat MENUNGGU_KEPALA_UNIT dari organisasi miliknya; ED/PLH mendapat MENUNGGU_ED. Peran aktif/simulasi serta tahun ajaran aktif tetap berlaku. Pengajuan arsip, project arsip atau project yang tidak disetujui ED tidak dihitung. Nol antrean berarti badge tidak ditampilkan; pengguna tanpa kewenangan persetujuan tidak mendapat badge persetujuan.

Kartu mengarah ke detail pengajuan yang tetap memeriksa hak akses. Pop-up memakai label Pengaju, bukan PIC Event, karena PIC belum ditetapkan. Penyembunyian pop-up selama tiga hari mengikuti pengaturan yang sudah ada. Pusat notifikasi mempertahankan batas daftar existing. Setiap pencatatan transisi service menaikkan revision cache setelah commit; cache pusat notifikasi juga memasukkan konteks seluruh unit dan unit simulasi, sehingga perpindahan status tidak memakai hasil lama. Angka/menu dan banner dibaca ulang pada request berikutnya.

Materi Apa yang Baru siap ditinjau: **Pengajuan Event Tambahan masuk antrean persetujuan**, kategori Peningkatan, modul Event Tambahan, sasaran KEPALA_UNIT/PLH. Manfaat: badge menu dan Pusat Notifikasi menunjukkan pengajuan yang perlu ditinjau; Kepala Unit juga mendapat kartu pada pop-up dashboard. Langkah: buka menu atau kategori Persetujuan, klik Tinjau Event Tambahan, periksa rincian lalu setujui/tolak. Panduan: [Event Tambahan](../panduan-pengguna/event-tambahan.md). Tanggal berlaku setelah tersedia di lingkungan tujuan. Status teks disiapkan, belum dibuat atau diterbitkan; belum memeriksa duplikasi pengumuman di lingkungan tujuan.

## Umpan balik keputusan dan warna status (2026-11-16)

Aksi setujui/tolak Kepala Unit dan ED mengirim notifikasi setelah service berhasil dan record direfresh. Penolakan yang berhasil memakai notifikasi warning, bukan kegagalan teknis; persetujuan memakai success. Kegagalan validasi tidak mengirim notifikasi keputusan berhasil. StatusPengajuanEventTambahan::color memusatkan warna badge tabel, detail dan riwayat: gray untuk DRAF/DIBATALKAN, warning untuk antrean, danger untuk penolakan, success untuk DISETUJUI. CSS detail mendukung terang/gelap melalui custom properties. Tidak mengubah state machine atau query. Materi pembaruan: Hasil keputusan Event Tambahan kini ditampilkan jelas; kategori Perbaikan; sasaran KEPALA_UNIT/PLH/UNIT/PIC; tanggal berlaku setelah tersedia; teks disiapkan, belum dibuat/diterbitkan.

## Pemberitahuan penolakan untuk pengaju (2026-11-16)

NotificationHubService::getEventTambahanRejectedItems menambahkan kategori revision untuk pengajuan ditolak milik created_by pengguna, pada konteks UNIT/PIC yang masih berhak mengedit project. Unit simulasi dan canEdit membatasi akses; arsip dikecualikan oleh soft-delete scope. Akun selain pengaju tidak mendapat kartu tersebut. Riwayat penolakan terbaru dipilih berdasarkan status saat ini, aksi tolak (Kepala Unit) atau tolak_ed (ED), urutan id terbaru. Catatan wajib tersedia; tidak dibuat alasan dummy bila integritas riwayat rusak.

Detail memakai sumber catatan yang sama dan menampilkan pemeriksa/waktu. Alasan di drawer dan detail di-escape, membungkus teks utuh, serta mendukung tema terang/gelap. Penyimpanan perbaikan tetap memperlihatkan catatan penolakan terakhir; setelah submit ulang, kartu/alasan aktif dihapus dari tampilan, sementara histori lama tetap tersimpan. Revision cache setelah commit yang sudah ada memastikan kartu berubah pada pemuatan berikutnya. Tidak mengubah aturan approval atau kanal cetak/ekspor.

Materi Apa yang Baru: **Alasan penolakan Event Tambahan langsung terlihat**, kategori Peningkatan, sasaran UNIT/PIC. Manfaat: pengaju melihat alasan di Perlu Perbaikan dan detail tanpa membuka riwayat. Panduan: [Event Tambahan](../panduan-pengguna/event-tambahan.md). Tanggal berlaku setelah tersedia di lingkungan tujuan. Status teks disiapkan, belum dibuat/diterbitkan.

## Visibilitas navigasi Perencanaan Event (2026-11-16)

Aksi bukaEvent mensyaratkan pengajuan DISETUJUI dan tidak diarsipkan, relasi event tersedia dan ACTIVE, resource tujuan canAccess/canView, serta record masuk query route-binding resource tujuan yang sama dengan URL halaman. ID event saja tidak cukup. Tidak menambahkan bypass peran, tidak mengubah policy/scope tujuan atau state machine. Materi pembaruan: tombol perencanaan mengikuti status dan akses tujuan; kategori Perbaikan; sasaran peran pemilik akses pengajuan; tanggal berlaku setelah tersedia; teks disiapkan, belum dibuat/diterbitkan.

## Pembatasan peran tombol perencanaan (2026-11-17)

Visibilitas bukaEvent dibatasi ke hasActiveRole PIC/PIC_EVENT, dengan employee pengguna tersedia. PIC harus memiliki aktor pada project dengan peran PIC Project; PIC_EVENT harus sama dengan id_employee event. Pemeriksaan ini mendahului canAccess/canView dan query route-binding tujuan, sehingga role/unit umum atau bypass admin bukan pengganti penugasan. Syarat DISETUJUI, tidak arsip dan event ACTIVE tetap berlaku. Tidak mengubah akses resource sumber, policy tujuan atau proses perencanaan.

Materi pembaruan siap ditinjau: **Tombol perencanaan mengikuti penugasan PIC**, kategori Perbaikan, sasaran PIC/PIC_EVENT/UNIT/KEPALA_UNIT/PLH/SUPER_ADMIN. Manfaat: tombol hanya tampil pada penanggung jawab terkait. Langkah: gunakan konteks peran PIC yang sesuai dan pastikan penugasan serta izin tujuan tersedia. Panduan: [Event Tambahan](../panduan-pengguna/event-tambahan.md). Tanggal berlaku setelah tersedia di lingkungan tujuan; status teks disiapkan, belum dibuat atau diterbitkan.
