# Pemetaan historis perubahan untuk Apa yang Baru

Periode: **12 Agustus–11 November 2026**, berdasarkan tanggal commit Git pada branch `hot-fix`. Disusun 12 November 2026. Inventaris mencakup 463 commit non-merge yang terjangkau dari HEAD dalam rentang tersebut. Tanggal commit bukan bukti tanggal rilis, fitur aktif, atau perubahan berlaku di lingkungan pengguna. Merge tidak dihitung sebagai entri terpisah; beberapa commit dapat mencerminkan satu perubahan. Nama commit berformat bebas dan commit internal tetap disertakan dalam lampiran agar dapat ditelusuri.

Status: **pemetaan dan calon pengumuman**, belum dipublikasikan. Lingkungan target, pengumuman terdahulu, tanggal berlaku, izin pengguna dan kondisi fitur terpasang belum diverifikasi. Karena itu peran di bawah adalah **calon sasaran**, bukan matriks otorisasi; periksa hak akses aktual sebelum menerbitkan. Judul commit dan pencarian dokumentasi membantu identifikasi, tetapi bukan pengujian menyeluruh atas masing-masing alur. Lampiran mencakup seluruh commit, bukan klaim bahwa semua commit telah ditelaah secara mendalam atau semuanya layak diumumkan.

## Prioritas calon pengumuman

| Prioritas | Usulan perubahan untuk pengguna | Calon sasaran | Bukti commit utama | Panduan dan tindak lanjut |
|---|---|---|---|---|
| Tinggi | Tarif dan penanda pelatih pengganti dalam proses honor | Keuangan, pengelola honor | `dfee58ed`, `391411b5`, `8e4b7e10` | [Honor Ekskur](../panduan-pengguna/honor-sumber-ekskur.md) dan [approval Finance](../panduan-pengguna/honor-approval-finance.md) tersedia; periksa dan lengkapi petunjuk tarif pengganti. |
| Tinggi | Master fee Bimbingan Khusus | Pengelola master, Keuangan | `d0d8d5bc` | Periksa hak akses dan apakah ada panduan khusus; jangan menyamakan master fee dengan proses pengajuan. |
| Tinggi | Filter status input project | Pengguna tabel Program Kerja | `3d3c9c34` | [Memilih project](../panduan-pengguna/perencanaan-project.md) tersedia; cek apakah filter dan lokasi perlu ditambahkan. |
| Tinggi | Dashboard Preparation dan rincian sumber pengajuan | Keuangan dan peran yang berwenang | `6b486f2d`, `f03a7d43`, `f1646fab` | [Kontrak dashboard](../alur-phase/dashboard_preparation.md) tersedia; perlu panduan operasional dan verifikasi label/filter terkini. |
| Tinggi | Filter anggaran dan tampilan event pada evaluasi | Pengguna Evaluasi Kuartal | `ba791734`, `83344dc4`, `c171f48b` | Periksa perilaku filter dan preferensi tersimpan pada lingkungan tujuan sebelum menulis langkah. |
| Tinggi | Salin rencana antarfrekuensi | PIC dan pengelola perencanaan | `f56e96a9`, `ad296c05`, `42c888ce` | [Perencanaan per frekuensi](../panduan-pengguna/perencanaan-frekuensi.md); periksa langkah, status, dan konsekuensi penyalinan. |
| Tinggi | Anggaran Tambahan dan antrean persetujuan | Pengusul dan Keuangan | `cb04aa8b`, `d578d40a` | [Antrean pencairan](../panduan-pengguna/pencairan-verifikasi.md) menyebut tab Anggaran Tambahan; cek panduan pengajuan dan syarat terkini. |
| Tinggi | Pusat Panduan dan bantuan kontekstual | Semua pengguna yang dapat mengakses halaman terkait | `4b236b82`, `40f7907a`, `3e5b67dc` | [Indeks panduan](../panduan-pengguna/README.md) menyatakan cakupan, bukan seluruh halaman. |
| Tinggi | Pemberitahuan penolakan LPJ dan tindak lanjut | PIC Event dan pemeriksa LPJ | `6b37a5b7`, `12036843` | [Pengisian LPJ](../panduan-pengguna/lpj-pengisian.md) dan [approval LPJ](../panduan-pengguna/lpj-approval.md); validasi langkah dan akses. |
| Tinggi | Cash In dan Defisit: akses menu serta pemilihan event | Pengguna Cash In/Defisit yang berwenang | `42d23d28`, `31670b7b` | [Cash In](../panduan-pengguna/cash-in-input.md) dan [Defisit](../panduan-pengguna/defisit-input.md); pastikan aturan saat ini. |
| Sedang | Dashboard Evaluasi Kuartal dan rincian indikator | Pengguna evaluasi yang berwenang | `ddc6917c`, `fc27921c`, `81e75e6b` | Periksa menu, kelompok indikator, filter, ekspor dan panduan sebelum menyusun pengumuman. |
| Sedang | Dashboard Keuangan pada halaman utama | Keuangan | `a61cff16`, `ba62e55c` | Konfirmasi lokasi kini dan ketersediaan panduan. |
| Sedang | Penataan aksi tabel dan kolom yang dapat dipilih | Pengguna tabel terdampak | `9306f11e`, `dd9bf554`, `5380c7dc`, `c086419e` | Kelompokkan sebagai panduan navigasi umum; kondisi tombol dan kolom berbeda tiap tabel. |
| Sedang | Status warna dan impor/ekspor kegiatan | Pengelola jadwal/event | `7abf5354`, `235d1329`, `743b337e` | Periksa hak impor/ekspor, definisi warna dan perubahan aturan jadwal terkini. |
| Sedang | Rekap honor: filter sumber, penerima, dan detail waktu | Keuangan dan pemeriksa honor | `12b8836a`, `67d1350c`, `2bbdd270` | [Rekap honor per orang](../panduan-pengguna/honor-rekap-orang.md) dan [per unit](../panduan-pengguna/honor-rekap-unit.md); cocokkan filter dengan implementasi kini. |
| Sedang | Sinkronisasi honor WS-2 di latar belakang dan tindak lanjut | Keuangan | `c097a260`, `1112de02`, `6b27f000` | [Approval Honor Keuangan](../panduan-pengguna/honor-approval-finance.md); periksa batas akses dan status sinkronisasi. |
| Sedang | Pusat notifikasi dan pergantian peran | Pengguna dengan peran atau akses terkait | `6e8b0c00`, `7a42d3b7`, `da85d5a0` | [Pusat Panduan](../alur-phase/alur_pusat_panduan_sistem.md); pastikan konteks simulasi hanya untuk pihak berwenang. |
| Sedang | Cetak proposal dan status proposal | Pengguna perencanaan yang berwenang | `d8524c94` | [Proposal event](../panduan-pengguna/perencanaan-proposal.md); cocokkan lokasi tombol serta akses cetak. |
| Sedang | Realisasi peserta dan cetak laporan kegiatan | PIC Event dan pemeriksa LPJ | `3863f9a8`, `9440b179`, `ee820e66` | [Pengisian LPJ](../panduan-pengguna/lpj-pengisian.md); periksa syarat setiap tindakan. |
| Perlu verifikasi | Perencanaan Berulang | Pengguna perencanaan | `7afbd2d9`, `d32a5c47` | [Panduan periode](../panduan-pengguna/perencanaan-berulang.md) menyatakan halaman tidak terdaftar sebagai menu utama; jangan menyebut menu baru tanpa cek implementasi terkini. |
| Perlu verifikasi | Penggunaan SSO dan pengaitan akun | Pengguna SSO yang berwenang | `da85d5a0`, `105eba29` | Konfirmasi ketersediaan integrasi dan panduan pada lingkungan tujuan. |
| Perlu verifikasi | Hak akses Pengurus Yayasan dan alur Manajemen/Purchasing | Peran terkait | `b2b0f536`, `aac799ab` | Verifikasi matriks akses aktual dan kondisi organisasi sebelum membuat pengumuman tersasar. |

## Cara memakai hasil pemetaan

1. Cocokkan kandidat dengan kode saat ini, hak akses, panduan, dan perubahan yang benar-benar sudah terpasang pada lingkungan tujuan. Tinjau [daftar review panduan](../panduan-pengguna/daftar-review-panduan.md) dan [alur pembaruan sistem](../alur-phase/alur_pembaruan_sistem.md).
2. Periksa entri yang sudah ada di **Apa yang Baru** agar tidak duplikat. Daftar pengumuman pada database lingkungan pengguna belum diakses dalam pemetaan ini.
3. Gabungkan perubahan yang serumpun, tetapkan sasaran dan tanggal berlaku berdasarkan bukti rilis, lalu siapkan judul, manfaat, langkah dan tautan panduan. Jika panduan belum sesuai, perbarui dahulu. Jangan menggunakan tanggal commit sebagai tanggal berlaku otomatis.
4. Untuk pengumuman lama gunakan redaksi historis yang jelas, jangan memberi kesan perubahan baru diluncurkan hari ini. Pilih prioritas dengan mempertimbangkan apakah informasi masih membantu pengguna; jangan menerbitkan setiap commit.
5. Publikasi dilakukan melalui alur draf, tinjau dan terbit oleh pengelola yang berwenang. Pemetaan ini tidak membuat draf atau menerbitkan entri.

## Inventaris commit non-merge

Inventaris berikut adalah daftar mentah untuk keterlacakan; ia mencakup dokumentasi, test, perbaikan internal, dan commit yang mungkin telah digantikan. Tanggal memakai zona yang ditampilkan Git, bukan tanggal deployment.

| Tanggal commit | Commit | Subjek asli |
|---|---|---|
| 2026-11-11 | `c3b63a9a` | fix(anggaran): scope difference filter to monitoring |
| 2026-11-11 | `d9cff200` | fix(anggaran): initialize inactive events table eagerly |
| 2026-11-11 | `f1646fab` | fix(anggaran): clarify remaining budget calculation |
| 2026-11-11 | `47604c0d` | fix(anggaran): activate dashboard filters by default |
| 2026-11-11 | `83344dc4` | fix(evaluasi): aktifkan filter anggaran pada sesi lama |
| 2026-11-11 | `8e4b7e10` | feat(honor): label alternate coaches in approvals |
| 2026-11-11 | `ba791734` | feat(evaluasi): filter event beranggaran secara default |
| 2026-11-11 | `391411b5` | feat(honor): apply alternate fees during attendance import |
| 2026-11-10 | `9e03f495` | feat(api): expose alternate honor rates |
| 2026-11-10 | `d0d8d5bc` | feat(honor): add bimbingan khusus fee master |
| 2026-11-10 | `dfee58ed` | feat(honor): add alternate master fees |
| 2026-11-09 | `491eb624` | fix(organization): tambahkan relasi activities morphMany pada model Organization |
| 2026-11-09 | `1fded2fe` | fix(approval-plh): selaraskan nilai kolom plafon unit dengan baseline organisasi |
| 2026-11-09 | `3d3c9c34` | feat(program-kerja): tambahkan filter status input project pada tabel program kerja |
| 2026-11-03 | `93944b53` | fix(backup): stream large backup downloads outside Livewire to prevent OOM |
| 2026-11-02 | `0c81501f` | feat(sso): catat proses login sso berhasil dan gagal ke laravel log viewer dan activity log |
| 2026-10-30 | `b48f724f` | fix(event): reconcile August timeline with all July plans |
| 2026-10-30 | `83360061` | fix(event): simplify forum reconciliation commands |
| 2026-10-30 | `cffcaa43` | fix(event): add audited August timeline reconciliation |
| 2026-10-30 | `87f9dc79` | docs(event): verifikasi approval dan diff Agustus pada snapshot prod |
| 2026-10-30 | `44044ba5` | docs(event): audit ulang linimasa Agustus forum kurikulum |
| 2026-10-30 | `943d2125` | fix(budget): allow super admin to edit event budgets in all proposal states |
| 2026-10-29 | `8c2d3b78` | refactor(ui): group page header actions by category |
| 2026-10-29 | `cf11c886` | docs(audit): map page header button categories |
| 2026-10-29 | `0aa0f249` | refactor(ui): group student data and LPJ admin header actions |
| 2026-10-29 | `c5f3131f` | docs(audit): review all page header action declarations |
| 2026-10-29 | `743b337e` | fix(schedule): only red events disrupt weekly learning status |
| 2026-10-29 | `5cd49af0` | docs(schedule): audit current weekly status color rules |
| 2026-10-29 | `d8524c94` | feat(perencanaan): bring cetak proposal to budget header, hide modal print button, and show proposal status in PDF |
| 2026-10-29 | `bb6c02af` | fix(event): selaraskan approval frekuensi berulang dan perbaiki canView relation manager persiapan |
| 2026-10-29 | `85b843a3` | fix(budget): print complete event design snapshots |
| 2026-10-29 | `7d4976fc` | refactor(ui): group page header supporting actions |
| 2026-10-29 | `2d72372a` | docs(budget): investigate Live-in design PDF discrepancy |
| 2026-10-29 | `235d1329` | feat(event): export color status workbook for precise reimport |
| 2026-10-29 | `058e67fd` | fix(api): restrict authenticated calendar events to red and blue |
| 2026-10-29 | `f56e96a9` | feat(event): simpan salinan rencana antarfrekuensi dan penyesuaian tabel |
| 2026-10-28 | `3e5b67dc` | feat(panduan): perluas bantuan perencanaan lpj dan keuangan |
| 2026-10-28 | `40f7907a` | feat(panduan): tambah bantuan kontekstual alur pencairan |
| 2026-10-28 | `b1dfb14a` | docs(panduan): kaji bantuan kontekstual per halaman |
| 2026-10-28 | `36244f26` | fix(budget): nest recap details within project table |
| 2026-10-28 | `f03a7d43` | feat(budget): add event and frequency recap detail levels |
| 2026-10-28 | `9d283b1b` | perf(budget): batch recap totals and explain phase components |
| 2026-10-28 | `82e2ebcd` | docs(budget): prove cross-menu reconciliation on live local data |
| 2026-10-28 | `8abf4bef` | fix(budget): remove retired execution phase from project recap |
| 2026-10-28 | `8a41784b` | docs(budget): trace legacy execution option in project recap |
| 2026-10-27 | `701a9364` | fix(budget): align monitoring phase details and exports with filters |
| 2026-10-27 | `b0e44416` | fix(budget): align active planning and show inactive event history |
| 2026-10-27 | `85d84eb1` | docs(budget): reconcile project approval planning totals |
| 2026-10-27 | `13e26177` | docs(budget): trace planning discrepancy to inactive events |
| 2026-10-27 | `6b486f2d` | feat(budget): add traceable preparation dashboard |
| 2026-10-27 | `a0130613` | docs(budget): assess phase dashboard separation |
| 2026-10-27 | `45f26ba3` | docs(event): audit sumber penarikan Juli ke Agustus forum kurikulum |
| 2026-10-27 | `ba62e55c` | feat(dashboard): move finance overview to main dashboard |
| 2026-10-26 | `5b51f7c7` | feat(honor): merge unit and in_out columns into nama column in rekap honor per orang table |
| 2026-10-26 | `8222b2a0` | feat(honor): merge tipe column into kegiatan column in approval honor keuangan page |
| 2026-10-26 | `04fa706b` | feat(transfer): compact unit and info transfer columns in transfer pengajuan page |
| 2026-10-26 | `d5b66c08` | feat(event): add status warna kegiatan to readability text columns on monitoring event page |
| 2026-10-26 | `908b1641` | feat(honor): make unit division column toggleable hidden by default in approval honor kepala unit |
| 2026-10-26 | `25c19bc0` | refactor(honor): merge tanggal and jam into single column in approval honor kepala unit |
| 2026-10-26 | `9effdc91` | feat(table): configure toggleable columns and readability on approval anggaran tambahan |
| 2026-10-26 | `781ad77b` | feat(table): configure toggleable columns on honor event page |
| 2026-10-26 | `2c226dbd` | fix(table): make all columns visible by default in realisasi rundown relation manager |
| 2026-10-26 | `35496cec` | feat(table): configure toggleable columns on lpj event and pencairan relation manager |
| 2026-10-26 | `03834c03` | fix(table): sesuaikan visibilitas default kolom batch 1 sesuai feedback user |
| 2026-10-26 | `a131d3b3` | feat(table): implementasi toggleable columns tahap 1 pada 5 tabel utama |
| 2026-10-26 | `84a0b1b3` | docs(audit): record investigation of lpj realisasi discrepancy in program kerja rekap |
| 2026-10-26 | `6b628a96` | fix(budget): fix realisasi calculation dropping unbudgeted lpj items across source filters |
| 2026-10-26 | `c086419e` | refactor(tables): move non-date inline edits into modals |
| 2026-10-26 | `f34ac151` | test(tables): audit centralized action grouping boundaries |
| 2026-10-26 | `ee3ee173` | fix(tables): preserve grouped action targets and isolate honor modal |
| 2026-10-23 | `5380c7dc` | feat(tables): improve readability across five user roles |
| 2026-10-23 | `6ad75c1d` | feat(tables): improve readability for PLH workflows |
| 2026-10-23 | `27e88e74` | docs(tables): audit PLH table readability coverage |
| 2026-10-23 | `d9c80e75` | feat(tables): improve readability for KEPALA_UNIT workflows |
| 2026-10-23 | `12f4d49d` | feat(tables): improve readability for PIC_EVENT workflows |
| 2026-10-23 | `5571c678` | feat(tables): extend readable layouts to PIC workflows |
| 2026-10-23 | `e799b9a9` | docs(agents): define repository-wide table readability standards |
| 2026-10-22 | `cff36b51` | feat(tables): improve readability across finance menus |
| 2026-10-22 | `9f8e1d40` | feat(budget): add approved planning reconciliation totals |
| 2026-10-22 | `4dd3e59f` | feat(budget): align recap filters with budget dashboard |
| 2026-10-22 | `35c731a5` | docs(audit): compare dashboard budget and recap filters |
| 2026-10-22 | `f9f48d85` | feat(tables): display a single visible record action directly |
| 2026-10-22 | `63477aec` | fix(tables): hide action column when displayed records have no actions |
| 2026-10-22 | `aad0d393` | fix(tables): show timeline header actions directly |
| 2026-10-22 | `d3cf3a02` | docs(agents): codify budget calendar and dashboard rules |
| 2026-10-22 | `ed10fc1c` | docs(audit): identify gaps in agent rules for recent changes |
| 2026-10-22 | `929dc55a` | docs(agents): define table header action grouping rules |
| 2026-10-22 | `dd9bf554` | refactor(tables): group related header actions by function |
| 2026-10-22 | `1b3a0d74` | fix(scorecard): distinguish preparation submissions and recorded payments |
| 2026-10-21 | `b8d44da1` | docs(backlog): record next-session implementation handoff |
| 2026-10-21 | `fe8f846d` | docs(backlog): sync remaining user requests and complaints |
| 2026-10-21 | `8df0febe` | perf(budget): reduce dashboard and drill-down query repetition |
| 2026-10-21 | `a102c3c0` | docs(audit): profile budget table and drilldown query overhead |
| 2026-10-21 | `dcd7c890` | docs(audit): record local budget loading timings and server context |
| 2026-10-21 | `150426cb` | fix(tables): anchor scorecard modal action menus in browser top layer |
| 2026-10-21 | `8babb30a` | perf(budget): reuse chart calculations and show dashboard loading status |
| 2026-10-21 | `a5e36962` | docs(audit): trace budget dashboard loading and chart recomputation |
| 2026-10-21 | `833ee006` | docs(audit): inspect Pola 6 repeated scorecard detail loading |
| 2026-10-21 | `92ff5dfa` | docs(backlog): defer remaining Pola 5 and prioritize Pola 6 |
| 2026-10-21 | `50de773c` | docs(agents): standardize grouped sticky table actions on the right |
| 2026-10-21 | `9306f11e` | fix(tables): group record actions in a sticky right column |
| 2026-10-21 | `a5187a77` | docs(audit): discuss table overflow and persistent action access |
| 2026-10-21 | `52ad3e1b` | docs(audit): record initial Pola 5 findings and discussion scope |
| 2026-10-21 | `52b6b9e3` | fix(budget): reconcile Design and Planning across budget channels |
| 2026-10-21 | `92582376` | fix(budget): filter approved planning by proposal status |
| 2026-10-21 | `47cf3c00` | docs(audit): verify dashboard budget complaints |
| 2026-10-21 | `c9ee8475` | docs(backlog): defer calendar red dates and weekend review |
| 2026-10-21 | `a5b4d6be` | docs(backlog): defer JP scheduling pending new business rules |
| 2026-10-21 | `f7386e49` | docs(audit): record resolved honor month case per user update |
| 2026-10-21 | `35d2a28f` | fix(calendar): include occurrences overlapping requested date range |
| 2026-10-21 | `d0a42842` | docs(audit): close resolved per-unit honor report issue |
| 2026-10-21 | `2116da56` | docs(audit): close P4-02 after user confirmation |
| 2026-10-21 | `371df058` | fix(budget): clarify phase labels and honor scope, validate rekap units |
| 2026-10-21 | `6e0a15b5` | refactor(evaluasi): remove deleted outputs preview box from scorecard card |
| 2026-10-21 | `c8ea1fbe` | feat(evaluasi): link deleted output items to pelaksanaan and add deleted outputs audit modal |
| 2026-10-21 | `183c93c1` | feat(evaluasi): remove mini-grid box and display deleted output items with names |
| 2026-10-21 | `a7ad27cc` | docs(audit): record remaining follow-ups and finance redesign backlog |
| 2026-10-21 | `a61cff16` | feat(finance): add finance dashboard |
| 2026-10-21 | `b4e76a80` | fix(calendar): preserve PIC scope when filtering participants |
| 2026-10-21 | `0f6a782a` | fix(navigation): tailor PIC and Finance menu visibility |
| 2026-10-21 | `f82b501b` | docs(audit): assess pattern four filters and data scope |
| 2026-10-20 | `178004c5` | fix(ui): clarify budget warnings and planning completeness icons |
| 2026-10-20 | `06f686de` | fix(ui): standardize approved pattern three terminology |
| 2026-10-20 | `e0cd5c74` | docs(audit): assess pattern three terminology and visual issues |
| 2026-10-20 | `4a166867` | feat(planning): add optional approved proposal filter and data explanations |
| 2026-10-20 | `6836b922` | docs(audit): identify remaining metric label and definition issues |
| 2026-10-20 | `cdda8003` | fix(budget): reconcile totals and standardize financial labels |
| 2026-10-20 | `283f7750` | docs(audit): record passing budget sync diagnostics |
| 2026-10-20 | `e2c97848` | docs(audit): map budget calculation and filter inconsistencies |
| 2026-10-20 | `bb305adc` | docs(agents): clarify accessors and extract technical examples |
| 2026-10-20 | `c3949cc8` | docs(agents): clarify access denial and scope fixture unguarding |
| 2026-10-20 | `3514fd19` | docs(agents): reject invalid tabs and require handler authorization |
| 2026-10-20 | `b73dc4e3` | docs(audit): record follow-up guideline findings |
| 2026-10-20 | `db089208` | docs(agents): resolve remaining guideline inconsistencies |
| 2026-10-20 | `89c64f00` | docs(agents): clarify authoritative database schema verification |
| 2026-10-20 | `16f509be` | docs(agents): require initialized table in filter preservation tests |
| 2026-10-20 | `5164367c` | docs(agents): validate enum inputs without coercion |
| 2026-10-20 | `a170b2b5` | docs(agents): align financial defaults with zero-fallback policy |
| 2026-10-20 | `292b166c` | docs(agents): guard nullable ownership checks |
| 2026-10-20 | `d786eef8` | feat(evaluasi): batasi sumber kalkulasi Capaian Berbasis Output hanya ke event submit pelaksanaan |
| 2026-10-20 | `f90a6c2c` | feat(honor): implement summarizer cards and distribution stats above table in cetak rekap honor |
| 2026-10-20 | `6f66abd4` | fix(cetak): terapkan margin halaman PDF rekap program kerja |
| 2026-10-20 | `a3edb76c` | feat(scorecard): add clickable honor recap links and fix ekskur source |
| 2026-10-20 | `a3a51b57` | docs(investigasi): catat selisih honor cetak rekap dan bug tabel ekskur |
| 2026-10-20 | `bd8f96fa` | docs(investigasi): tandai Opsi B honor scorecard selesai dan terverifikasi |
| 2026-10-20 | `a3942f38` | fix(evaluasi): remove badge numbers from LPJ status filter toggle buttons |
| 2026-10-20 | `24887169` | feat(evaluasi): add LPJ status filter toggle and direct peserta attendance link in drilldown modal |
| 2026-10-20 | `7086b35b` | fix(scorecard): align approved honor total in reporting modal with preparation basis |
| 2026-10-20 | `9fc19f31` | docs(investigasi): catat selisih honorarium pada scorecard budget |
| 2026-10-20 | `f0797538` | fix(pelaksanaan): route output kunci to /pelaksanaan?relation=output_kunci and activate relation tab |
| 2026-10-20 | `0706ce82` | feat(cetak): clarify honor component labels, subtexts, and reconciliation notes in rekap preview, PDF, and Excel |
| 2026-10-20 | `090c7475` | docs: ganti path absolut lokal dengan tautan relatif portabel |
| 2026-10-20 | `10804ad3` | feat(scorecard): make drill-down modal tables clickable with direct navigation links |
| 2026-10-20 | `ef4cdbaf` | docs(audit): perbaiki tautan rusak dan sinkronkan status dokumentasi |
| 2026-10-20 | `2f9c7cec` | fix(evaluasi): check is_numeric before number_format in detail-modal stats |
| 2026-10-20 | `f27edad8` | fix(evaluasi): clarify output tersubmit tanpa dokumen luaran labels and wording |
| 2026-10-20 | `81e75e6b` | feat(evaluasi): update output scorecard to capaian program berbasis output with attendance, unattached LPJ, and deleted metrics |
| 2026-10-19 | `c171f48b` | feat(evaluasi): support multi-select unit filter on DashboardEvaluasiKuartal from upstream to downstream |
| 2026-10-19 | `ae4c20d3` | docs(guidelines): add strict zero-fallback, end-to-end impact verification, and investigation reports rules to AGENTS.md |
| 2026-10-19 | `5637e7ba` | fix(cache): defer cache version updates until after transaction commit with deduplication to prevent MySQL lock wait timeouts |
| 2026-10-19 | `bbb1c55d` | fix(budget): fix empty fields and enrich view infolists for CashIn and Defisit |
| 2026-10-19 | `d32be5dd` | fix(sync): deteksi dan tampilkan pesan jelas saat endpoint ngrok offline pada SyncHonorWs2Job |
| 2026-10-19 | `a444e67b` | fix(honor): gunakan link_absensi spesifik per pertemuan pada import dan tarik ulang data |
| 2026-10-19 | `4eba8bd8` | fix(honor): cegah duplikasi data batch pada EkskurHonorImporter dan perkuat penanganan multi-sesi |
| 2026-10-19 | `9ec5727f` | fix(honor): perbaiki timing cache status dan fallback penarikan data WS-2 pada ApprovalHonorKeuangan |
| 2026-10-19 | `43d1098e` | fix(budget): resolve event picker dropdown preload limit and search constraint in cash in and deficit forms |
| 2026-10-19 | `c46e8171` | fix(budget): format realisasi and surplus summarizer with exact decimals to prevent rounding mismatch |
| 2026-10-19 | `ba0c18e8` | fix(form): normalize moneyInput state to strip trailing decimal zeros from database values |
| 2026-10-16 | `e9bf29f8` | fix(security): enforce ACL on Filament global search and display unit details |
| 2026-10-15 | `2317976a` | fix(event): filter schedule conflict query by participant jenjang and batch insert frequencies |
| 2026-10-15 | `df368526` | fix(event): optimize schedule conflict checker and background frequency update on long date ranges |
| 2026-10-14 | `62f25a60` | fix(budget): handle pre-deleted cash in and clean orphan receipts in repair command |
| 2026-10-14 | `9413452b` | fix(budget): fix id_sumber_dana relationship column and add test in super admin budget insertion |
| 2026-10-14 | `9ae46da5` | feat(pelaksanaan): transform tombol submit jadi generate linimasa ketika linimasa default belum ada |
| 2026-10-14 | `7007a344` | fix(bukti-penerimaan): perbaiki label dan query hubungkan cash in di modal bukti penerimaan |
| 2026-10-14 | `abfe0a60` | feat(cash-in): unifikasi pembuatan bukti penerimaan untuk transfer dan cash |
| 2026-10-14 | `88f4420a` | refactor(pelaksanaan): hapus helperText redundan pada modal realisasi sasaran peserta |
| 2026-10-14 | `9440b179` | fix(lpj): integrasikan realisasi sasaran peserta ke cetak lpj dan widget monitoring |
| 2026-10-14 | `ee820e66` | fix(lpj): aktifkan tombol cetak laporan kegiatan tanpa menunggu submit lpj |
| 2026-10-14 | `3863f9a8` | feat(pelaksanaan): dukung input realisasi sasaran peserta untuk event tanpa rincian peserta |
| 2026-10-14 | `ecf27289` | docs(reports): add completion report for 7KAIH cash in and disbursement split resolution |
| 2026-10-14 | `7d27926d` | docs(api): add comprehensive documentation and update API collections for status warna |
| 2026-10-14 | `4edc80cf` | perf(api): cache status warna kegiatan endpoints using CacheStd |
| 2026-10-14 | `688ce095` | feat(api): insert StatusWarnaKegiatan and toggle filtering for calendar endpoints |
| 2026-10-14 | `a75920a2` | feat(import): update StatusWarnaKegiatanImport to support latest excel format with multi-tier fuzzy matching and color mappings |
| 2026-10-13 | `ce6cfb1a` | fix(budget): guard multi-period lpj cash in and split 7kaih disbursements |
| 2026-10-13 | `84f649ba` | docs(reports): clean excessive bold markdown syntax for plain-text readability |
| 2026-10-13 | `127a616a` | docs(reports): improve plain-text readability and replace LaTeX syntax in 7KAIH audit report |
| 2026-10-13 | `61874f0c` | docs: clean device paths in docs/README.md to use relative links |
| 2026-10-13 | `d664dd2c` | docs(reports): clean device paths and enhance readability in 7KAIH audit report |
| 2026-10-13 | `fb28997b` | docs(reports): create reports-investigations directory and audit report for 7KAIH Cash In |
| 2026-10-13 | `7abf5354` | feat(event): add excel import for status warna kegiatan in MonitoringEvent |
| 2026-10-13 | `1bcb6714` | feat(event): add StatusWarnaKegiatan Filament resource, policy, and tests |
| 2026-10-13 | `17f331ec` | feat(event): add kode_hex field and seed values to StatusWarnaKegiatan |
| 2026-10-13 | `3012ca36` | feat(event): add id_status_warna_kegiatan foreign field to TanggalPelaksanaanKegiatan |
| 2026-10-13 | `59889add` | feat(event): add StatusWarnaKegiatan model, migration, and seeder |
| 2026-10-13 | `1a1fda9c` | feat(budget): restore available event budget from lpj cash in for subsequent periods |
| 2026-10-13 | `45d6e820` | fix(cetak): optimasi layout pdf lpj agar pas 1 halaman tanpa spillover |
| 2026-10-13 | `4910d1b1` | fix(cetak): sanitasi karakter slash dan backslash pada nama file stream pdf |
| 2026-10-13 | `799c1cb3` | fix(cetak): hilangkan gap kosong tabel dan pindahkan stamp waktu ke header lpj |
| 2026-10-12 | `b2b0f536` | feat(auth): implement PENGURUS_YAYASAN role and executive user with cross-unit read-only visibility |
| 2026-10-12 | `9b22d404` | fix(scorecard): sesuaikan label kartu modal reporting menjadi Realisasi Honorarium |
| 2026-10-12 | `81864e17` | fix(cetak): selaraskan kartu metrik dan tabel cetak rekap dengan total preparation dashboard |
| 2026-10-12 | `d83bcc45` | fix(cetak): sinkronkan perhitungan budget cetak program kerja dengan scorecard dashboard |
| 2026-10-12 | `0dd48986` | fix(cetak): sinkronisasi data anggaran Cetak Rekap dengan Scorecard Dashboard |
| 2026-10-12 | `a63ac5b7` | fix(evaluasi): sinkronisasi struktur loop proposal, budget, dan LPJ pada EvaluasiKuartalHelper |
| 2026-10-12 | `c8d09b92` | feat(evaluasi-kuartal): rekonsiliasi data proposal vs event beranggaran dan transparansi audit modal |
| 2026-10-12 | `4d92ccb2` | fix(honor): resolve coach name matching hijacking bug and sync fix-data from ws-2 |
| 2026-10-09 | `5d5d5501` | feat(lpj): add execution detail modal and drill-down actions in Rekap Pelaksanaan |
| 2026-10-08 | `56f97b57` | fix(scorecard): allow string and all filter for organization_id in budget scorecard drilldown |
| 2026-10-08 | `8030824a` | feat(event): auto-seed preparation and implementation linimasa tasks on proposal or planning approval |
| 2026-10-08 | `bbbc1f26` | feat(scorecard): display total unit breakdown in budget scorecard drilldown and replace recent project tables |
| 2026-10-08 | `e61b5152` | fix(scorecard): implement strict acl isolation for budget metrics and non-event honors |
| 2026-10-06 | `fc27921c` | feat(evaluasi): add clickable scorecard drill-down audit modal with data transparency and accountability reasons |
| 2026-10-06 | `8b6ab7d0` | fix(evaluasi): enforce QueryUtils ACL and multi-tenant unit isolation on dashboard and export |
| 2026-10-06 | `ddc6917c` | feat(evaluasi): add Dashboard Evaluasi Kuartal page with per-unit matrix and excel export |
| 2026-10-06 | `7f31f141` | fix(budget): filter out planning-only items in BudgetItemCounter design phase calculation |
| 2026-10-06 | `11080767` | fix(budget): resolve unbudgeted design event baseline leak and add super admin convert action |
| 2026-10-06 | `8c0f8311` | fix(raci): panggil CreateUserForEmployee dan assign role PIC saat menugaskan PIC Project pada UpdateRaciAction |
| 2026-10-06 | `bb1e9dd6` | fix(monitoring-event): izinkan penampilan event nonaktif pada tabel monitoring event dan lengkapi label filter status |
| 2026-10-06 | `93ac1cc4` | fix(monitoring-event): panggil CreateUserForEmployee dan sinkronkan id_employee frekuensi pada aksi ubah_pic |
| 2026-10-05 | `0fa417ac` | docs(panduan): add end-user manual section to system guide documentation |
| 2026-10-05 | `7a232d79` | refactor(panduan): simplify ContextualHelpAction to use Filament\Actions\Action |
| 2026-10-05 | `4b236b82` | feat(panduan): implement in-app system guide center and contextual help actions |
| 2026-10-05 | `d578d40a` | feat(budget): add Anggaran Tambahan tab and integrate Group Cek approval flow for Finance |
| 2026-10-05 | `446c4871` | fix(budget): replace invalid UnitBudgetCalculator with UnitBudgetCalculationHelper in approval modal description |
| 2026-10-05 | `4d48d675` | docs(budget): add comprehensive flow and user guide for pengajuan anggaran tambahan |
| 2026-10-05 | `4d284538` | fix(event): change target and aktual to text in tujuan events tables to allow long narratives |
| 2026-10-05 | `0f795b8d` | fix(budget): hide transfer pic option and label transfer langsung as transfer |
| 2026-10-05 | `cb04aa8b` | feat(budget): implement pengajuan anggaran tambahan with approval flow, sla, and notification |
| 2026-10-02 | `ad296c05` | feat(perencanaan): include linimasa in pull all event data with date shifting and status rules |
| 2026-10-02 | `d32a5c47` | feat(perencanaan): add linimasa relation manager tab to recurring event planning view |
| 2026-10-02 | `59c39d92` | fix(budget): support dynamic sequential mapping for all existing withdrawal receipts in Sains split command |
| 2026-10-02 | `902af8fa` | feat(budget): add command to split Sains dan keterampilan pengajuan pencairan into periodic allocations and preserve withdrawal receipts |
| 2026-10-02 | `42c888ce` | feat(perencanaan): filter pull data dropdown to approved planning with date and status labels |
| 2026-10-02 | `55bc566f` | fix(lpj): tone down output kunci discrepancy notice from warning to info |
| 2026-10-02 | `f99253e2` | fix(perencanaan): resolve null record TypeError in recurring planning header actions closures |
| 2026-10-02 | `be15bf1c` | feat(perencanaan): add edit action group and improve reactivity for recurring event planning |
| 2026-09-30 | `470babb1` | feat(pelaksanaan): tambahkan tombol aksi generate linimasa default fase pelaksanaan |
| 2026-09-30 | `143b0fe1` | feat(pencairan): izinkan pemilihan tanggal sesi pelaksanaan bebas untuk seluruh frekuensi event |
| 2026-09-30 | `7845f8b6` | feat(cetak): tambahkan ringkasan total budget di atas tabel preview rekap proker |
| 2026-09-29 | `b30321e1` | feat(cetak): sinkronisasi cetak rekap program kerja dengan scorecard dashboard dan rekonsiliasi kas |
| 2026-09-28 | `a239076e` | fix(budget): sembunyikan widget BudgetHealthAlerts dari dashboard anggaran dan nonaktifkan akses view |
| 2026-09-28 | `7dbf2429` | feat(budget): tambahkan project budget totals pada group header, nested column reporting budget (LPJ & Penyerapan), dan perhitungan penyerapan planning vs LPJ |
| 2026-09-28 | `ecd2492d` | feat(pencairan): tambahkan proteksi pemilihan tanggal pelaksanaan terkait status LPJ |
| 2026-09-28 | `c570c918` | feat(pencairan): tambahkan helper text panduan nominal pengajuan anggaran |
| 2026-09-28 | `c427b426` | feat(database): update monetary columns across budget and honor tables to decimal(18, 5) |
| 2026-09-28 | `2b182966` | feat(budget): sembunyikan widget dan modal detail terkait project/event dengan anggaran terbesar |
| 2026-09-28 | `05076db9` | feat(approval-proker): enhance empty state and feedback when viewing projects without pending approvals |
| 2026-09-28 | `25642129` | feat(form): update moneyInput macro to support decimal precision up to 5 digits |
| 2026-09-25 | `6c8b89ef` | fix(approval): resolve not-null constraint violation on status_approved by deleting approval record on draft status |
| 2026-09-25 | `c78c3c51` | refactor(approval): clean up SuperAdminLpjStatusHelper references and import Get utility in ApprovalLpj and ViewLpj |
| 2026-09-25 | `08f42ed0` | feat(approval): add Super Admin LPJ status manager and require cancellation note in ApprovalEvent |
| 2026-09-25 | `74328b58` | fix(budget): repair Daycare disbursement frekuensi mismatch and prevent sync overwrite |
| 2026-09-24 | `ca730c29` | fix(budget): synchronize Desain budget between Chart and Scorecard with baseline backfill |
| 2026-09-24 | `58f2c9fb` | feat(pelaksanaan): optimize RealisasiRundownRelationManager UX with batch date and smart autofill |
| 2026-09-23 | `0145399e` | fix(navigation): refactor shouldRegisterNavigation whitelists to prevent menu disappearance in multi-role mode |
| 2026-09-23 | `e09f5d42` | feat(persiapan): update SLA pengajuan pencairan ambil tunai (>1M 7 hari kerja, <=1M 3 hari kerja) |
| 2026-09-22 | `ffe4f1c3` | feat(budget): add frequency data cleanup and yayasan baseline revert on super admin proposal rollback |
| 2026-09-22 | `376c47f3` | feat(budget): add super admin proposal rollback to planning action |
| 2026-09-22 | `d0bafabf` | fix(budget): preserve design budget 0.0 and label new lines for unbudgeted events |
| 2026-09-21 | `6324cba3` | feat(event): allow adding custom output kunci outside predefined master list |
| 2026-09-20 | `87f60420` | style(honor): clean up spacing in ApprovalHonorKeuangan reject action visibility closure |
| 2026-09-20 | `f9d2b382` | fix(honor): merge fix_data_ws2_bulk into primary BulkActionGroup on ApprovalHonorKeuangan |
| 2026-09-20 | `781284b7` | fix(honor): resolve is_fix_data variable reference in EkskurHonorImporter |
| 2026-09-19 | `954c4621` | fix(honor): maintain consistent report status between WS-1 and WS-2 on reject, fix data, and approve |
| 2026-09-19 | `e2224a08` | test(honor): add comprehensive tests for approve, reject, and fix data actions in ApprovalHonorKeuangan |
| 2026-09-19 | `8b6067fe` | fix(honor): strictly block abnormal coach data from ws2 api without fallback and notify user |
| 2026-09-19 | `85265674` | fix(queue): prevent queue worker fatal error by guarding max_execution_time in console |
| 2026-09-19 | `d2ef1e74` | docs(guidelines): update Section 12 in AGENTS.md with dynamic tab query and filter preservation standards |
| 2026-09-19 | `36295865` | fix(honor): resolve table data loading and query evaluation when switching tabs |
| 2026-09-19 | `ea444d76` | feat(honor): replace batal approve with contextual approve and reject actions |
| 2026-09-19 | `351f8b5d` | docs(guidelines): add Section 12 for table filter preservation standards in AGENTS.md |
| 2026-09-19 | `e9b7dfb4` | fix(honor): preserve active table filters when pulling data and switching tabs |
| 2026-09-19 | `a24c4e33` | fix(honor): resolve undefined variable  in fix_data_ws2_bulk action |
| 2026-09-19 | `6b27f000` | feat(honor): enable live auto-polling and table refresh when fix data ws2 completes |
| 2026-09-19 | `3d02b5a7` | fix(honor): allow fix data ws2 to sync approved unfinalized records and prevent stale deletions |
| 2026-09-19 | `1112de02` | feat(honor): integrate WS-2 fix-data endpoint with background job, record action, and bulk action in ApprovalHonorKeuangan |
| 2026-09-18 | `80d18c92` | docs(guidelines): tambahkan kebijakan auto-commit wajib pasca pengujian di AGENTS.md |
| 2026-09-18 | `2bbdd270` | feat(honor): tambahkan filter tipe/sumber dan status approval pada rekap honor per unit |
| 2026-09-18 | `f13a36ac` | feat(honor): allow Keuangan users to update honor nominal and clean orphan records |
| 2026-09-18 | `4f94c9aa` | fix(honor): preserve updated bulan on finance approval and add batal approve action |
| 2026-09-17 | `42bd17d3` | fix(linimasa): sinkronisasi dan rekonsiliasi status tugas linimasa event frekuensi |
| 2026-09-17 | `5cb950ae` | fix(event): refine url_file saving hook condition to support in-memory syncOriginal |
| 2026-09-17 | `db5c925e` | fix(proker): define activities relation on ProgramKerja and add fallback in revision history modals |
| 2026-09-17 | `fc00fabe` | fix(event): handle null approvalProposal and fix column name on submit_event_unit action |
| 2026-09-17 | `ece0f3ba` | fix(event): preserve linimasa status on copy and add super admin sync action |
| 2026-09-16 | `3fb66715` | feat(honor): add filter tipe / sumber on cetak rekap honor web and pdf |
| 2026-09-16 | `86be9133` | feat(honor): integrate pelatih.jenis and transport from WS-2 into honor source tables and pengajuan_honors |
| 2026-09-16 | `541f5b9f` | feat(budget): add post-approval budget insertion for super admin |
| 2026-09-16 | `94ab7219` | feat(honor): implement CoachNameParser to resolve composite coach names and fix false-positive vendor matching |
| 2026-09-16 | `ecf03012` | feat(honor): klasifikasi status internal/eksternal berbasis ikatan kerja pks dan pkh |
| 2026-09-15 | `8e3f3d90` | fix(honor): prioritaskan kolom bulan pada filter cetak rekap honor |
| 2026-09-15 | `31670b7b` | feat(budget): filter dropdown event defisit dan cash in berbasis cicil lpj dan realisasi |
| 2026-09-15 | `f375d48f` | fix(honor): selaraskan penentuan bulan pengajuan honor berbasis cut-off approved_ku_at |
| 2026-09-14 | `42d23d28` | feat(budget): buka menu defisit dan cash in secara bebas serta optimasi ux dropdown event |
| 2026-09-14 | `b91f8d8f` | feat(honor): implementasi bulk update bulan pada 5 modul honor dengan proteksi status finance |
| 2026-09-14 | `6c0658a6` | feat(event): izinkan edit frekuensi saat proposal reject/belum ada dan selaraskan default frekuensi ke harian |
| 2026-09-14 | `3715126f` | feat(honor): tolak penarikan data kehadiran ws-2 jika approved_kepala_unit_at kosong |
| 2026-09-14 | `b1e07fac` | feat(honor): add WithoutOverlapping middleware to SyncHonorWs2Job to prevent race conditions |
| 2026-09-14 | `b30ac627` | perf(honor): optimize ApprovalHonorKeuangan loading time and eliminate N+1 queries |
| 2026-09-14 | `c49eb7f7` | fix(testing): guard set_time_limit and ini_set in jobs and controllers to avoid resetting test runner max_execution_time |
| 2026-09-14 | `2b270fb6` | test: set max_execution_time=0 and memory_limit=-1 in phpunit.xml to prevent CLI test timeout |
| 2026-09-14 | `88acd252` | fix(notification): unifikasi icon lonceng topbar dan integrasi notifikasi database ke Unified Notification Center |
| 2026-09-11 | `c097a260` | feat(honor): run WS-2 honor import in background queue job with user notifications |
| 2026-09-11 | `7243fa23` | perf(honor): optimize WS-2 honor sync with parallel HTTP requests, caching, and batch transport checks |
| 2026-09-11 | `6f652fdb` | fix(pencairan): tambahkan ignoreRecord false pada validasi unique no_cek group_ceks |
| 2026-09-11 | `b1d08277` | fix(phases): amankan relasi organization dan tanggalPelaksanaanKegiatan pada evaluasi alur manajemen |
| 2026-09-11 | `89f1e27a` | docs(purchasing): tambah dokumentasi alur dan batasan akses role PURCHASING |
| 2026-09-11 | `aac799ab` | feat(manajemen,purchasing): audit role purchasing dan implementasi alur khusus manajemen tanpa linimasa |
| 2026-09-11 | `eae3617b` | feat(honor): batasi akses mutasi rekap honor per orang hanya untuk role keuangan dan super admin |
| 2026-09-10 | `c03f4537` | feat(export): tambah fitur export CSV project report streaming dengan tombol khusus Super Admin |
| 2026-09-10 | `56b82db7` | fix(budget,lpj): audit and fix dashboard anggaran metrics, honor expansion, and approval lpj tabs |
| 2026-09-10 | `67978609` | fix(view): amankan evaluasi variabel opsional pada attachment-preview dan dokumentasikan di AGENTS.md |
| 2026-09-10 | `ce98e5f0` | docs: tambah Checklist Kewaspadaan (Early Warning System) untuk kasus polusi atribut Eloquent di AGENTS.md |
| 2026-09-10 | `37e6b266` | docs: perbarui AGENTS.md dengan skenario _workingDaysCount pada callback submit Filament |
| 2026-09-10 | `2555d027` | fix(pencairan): cegah polusi Eloquent attributes pada properti memoization _workingDaysCount saat submit pengajuan |
| 2026-09-10 | `0f2e979d` | fix(event): cegah polusi Eloquent attributes pada properti memoization cachedQuartal dan dokumentasikan rule di AGENTS.md |
| 2026-09-10 | `86dcfbb1` | feat(table): tambah macro dateInput untuk inline calendar picker dan sinkronisasi tema light/dark |
| 2026-09-10 | `f2baf761` | feat(lpj): change default page pagination to 50 |
| 2026-09-09 | `21c709b5` | fix: perbaiki foreign key id_tgl_frekuensi, typehint summarizer Query Builder, dan pedoman null safety di AGENTS.md |
| 2026-09-09 | `25e92bc2` | feat(event-budget): tambah aksi reset dan sinkronisasi baseline khusus super admin serta auto-sync linimasa |
| 2026-09-09 | `bee8f00d` | fix(anti-idor): izinkan akses view project pada project terlibat dan undangan serta perketat proteksi aksi |
| 2026-09-09 | `c41e782e` | fix(database): ubah kolom teks panjang ke tipe TEXT dan perbaiki konsistensi rollback migrasi |
| 2026-09-09 | `50740445` | feat(event): implementasikan notifikasi pergantian kuartal di perencanaan event, topbar reminder, dan deteksi pergeseran tanggal |
| 2026-09-08 | `6b37a5b7` | feat(lpj): tingkatkan awareness penolakan lpj khusus pic event dengan notifikasi drawer, checklist banner, dan indikator status |
| 2026-09-08 | `6c9a0df3` | perf(event): optimalisasi query, eliminasi n+1, dan harmonisasi rbac pada TanggalFrekuensiPelaksanaanProjectResource dan relation managers |
| 2026-09-08 | `d59f1ca7` | docs(agents): tambahkan aturan pengujian reactive closures, integritas query, dan accessor vs kolom database |
| 2026-09-08 | `a4b803ec` | fix(event): gunakan collection pluck untuk accessor outputKunci pada TanggalPelaksanaanKegiatanForm |
| 2026-09-08 | `f2117ed0` | perf(event): optimalisasi query, eliminasi n+1, dan standardisasi listeners pada TanggalPelaksanaanKegiatanResource dan relation managers |
| 2026-09-08 | `92c7a889` | feat(cetak): ubah seluruh dokumen cetak keuangan menjadi monokrom hitam putih |
| 2026-09-08 | `01e5d426` | fix(shield): daftarkan silent resource PengajuanAnggaranDiambil untuk visibilitas izin di Hak Akses |
| 2026-09-08 | `39e769f3` | feat(filter): hubungkan quartal date ke tahun pelajaran dan tambahkan carryover proker serta isolasi kuartal belum diatur |
| 2026-09-08 | `12036843` | feat(approval-lpj): tab eskalasi ED, modal detail budget & lpj terpadu, dan filter tabel |
| 2026-09-07 | `3826aef2` | fix(shield): daftarkan silent resource RealisasiAnggaran dan LinimasaProgramKerja serta sinkronisasi role SUPER_ADMIN |
| 2026-09-07 | `0bd79b6a` | feat(honor): optimasi resource rekap honor, fix input tanggal chrome, bulk payment, dan auto-filter bulan |
| 2026-09-07 | `380845f5` | fix(anggaran): kualifikasi kolom status_approval pada query pencairan untuk cegah error ambiguous column saat join |
| 2026-09-07 | `828ce0ba` | feat(monitoring): tambah filter status penyelesaian event berbasis submit lpj di dashboard monitoring |
| 2026-09-07 | `bdb4e900` | refactor(monitoring): sesuaikan label kolom kegiatan linimasa pada tabel keterlibatan |
| 2026-09-07 | `abad9fdd` | feat(sso): alert notifikasi toast saat user berhasil login via SSO |
| 2026-09-04 | `620875c0` | docs(api): update Postman collection dengan field jam_mulai, jam_selesai, waktu_pertemuan dan tambah modul Pendalaman Materi |
| 2026-09-04 | `07bc9bd9` | docs(api): tambah contoh response JSON lengkap untuk endpoint honor BP Akademik, BP Non-Akademik, dan Pendalaman Materi |
| 2026-09-04 | `67d1350c` | feat(honor): simpan dan tampilkan waktu pertemuan di seluruh modul honor dan tabel approval keuangan |
| 2026-09-04 | `ca83259f` | perf(event): optimasi query TanggalPelaksanaanKegiatanResource dan eliminasi N+1 |
| 2026-09-04 | `881c64ca` | perf(program-kerja): optimasi query resource dan tabel dengan eliminasi N+1 dan caching agregasi |
| 2026-09-04 | `e7979239` | feat(master): add ProkerIsPendalamanMateri resource and model |
| 2026-09-04 | `308f2744` | feat(honor): integrasi modul honor pendalaman materi dari ws-2 |
| 2026-09-03 | `fe5de535` | refactor(notification): hapus 23 komponen legacy notifikasi topbar beserta view-nya |
| 2026-09-03 | `7bddaa0d` | refactor: remove legacy UpdateAnggaranProgramKerjas resource |
| 2026-09-03 | `94716966` | refactor: relocate SisaCashInSchema to app/Filament/Components/Schema |
| 2026-09-03 | `eba70522` | refactor: remove legacy RealisasiAnggarans and ApprovalLpjs resources, relocate SisaCashInSchema |
| 2026-09-03 | `c64f15a6` | refactor: remove legacy PengajuanAnggaranDiambils, PengajuanAnggaranDiterimas, and PengajuanAnggaranTransfers resources |
| 2026-09-03 | `8a9ff6c4` | refactor: remove legacy PerencanaanProgramKerja page and orphan LinimasaProgramKerjas and PanitiaProgramKerjas resources |
| 2026-09-03 | `9dfcd4a5` | perf: optimize loading time, eager load relations, and add memoization in Filament Resources (prefixes M-U) |
| 2026-09-03 | `fe5c8269` | perf: optimize loading time, eliminate N+1 queries, and add memoization in Filament Resources (prefixes G-L) |
| 2026-09-03 | `fe6f34ce` | refactor: remove obsolete orphan FaseProgramKerjas Filament resource |
| 2026-09-03 | `3a8a4906` | perf: optimize loading time and eager load relations in Filament Resources (prefix E) |
| 2026-09-03 | `466abcf8` | refactor: remove obsolete DaftarMateris and DaftarSDMBukanPanitias Filament resources |
| 2026-09-03 | `6608c85d` | perf: optimize loading time, tab queries, and eager loading in Filament Resources (prefix D) |
| 2026-09-03 | `29d6eb2c` | perf: optimize loading time and tab count queries in Filament Resources (prefix C - CashIns) |
| 2026-09-03 | `399be609` | fix(acl): izinkan special roles PLH, KEUANGAN, dan YAYASAN melihat seluruh project |
| 2026-09-03 | `160502ca` | perf: optimize loading time and eager load relations in Filament Resources (prefix B) |
| 2026-09-03 | `a269425c` | perf: remove heavy budget item tooltip from DisplayBudgetProjectHelper to boost table performance |
| 2026-09-03 | `eccffacb` | perf: optimize loading time and eliminate N+1 queries in Filament Resources (prefix A) |
| 2026-09-03 | `e7eb69cd` | feat(project-report): add reassign PIC project from active PIC events action for resigned PIC edge case |
| 2026-09-03 | `7a42d3b7` | feat(role-switcher): human-readable role labels, format label PIC Project, dan sembunyikan PIC Linimasa dari dropdown |
| 2026-09-03 | `128434dd` | feat(monitoring): identifikasi keterlibatan event sendiri vs event rekan pada table widget dan scorecard |
| 2026-09-03 | `19e39a75` | feat(devops,api): konfigurasi supervisor daemon manager dan interactive live api docs scalar |
| 2026-09-02 | `21df2437` | fix(perencanaan): scoping approval perencanaan ke event multi-tanggal berulang dan cleansing data pekan ekstensi |
| 2026-09-02 | `6e8b0c00` | feat(notification): konsolidasi 23 topbar notification center dengan slide-over drawer dan instant client-side filtering |
| 2026-09-02 | `2e29b6e6` | fix(test): use sqlite in-memory table in LpjSubmitGateTest instead of mockery alias |
| 2026-09-02 | `fa02f65d` | feat(lpj): relasi id_output_outcome dan pencocokan fleksibel output kunci |
| 2026-09-02 | `19e97873` | feat(format): upgrade multiLineFormat with recurring delimiter parser and Filament v4 native list limit |
| 2026-09-02 | `d81a364b` | feat(api): implementasi API Rate Limiting bertingkat dan proteksi brute force |
| 2026-09-02 | `7d657d57` | fix(monitoring): prevent undefined array key program_kerja in scorecard detail modal |
| 2026-09-02 | `27c33292` | feat(observability): implementasi Pilar 3 APM, Health Checks, dan Sentry ready |
| 2026-09-02 | `c36bcb20` | fix(review-notes): guard against missing table or unpersisted models during auto-resolve |
| 2026-09-01 | `1959aac9` | docs: update AGENTS.md with AuthenticateSession password hash synchronization guidelines |
| 2026-09-01 | `455cf948` | fix(auth): prevent AuthenticateSession logout during user impersonation and return |
| 2026-09-01 | `382a9e4b` | feat(review-notes): implement Unified Review Notes & Threading Engine with multi-tenant ACL scoping |
| 2026-09-01 | `75d10cb3` | feat(filter): implement BulanSelectFilter as single source of truth with academic year ordering |
| 2026-09-01 | `5a6ee7d8` | feat(filter): implement OrganizationSelectFilter as single source of truth for unit filters |
| 2026-09-01 | `bbefd4e8` | feat(penjadwalan): implement auto-select quartal filter H-1 month and unify into QuartalSelectFilter |
| 2026-09-01 | `1649c4d3` | feat(auth): harden role switcher, sso multi-role integration, and employee account consolidation |
| 2026-08-28 | `45eda42c` | feat(monitoring): add interactive clickable scorecard and drill-down modals on Dashboard Monitoring |
| 2026-08-28 | `3429c693` | feat(penjadwalan): add interactive clickable scorecard and drill-down modals on Dashboard Penjadwalan |
| 2026-08-28 | `8502a963` | feat(budget): add interactive clickable scorecard and drill-down modals on Dashboard Budget |
| 2026-08-28 | `989cfe62` | feat(honor): add IN / OUT category filter to cetak rekap honor web and PDF |
| 2026-08-28 | `e648d998` | feat(honor): align WS-1 approval/reject with WS-2 session monitoring_id and improve finance approval UX |
| 2026-08-28 | `d68337e6` | perf(pencairan): optimize pencairan CRUD queries, add batch calculation, and filter selected budget items |
| 2026-08-27 | `67912711` | feat(honor): sesuaikan penanganan multi-pelatih per monitoring_id dan sinkronisasi approval WS-2 |
| 2026-08-27 | `fae7eff4` | p |
| 2026-08-27 | `0d1e9298` | fix(filament): configure null-safe closures for DeleteAction, RestoreAction, and ForceDeleteAction |
| 2026-08-27 | `208b9184` | fix(auth): add organization relationship method to User and Employee models |
| 2026-08-27 | `161fcac0` | fix(event): prevent null employee error in event pages and relation managers |
| 2026-08-27 | `575361cf` | fix(honor): resolve ambiguous column unit in RekapHonorPerUnit subquery |
| 2026-08-27 | `ba74442b` | feat: implement interactive scorecard dashboard with drill-down modal and updated budget metrics |
| 2026-08-26 | `b2de81a6` | fix(pencairan): format and normalize long no_rekening from scientific notation to readable string |
| 2026-08-26 | `7c953431` | feat(honor): implementasi fitur merge rekapitulasi dan penyelarasan status label IN/OUT berbasis kepegawaian |
| 2026-08-26 | `7afbd2d9` | feat(perencanaan): add Perencanaan Berulang menu to Perencanaan Project navigation group with approved proposal scoping and quartal filter |
| 2026-08-24 | `30decd48` | feat(budget): integrasi perhitungan Cash In dan Defisit ke Total Budget Tersedia |
| 2026-08-24 | `7b1e63dd` | fix method does not exist |
| 2026-08-24 | `62ea3376` | fix(linimasa): perbaiki status dan tanggal aktual selesai saat upload attachment |
| 2026-08-24 | `67e142c8` | feat(role-switcher): tingkatkan simulasi role unit, quick user search impersonasi, action impersonate di tabel user, dan audit logging |
| 2026-08-24 | `02b42a6b` | feat(employee): integrasi penuh sync pegawai & relasi posisi penugasan dari WS-4 |
| 2026-08-24 | `1f3bf291` | feat(event-frekuensi): dukung penarikan data peserta didik multi-kelas & seluruh kelas sekaligus |
| 2026-08-24 | `42666453` | feat(activity-log): add activitylog:clean-safe command with permanent preservation for organization logs and clean unused imports |
| 2026-08-23 | `c614c19e` | fix(sso): fallback callback_base_url kosong agar callback_url link request selalu absolut |
| 2026-08-23 | `e397a363` | style(sso): center konten halaman Akun SSO secara vertikal & horizontal |
| 2026-08-23 | `57a8b477` | style(sso): percantik tampilan halaman Akun SSO & rapikan deklarasi |
| 2026-08-23 | `105eba29` | feat(sso): halaman status & tombol linking akun SSO di panel admin |
| 2026-08-23 | `e89512bc` | fix(sso): perbaiki format token integration & hardening launch/callback |
| 2026-08-21 | `0d9af930` | feat(api): implement automatic webhook sync endpoints for WS-4 and WS-2 |
| 2026-08-21 | `0d16a5af` | p |
| 2026-08-21 | `ca1b2d9c` | feat(activity-log): implement universal user activity logging, observer unification, FK transformer, and vanilla CSS detail modal |
| 2026-08-21 | `afc07ec7` | feat(sso): implement manifest metadata, account introspect, and route aliases |
| 2026-08-21 | `a3c3ab03` | implementasi filter tahun ajaran & menu prokerisbinpres |
| 2026-08-20 | `36da73da` | fix(livewire): ensure single root element in role-switcher-dropdown view |
| 2026-08-20 | `da85d5a0` | feat(sso): implement centralized SSO client, topbar role switcher, HMAC webhooks, and notification aggregator |
| 2026-08-20 | `7ea4acff` | feat(honor): pratinjau rekap sebelum approval dan default filter bulan sesuai cutoff |
| 2026-08-20 | `734bfdf8` | feat(honor): tambah kolom dan filter IN/OUT di rekap honor per orang dan cetak honor |
| 2026-08-20 | `12b8836a` | feat(honor): agregasi rekap honor per orang lintas unit dan lintas sumber data |
| 2026-08-20 | `94915273` | fix bug rekap honor unit |
| 2026-08-20 | `1708b08d` | fix bug rekap honor unit |
| 2026-08-20 | `887b80fc` | tes |
| 2026-08-20 | `0c03e639` | opsi memilih kolom kehadiran di cetak peserta, panitia, sdm |
| 2026-08-20 | `98476465` | improve ui ux & cetak peserta, panitia, sdm |
| 2026-08-20 | `359eb936` | defisit budget & pengeluaran untuk keuangan |
| 2026-08-19 | `2d2b2523` | feat(security): amankan URL cetak, preview, dan export dari IDOR |
| 2026-08-19 | `fcbe8028` | feat(security): integrate opcodesio/log-viewer for SUPER_ADMIN with tests |
| 2026-08-19 | `1812813a` | test |
| 2026-08-19 | `80d9d09b` | fix styling notification |
| 2026-08-19 | `1b9191a1` | export excell mpp & fix renggang notification |
| 2026-08-19 | `b32aef8a` | update preview attachment agar jadi single source |
| 2026-08-19 | `9b828eba` | update unit test |
| 2026-08-18 | `648f7f6e` | add policy |
| 2026-08-18 | `fa952bde` | fix(test): update ExampleTest and clean PenjadwalanEfektifHelperTest mock |
| 2026-08-18 | `3afdcac4` | feat(honor): add resources for Bina Prestasi Akademik and Non-Akademik, and enhance honor forms |
| 2026-08-18 | `27958a27` | fix(honor): make id_employee nullable, support external coach and moneyInput in HonorEkskurForm |
| 2026-08-18 | `6b6c199e` | fix final implementasi plan phase 1 |
| 2026-08-18 | `82e11748` | refactor(user-org): clean up legacy id_organization and users.id_organization across codebase |
| 2026-08-18 | `1ba9772d` | implementation plan phase 1 |
| 2026-08-14 | `8b77db8b` | unit test & integration test |
| 2026-08-14 | `c8078b1b` | fix error filter unit di approval proposal event |
| 2026-08-14 | `1a76711b` | add key approved ku on honor api |
| 2026-08-14 | `bb00da9e` | fix sinkronisasi api bina prestasi non akademik |
| 2026-08-14 | `96410dc8` | binpres non akademik |
| 2026-08-14 | `a11afbd6` | unit test & integration test fase desain |
| 2026-08-14 | `6af21d03` | implementasi perhitungan budget transport honor |
| 2026-08-14 | `68508c19` | update dokumen |
| 2026-08-14 | `9fc22bc9` | implementasi guard budget honor di pencairan anggaran dan lpj |
| 2026-08-14 | `ab103447` | implementasi guard budget honor ekskur |
| 2026-08-13 | `225a067f` | implement tanggal cutoff di honor binpres |
| 2026-08-13 | `75ad7ed9` | catatan reject proposal |
| 2026-08-13 | `fb1e6721` | catatan reject proposal |
| 2026-08-13 | `acdb7398` | fix otomasi transport honor non ekskur |
| 2026-08-13 | `c2581bdf` | fix kalkulasi honor ekskur + transportnya |
| 2026-08-13 | `50a04786` | binpres |
| 2026-08-13 | `a385da5f` | fix tarik data siswa di rincian peserta event |
| 2026-08-13 | `af52f642` | binpres |
| 2026-08-12 | `28393d77` | update linimasa agar support upload gambar |
| 2026-08-12 | `4fa5a3fd` | open tarik data siswa agar tidak tergatekeep |
| 2026-08-12 | `ca369621` | ganti layout cetak bukti penerimaan cash in |
