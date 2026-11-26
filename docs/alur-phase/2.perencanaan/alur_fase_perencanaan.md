# Alur Fase Perencanaan (Planning Phase Flow)

> Dokumentasi **produksi** status fase Perencanaan: transisi `StatusApprovalProposal` (approval budget event/proposal) dan `StatusPerencanaan` (approval planning per frekuensi), penulisan stamp, gate submit, SLA eskalasi, aturan budget, konflik jadwal, sinkronisasi data, serta mapping penyelesaian linimasa.
>
> Pasangan:
> - [`event_transition.md`](../event_transition.md) = **konsumsi** skor fase (`getPerencanaanScore`: SUBMITTED=10 / APPROVED=20, gate `isDataSyncComplete`, gate `status_perencanaan=APPROVED` untuk Perencanaan→Persiapan). Tidak diulang di sini.
> - [`alur_fase_desain.md`](../1.desain/alur_fase_desain.md) = fase sebelumnya. Gate masuk Perencanaan: `ProgramKerja.status_approval = DIAPPROVE_PLH` AND `isDataSyncComplete()`.
> - [`lpj-approval-flow-analysis.md`](../5.pelaporan/lpj-approval-flow-analysis.md) = domain LPJ pakai enum `StatusApprovalProposal` yang sama tapi chain berbeda (SLA 7 hari). Jangan tertukar.

## 1. Konteks

Pada detail Project, tab tanggal pelaksanaan Desain menampilkan snapshot awal. Tab **Tanggal pelaksanaan (Perencanaan)** menampilkan data terkini semua event project. Header setiap event menampilkan **Fase event** berdasarkan perhitungan progres event dan **Status proposal** berdasarkan status pengajuan atau persetujuan. Event yang belum memiliki proposal menampilkan **Belum ada proposal**.

Fase Perencanaan dijalankan oleh **dua state machine independen**:

| State machine | Kolom | Model | Skala |
|---|---|---|---|
| `StatusApprovalProposal` | `approval_proposal.status_approved` | `ApprovalProposal` (hasOne via `TanggalPelaksanaanKegiatan::approvalProposal()`) | Per event (blueprint) — approval budget |
| `StatusPerencanaan` | `tanggal_frekuensi_pelaksanaan_project.status_perencanaan` | `TanggalFrekuensiPelaksanaanProject` | Per frekuensi/tanggal pelaksanaan — approval planning |

Sembilan file titik mulai:

| File | Peran |
|---|---|
| `app/Utils/Event/EventPlanningHelper.php` | Facade: catatan, canEdit, copy/sync delegasi, kolom aturan bisnis, filter quartal, konflik jadwal |
| `app/Filament/Resources/TanggalPelaksanaanKegiatans/TanggalPelaksanaanKegiatanResource.php` | Resource 'Perencanaan Project'; 17 pages (edit sub-pages, view, pencairan, honor, project-manajemen) |
| `app/Filament/Resources/TanggalPelaksanaanKegiatans/Pages/EditTanggalPelaksanaanKegiatan.php` | Edit event: cek konflik, snapshot Desain, sync peserta/tanggal |
| `app/Filament/Resources/TanggalPelaksanaanKegiatans/Pages/ViewTanggalPelaksanaanKegiatan.php` | Hub approval event; semua header action `StatusApprovalProposal`; tab infolist + relation managers |
| `app/Filament/Resources/TanggalFrekuensiPelaksanaanProjects/Pages/ViewTanggalFrekuensiPelaksanaanProject.php` | Approval `StatusPerencanaan` per frekuensi: submit/approve/reject |
| `app/Filament/Resources/TanggalPelaksanaanKegiatans/RelationManagers/LinimasaProgramKerjaRelationManager.php` | CRUD linimasa event; sync + restore default tasks |
| `app/Filament/Resources/TanggalPelaksanaanKegiatans/RelationManagers/TanggalFrekuensiPelaksanaanProjectRelationManager.php` | List frekuensi berulang (multi-tanggal); link ke view perencanaan |
| `app/Filament/Pages/Event/ApprovalEvent.php` | Page KEUANGAN/PLH/YAYASAN; tabs per status; cancel/cleansing SUPER_ADMIN |
| `app/Filament/Resources/ApprovalProposals/ApprovalProposalResource.php` | Resource KEPALA_UNIT/SUPER_ADMIN; table approve/reject/eskalasi SLA |

## 2. Diagram state machine `StatusApprovalProposal`

```mermaid
stateDiagram-v2
    [*] --> DIAJUKAN: PIC submit proposal
    DIAJUKAN --> DIAJUKAN_KE_FINANCE: Kepala Unit approve (ada budget)
    DIAJUKAN --> DIAPPROVE_KEPALA_UNIT: Kepala Unit approve (tanpa budget) + copyData
    DIAJUKAN --> DIREJECT_KEPALA_UNIT: Kepala Unit reject
    DIAJUKAN --> DIAJUKAN_KE_FINANCE_OLEH_UNIT: Unit eskalasi (SLA 5 hari, ada budget)
    DIAJUKAN --> DIAPPROVE_UNIT: Unit eskalasi (SLA 5 hari, tanpa budget)
    DIAJUKAN_KE_FINANCE --> DIAPPROVE_FINANCE: Keuangan approve (unit <= 5% baseline) + copyData
    DIAJUKAN_KE_FINANCE --> DIAJUKAN_KE_EXECUTIVE_DIRECTOR: Keuangan eskalasi (unit > 5% baseline)
    DIAJUKAN_KE_FINANCE --> DIREJECT_FINANCE: Keuangan reject
    DIAJUKAN_KE_FINANCE_OLEH_UNIT --> DIAPPROVE_FINANCE: Keuangan approve + copyData
    DIAJUKAN_KE_FINANCE_OLEH_UNIT --> DIAJUKAN_KE_EXECUTIVE_DIRECTOR: Keuangan eskalasi
    DIAJUKAN_KE_FINANCE_OLEH_UNIT --> DIREJECT_FINANCE: Keuangan reject
    DIAJUKAN_KE_EXECUTIVE_DIRECTOR --> DIAJUKAN_KE_YAYASAN: PLH eskalasi ke Yayasan
    DIAJUKAN_KE_EXECUTIVE_DIRECTOR --> DIREJECT_EXECUTIVE_DIRECTOR: PLH reject
    DIAJUKAN_KE_YAYASAN --> DIAPPROVE_FINANCE: Yayasan approve + naikkan baseline + copyData
    DIAJUKAN_KE_YAYASAN --> DIREJECT_YAYASAN: Yayasan reject
    DIREJECT_KEPALA_UNIT --> DIAJUKAN: PIC resubmit
    DIREJECT_FINANCE --> DIAJUKAN: PIC resubmit
    DIREJECT_EXECUTIVE_DIRECTOR --> DIAJUKAN: PIC resubmit
    DIREJECT_YAYASAN --> DIAJUKAN: PIC resubmit
    DIAPPROVE_FINANCE --> [*]: terminal → gate isReadyForPersiapan terbuka
    DIAPPROVE_KEPALA_UNIT --> [*]: terminal (tanpa budget)
    DIAPPROVE_UNIT --> [*]: terminal (tanpa budget)
```

Catatan: `DIAPPROVE_EXECUTIVE_DIRECTOR(12)` ada di enum tapi **tidak dipakai** di alur event — approve Yayasan menetapkan `DIAPPROVE_FINANCE` langsung. `DIAPPROVE_FINANCE` adalah terminal utama yang membuka gate `isReadyForPersiapan()` untuk submit perencanaan per frekuensi.

## 3. Enum `StatusApprovalProposal`

`app/Enums/StatusApprovalProposal.php` — `enum StatusApprovalProposal: int implements HasColor, HasLabel`.

| Konstanta | Nilai | Label | Warna |
|---|---|---|---|
| `DIAJUKAN` | 0 | Submitted | info |
| `DIAPPROVE_FINANCE` | 1 | Approved by Finance | success |
| `DIAJUKAN_KE_FINANCE` | 2 | Submitted to Finance | info |
| `DIREJECT_KEPALA_UNIT` | 3 | Rejected by Head of Unit | danger |
| `DIREJECT_FINANCE` | 4 | Rejected by Finance | danger |
| `DIAJUKAN_KE_FINANCE_OLEH_UNIT` | 5 | Submitted by Unit | info |
| `DIAPPROVE_KEPALA_UNIT` | 6 | Approved by Head of Unit | success |
| `DIAPPROVE_UNIT` | 7 | Approved by Unit | success |
| `DIAJUKAN_KE_EXECUTIVE_DIRECTOR` | 8 | Submitted to Executive Director | info |
| `DIREJECT_EXECUTIVE_DIRECTOR` | 9 | Rejected by Executive Director | danger |
| `DIAJUKAN_KE_YAYASAN` | 10 | Submitted to Foundation | info |
| `DIREJECT_YAYASAN` | 11 | Rejected by Foundation | danger |
| `DIAPPROVE_EXECUTIVE_DIRECTOR` | 12 | Approved by Executive Director | success |

**Label kondisional** (`:24-28,47-51`): bila actor `MANAJEMEN`, `DIAPPROVE_KEPALA_UNIT` → label `'Submitted to Finance'`, color `'info'`.

Helper (return array case):
- `pendingFinance()` → `[DIAJUKAN_KE_FINANCE, DIAJUKAN_KE_FINANCE_OLEH_UNIT]` (`:60-66`)
- `pendingED()` → `[DIAJUKAN_KE_EXECUTIVE_DIRECTOR]` (`:68-73`)
- `pendingYayasan()` → `[DIAJUKAN_KE_YAYASAN]` (`:75-80`)
- `rejected()` → `[DIREJECT_KEPALA_UNIT, DIREJECT_FINANCE, DIREJECT_EXECUTIVE_DIRECTOR, DIREJECT_YAYASAN]` (`:87-95`)
- `approvedOrAdvancedKU()` → `[DIAPPROVE_KEPALA_UNIT, DIAPPROVE_UNIT, DIAPPROVE_FINANCE, DIAJUKAN_KE_FINANCE, DIAJUKAN_KE_FINANCE_OLEH_UNIT, DIAJUKAN_KE_EXECUTIVE_DIRECTOR, DIAJUKAN_KE_YAYASAN]` (`:102-113`)
- `readyForPersiapan()` → `[DIAPPROVE_KEPALA_UNIT, DIAPPROVE_UNIT, DIAPPROVE_FINANCE]` (`:120-127`)

Instance method `isX()`: `isPendingFinance()`, `isRejected()`, `isApprovedOrAdvancedKU()`, `isReadyForPersiapan()`. **Tidak ada** `isPendingED()`/`isPendingYayasan()` — hanya static `pendingED()`/`pendingYayasan()`.

## 4. Diagram state machine `StatusPerencanaan`

`app/Enums/StatusPerencanaan.php` — `SUBMITTED=1` (info), `APPROVED=2` (success), `REJECTED=3` (danger).

```mermaid
stateDiagram-v2
    [*] --> null_state: Frekuensi dibuat
    null_state --> SUBMITTED: PIC submit perencanaan (gate isReadyForPersiapan)
    REJECTED --> SUBMITTED: PIC resubmit
    SUBMITTED --> APPROVED: Kepala Unit approve + copyPlanningToPreparation
    SUBMITTED --> REJECTED: Kepala Unit reject + revisiPerencanaan
    APPROVED --> [*]: terminal → gate Perencanaan→Persiapan terbuka
    null_state --> APPROVED: copyDataToFirstFrekuensi (auto, saat approve proposal)
```

Catatan penting: `EventDataSyncHelper::copyDataToFirstFrekuensi()` (`:81`) **memaksa** frekuensi pertama → `APPROVED` otomatis saat KEPALA_UNIT/KEUANGAN/YAYASAN approve proposal. Frekuensi pertama membypass alur submit/approve manual.

## 5. Katalog transisi `StatusApprovalProposal`

| Dari → Ke | Role | Lokasi trigger (file:line) | Stamp ditulis | Side effect |
|---|---|---|---|---|
| (baru) → `DIAJUKAN` | PIC | `ViewTanggalPelaksanaanKegiatan.php:653` (`submit_event`) | `stamp_diajukan_ke_kepala_unit` | `copyPesertaToDateFrekuensi` |
| rejected → `DIAJUKAN` | PIC | `ViewTanggalPelaksanaanKegiatan.php:727` (`resubmit_event`) | `stamp_diajukan_ke_kepala_unit` | `copyPesertaToDateFrekuensi` |
| `DIAJUKAN` → `DIAJUKAN_KE_FINANCE` | KEPALA_UNIT | `ViewTanggalPelaksanaanKegiatan.php:189` (`submit_event_kepala_unit`); `ApprovalProposalsTable.php:164` | `stamp_diapprove_kepala_unit` | — |
| `DIAJUKAN` → `DIAPPROVE_KEPALA_UNIT` | KEPALA_UNIT | `ViewTanggalPelaksanaanKegiatan.php:190-193`; `ApprovalProposalsTable.php:164` (no budget) | `stamp_diapprove_kepala_unit` | `copyDataToFirstFrekuensi` |
| `DIAJUKAN` → `DIREJECT_KEPALA_UNIT` | KEPALA_UNIT | `ViewTanggalPelaksanaanKegiatan.php:222` (`reject_event`); `ApprovalProposalsTable.php:185` | — | Membuat `RevisiEvent` (catatan reject) |
| `DIAJUKAN` → `DIAJUKAN_KE_FINANCE_OLEH_UNIT` | UNIT | `ViewTanggalPelaksanaanKegiatan.php:322` (`submit_event_unit`); `ApprovalProposalsTable.php:252` | `stamp_diapprove_kepala_unit`, `stamp_waktu_under_review` | — |
| `DIAJUKAN` → `DIAPPROVE_UNIT` | UNIT | `ViewTanggalPelaksanaanKegiatan.php:323-326` (no budget); `ApprovalProposalsTable.php:252` | `stamp_diapprove_kepala_unit`, `stamp_waktu_under_review` | `copyDataToFirstFrekuensi` |
| pendingFinance → `DIAPPROVE_FINANCE` | KEUANGAN | `ViewTanggalPelaksanaanKegiatan.php:357` (`ApproveKeuangan`); `ApprovalEvent.php:246` (`submit_event`) | `stamp_waktu_approved` | `copyDataToFirstFrekuensi` |
| pendingFinance → `DIAJUKAN_KE_EXECUTIVE_DIRECTOR` | KEUANGAN | `ViewTanggalPelaksanaanKegiatan.php:384` (`EskalasiKeED`); `ApprovalEvent.php:272` (`eskalasi_ke_ed`) | `stamp_waktu_under_review` | — |
| pendingFinance → `DIREJECT_FINANCE` | KEUANGAN | `ViewTanggalPelaksanaanKegiatan.php:540` (`reject_event_keuangan`); `ApprovalEvent.php:375` (`reject_event`) | — | Membuat `RevisiEvent` (catatan reject) |
| `DIAJUKAN_KE_EXECUTIVE_DIRECTOR` → `DIAJUKAN_KE_YAYASAN` | PLH | `ViewTanggalPelaksanaanKegiatan.php:407` (`EskalasiKeYayasan`); `ApprovalEvent.php:291` (`eskalasi_ke_yayasan`) | `stamp_waktu_under_review` | — |
| `DIAJUKAN_KE_EXECUTIVE_DIRECTOR` → `DIREJECT_EXECUTIVE_DIRECTOR` | PLH | `ViewTanggalPelaksanaanKegiatan.php:432` (`RejectED`); `ApprovalEvent.php:362` (`reject_event`) | — | Membuat `RevisiEvent` (catatan reject) |
| `DIAJUKAN_KE_YAYASAN` → `DIAPPROVE_FINANCE` | YAYASAN | `ViewTanggalPelaksanaanKegiatan.php:477` (`ApproveYayasan`); `ApprovalEvent.php:338` (`approve_yayasan`) | `stamp_waktu_approved` | `org.anggaran_organization += totalBudget` (naikkan baseline), `copyDataToFirstFrekuensi` |
| `DIAJUKAN_KE_YAYASAN` → `DIREJECT_YAYASAN` | YAYASAN | `ViewTanggalPelaksanaanKegiatan.php:516` (`RejectYayasan`); `ApprovalEvent.php:362` (`reject_event`) | — | Membuat `RevisiEvent` (catatan reject) |
| `DIAPPROVE_FINANCE` → `DIREJECT_FINANCE` | SUPER_ADMIN | `ApprovalEvent.php:400` (`cancel_approval`) | `stamp_waktu_approved=null` | revert `org.anggaran_organization -= totalBudget` bila `stamp_waktu_under_review` non-null; hapus data frekuensi Planning+Persiapan; reset `status_perencanaan=null` |

Tambahan SUPER_ADMIN: `cleansing_data` (`ApprovalEvent.php:480`) — bukan transisi status; bersihkan data sampah frekuensi/persiapan pada proposal yang reject/diajukan ulang.

## 6. Katalog transisi `StatusPerencanaan`

| Dari → Ke | Role | Lokasi trigger | Side effect |
|---|---|---|---|
| null/REJECTED → `SUBMITTED` | PIC | `ViewTanggalFrekuensiPelaksanaanProject.php:187` (`submit_perencanaan`) | `submitted_at=now()` |
| `SUBMITTED` → `APPROVED` | KEPALA_UNIT | `ViewTanggalFrekuensiPelaksanaanProject.php:232` (`approve_perencanaan`) | `copyPlanningToPreparation` |
| `SUBMITTED` → `REJECTED` | KEPALA_UNIT | `ViewTanggalFrekuensiPelaksanaanProject.php:259` (`reject_perencanaan`) | `revisiPerencanaan()->create(keterangan_revisi, id_user)` |

Gate `submit_perencanaan`: disabled bila `getPerencanaanSubmitBlockReason()` mengembalikan alasan — yaitu `approvalProposal` null, `status_approved.isReadyForPersiapan()` false, linimasa frekuensi kosong, atau masih terdapat tugas `Planning` di linimasa frekuensi yang belum selesai (`status != 1` atau `aktual_selesai` null).
Data perencanaan berulang (termasuk yang disalin via `Salin Rencana dari Pelaksanaan Sebelumnya`) berstatus draft (`null`) dan **tetap bisa diedit** sebelum disubmit, baik via tombol header `Ubah Perencanaan`, tombol baris tabel `Ubah`, maupun tombol edit per-tab. Setiap halaman edit frekuensi (`EditTanggalFrekuensiPelaksanaanProject`, `EditPanitiaEventFrekuensi`, `EditDaftarMateriFrekuensi`, `EditSdmEventFrekuensi`, `EditRincianKebutuhanEventFrekuensi`, `EditRundownEventFrekuensi`) otomatis memperbarui `status` & `aktual_selesai` tugas `Planning` terkait saat disimpan. Jika terlanjur disubmit, form terkunci dan Kepala Unit dapat melakukan `reject_perencanaan` agar status kembali ke `REJECTED` dan dapat diedit kembali oleh PIC.

### Salinan rencana antarfrekuensi

PIC/PIC_EVENT memilih **ID frekuensi sumber**, dengan label nama event, tanggal aktual jadwal dan ID; sumber harus aktif, lebih awal dari tujuan, berstatus perencanaan APPROVED, dalam program kerja yang sama dan lolos ACL serta tahun pelajaran aktif. Tujuan harus frekuensi kedua atau berikutnya pada event multi-tanggal, berstatus draft/REJECTED. Syarat diperiksa kembali di server saat menyalin, bukan hanya melalui visibilitas tombol. Pada modal, sistem otomatis memilih frekuensi disetujui terbaru (`latestOptionId`) sebagai nilai awal agar PIC cukup memeriksa ringkasan sebelum menyalin.

`RecurringEventPlanCopy` mengambil data rencana **terbaru** dari sumber: apabila sumber telah memiliki data pada tabel Persiapan (`*_persiapans`), lima komponen rencana (materi, panitia beserta aktor, kebutuhan beserta rincian, rundown beserta pemetaan materi ke ID baru, SDM non-panitia beserta aktor) dibaca dari `*_persiapans`; jika belum ada, dibaca dari tabel Perencanaan sumber. Selain itu, `sasaranPeserta` (tanpa `realisasi_peserta`) dan `rincianPeserta` (dengan `kehadiran` di-reset ke `false`) ikut disalin agar di fase Persiapan PIC tidak perlu menarik ulang data peserta, beserta struktur linimasa semua fase **selain Design**. Untuk tanggal linimasa (`rencana_mulai`, `rencana_selesai`), mode default (`period`) menyesuaikan tanggal sesuai fase terhadap jadwal event tujuan (`Planning`/`Preparation`: `tanggal_mulai - 1 bulan` s/d `tanggal_selesai - 1 minggu`, `Implementation and Monitoring`: `tanggal_mulai` s/d `tanggal_selesai`, `Reporting and Evaluation`: `tanggal_selesai + 1 hari` s/d `+ 2 minggu`), sedangkan mode alternatif (`shift`) menggeser sebesar selisih awal kedua frekuensi. Tanggal kebutuhan dan tanggal rundown digeser sebesar selisih awal kedua frekuensi (dengan peringatan ringkasan bila tanggal rundown melewati tanggal selesai tujuan). Nilai tanggal opsional yang null tetap null. Untuk status linimasa hasil salinan: tugas fase `Preparation`, `Implementation and Monitoring`, dan `Reporting and Evaluation` di-reset menjadi belum selesai (`status = 0`, `aktual_selesai = null`); tugas `Planning` yang bersifat level proposal induk (seperti `Membuat tujuan event`, `Sinkronisasi budget event`, `Penyusunan Rencana Kegiatan Tahunan`), `Melengkapi data event (lokasi, output kunci, dll)`, serta tugas `Planning` yang relasi rencananya terisi di tujuan otomatis berstatus selesai (`status = 1`), sedangkan tugas daftar yang datanya kosong tetap berstatus belum selesai. Lampiran (`url_file`) tidak disalin. Pada tabel linimasa frekuensi (`LinimasaEventFrekuensiRelationManager`), link kegiatan `Planning` yang dapat diedit per frekuensi diarahkan ke halaman edit frekuensi terkait (atau tab view jika terkunci), sementara tugas khusus proposal induk diarahkan ke halaman event induk dan `slug` dinormalisasi ke ID frekuensi tujuan. Desain tetap menjadi referensi induk; baris Design tujuan yang sudah ada dipertahankan. Approval, transaksi keuangan, hasil realisasi aktual, dan dokumen LPJ tidak disalin.

Ringkasan modal menunjukkan sumber/tujuan dan jumlah setiap bagian yang akan diganti, termasuk pengosongan bagian tujuan jika sumber kosong. Pengguna harus mengonfirmasi penggantian. Linimasa sumber tanpa rencana selain Design ditolak; tidak ada fallback ke blueprint atau frekuensi pertama. Seluruh penggantian berjalan dalam transaksi dan dibatalkan jika referensi materi tidak sah. Tidak ada migrasi atau rekonsiliasi otomatis atas Agustus/event 382.

Untuk kasus historis Agustus 19329/event 382, tersedia command administratif terpisah `event:reconcile-forum-august` versi v2. Sesuai penegasan pengguna, seluruh 22 tugas dan isi rencana Agustus mengikuti Juli, termasuk KSP; tanggal digeser +28 hari sesuai jadwal. Empat tugas khusus Agustus masuk arsip audit beserta status/aktual/path bukti, sementara file bukti tetap disimpan. Baris pasangan mempertahankan ID, status, aktual dan lampiran Agustus. Approved dan approval Kepala Unit dipertahankan tanpa submit/persetujuan ulang. Tidak berjalan otomatis saat deploy atau membuka halaman. Rincian pengaman, kesamaan rencana penuh dan upgrade v1 ada pada [laporan rekonsiliasi penuh](../../reports-investigations/2026-10-30-rekonsiliasi-penuh-linimasa-forum-agustus.md).

Cara singkat: `php artisan event:reconcile-forum-august --dry-run`, lalu `php artisan event:reconcile-forum-august --apply`. Mode ini memakai database konfigurasi aplikasi, mengelola rencana/hash versi v2 otomatis, dan mencatat audit sebagai sistem terminal tanpa mengatasnamakan akun aplikasi. Operator SUPER_ADMIN dan hash eksplisit hanya diperlukan pada mode lanjutan dengan parameter manual. Pengaman snapshot, validasi operasi, transaksi dan approval berlaku pada kedua mode.

Pada approval perencanaan frekuensi yang sudah memiliki linimasa, propagasi ke Persiapan mempertahankan linimasa tersebut agar perubahan sumber tidak ditimpa blueprint. Objek rencana tetap diteruskan ke tabel Persiapan, termasuk pemetaan materi rundown ke `id_daftar_materi_persiapan` untuk cetak PDF. Status APPROVED dan propagasi ditulis dalam transaksi yang sama. Jalur penyiapan frekuensi pertama dari event induk tetap menggunakan perilaku sebelumnya.

## 7. Kolom stamp & model `ApprovalProposal`

`app/Models/ApprovalProposal.php` — tabel `approval_proposal`.

```php
protected $fillable = [
    'id_program_kerja', 'status_under_review', 'stamp_waktu_under_review',
    'status_approved', 'stamp_waktu_approved', 'id_tanggal_pelaksanaan_kegiatan',
    'stamp_diajukan_ke_kepala_unit', 'stamp_diapprove_kepala_unit'
];
protected $casts = ['status_approved' => StatusApprovalProposal::class];
```

| Stamp | Tipe | Ditulis saat |
|---|---|---|
| `stamp_diajukan_ke_kepala_unit` | timestamp | PIC submit/resubmit (DIAJUKAN) |
| `stamp_diapprove_kepala_unit` | timestamp | KEPALA_UNIT / UNIT eskalasi approve |
| `stamp_waktu_under_review` | dateTime | UNIT eskalasi / KEUANGAN eskalasi / PLH eskalasi |
| `stamp_waktu_approved` | dateTime | KEUANGAN / YAYASAN approve |

Relasi: `programKerja()` (`:27-30`), `tanggalPelaksanaanKegiatan()` (`:32-35`).

**Caveat**: inkonsistensi tipe — `stamp_diajukan_ke_kepala_unit` & `stamp_diapprove_kepala_unit` = `timestamp`, sedangkan `stamp_waktu_under_review` & `stamp_waktu_approved` = `dateTime`. `status_under_review` fillable tapi **tidak pernah ditulis**. `triggered_by_event` bukan kolom `ApprovalProposal` — runtime property `Organization` (`app/Models/Organization.php:149`), set di `ViewTanggalPelaksanaanKegiatan.php:483` untuk anotasi activity-log.

## 8. Gate & aturan bisnis

- **Submit gate proposal** — `TanggalPelaksanaanKegiatan::getSubmitBlockReason()` (`app/Models/TanggalPelaksanaanKegiatan.php:242-272`). Return reason string bila blocked, null bila boleh submit:
  1. Linimasa kosong → `"Perlu membuat linimasa terlebih dahulu"`.
  2. Ada linimasa dengan `rencana_mulai`/`rencana_selesai`/`id_employee` kosong → `"Tidak bisa submit: Rencana mulai, rencana selesai, dan PIC di linimasa event perlu dilengkapi."`.
  3. Ada linimasa `input_phase='Planning'` dengan `aktual_selesai` kosong → `"Tidak bisa submit: Terdapat fase Planning yang belum diselesaikan."`.
  Dipakai tooltip + disabled `submit_event`/`resubmit_event`.

- **Sinkronisasi gate** — `EventProgressCalculator::isDataSyncComplete($event)` (`app/Utils/Event/EventProgressCalculator.php:40`): true iff `LinimasaProgramKerja` dengan `id_aktivitas_kunci` non-null ada untuk event. Dipenuhi `SyncLinimasa::execute`. Lihat `event_transition.md` untuk konsumsi gate fase.

- **submit_perencanaan gate** — `approvalProposal.status_approved.isReadyForPersiapan()` (status ∈ `[DIAPPROVE_KEPALA_UNIT, DIAPPROVE_UNIT, DIAPPROVE_FINANCE]`).

- **KEUANGAN approve vs eskalasi** — `UnitBudgetCalculationHelper::checkExceedsLimit($orgId)` (`app/Utils/Budget/UnitBudgetCalculationHelper.php:53-83`):
  - `baseline = org.anggaran_organization` (fallback `getDesignTotalBudget($orgId)` bila ≤ 0).
  - `total = getRealTotalBudget($orgId)` (excl. sumber dana `slug='bos'`).
  - `limit = baseline * 1.05` (aturan **5% baseline**).
  - `exceeds = baseline > 0 && total > limit`.
  - Bila `exceeds` → KEUANGAN hanya bisa eskalasi ke ED (action approve hidden). Bila tidak → approve.
  - Dirak ke banner/warning, **bukan hard block** di level KEPALA_UNIT.

- **20% budget change** — `EventBudgetRuleHelper::checkBudgetRule()` (`app/Utils/Event/EventBudgetRuleHelper.php:12-42`): bandingkan `anggaranProgramKerja.sum(total_budget_line)` vs `updateAnggaranProgramKerja.sum(total_budget_line)`. **Display only** (badge/kolom), bukan gate. Pesan `"Perubahan budget: +X.X%"` / `"-X.X%"`.

- **SLA eskalasi UNIT** — 5 hari kerja dari `stamp_diajukan_ke_kepala_unit`. `ApprovalDeadlineHelper::getSlaColumn('stamp_diajukan_ke_kepala_unit', 5, DIREJECT_KEPALA_UNIT, isApprovedOrAdvancedKU)` (`app/Utils/Event/ApprovalDeadlineHelper.php:154`). Hitung deadline: loop `addDay()` skip weekend + `Cache::get('holiday_dates_array')` (dari `PenjadwalanHariLibur`, TTL 3600s) sampai 5 hari kerja. Action `submit_event_unit` visible hanya `now()->isAfter($deadline)`. **Kosmetik** — tidak auto-reject.

- **canEdit (PIC edit event)** — `EventPlanningHelper::canEdit()` (`app/Utils/Event/EventPlanningHelper.php:148-167`): `hasRole('PIC')` AND (proposal null OR `status_approved.isRejected()`). Sembunyikan tombol edit bila proposal ada dan tidak rejected.

## 9. Sinkronisasi data (production-side)

### `SyncLinimasa::execute`
`app/Services/SyncLinimasa.php:14` — `execute(TanggalPelaksanaanKegiatan $record, int $employeeId, bool $makePicEvent = false): bool`.
1. Bila `makePicEvent`: set `event.id_employee`, `CreateUserForEmployee($employeeId, picEvent: true)`.
2. Selalu: `CreateUserForEmployee($employeeId, picLinimasa: true)` (ensure role PIC_LINIMASA).
3. Sync `OutputOutcome` → `kegiatanOutputKunci`.
4. Lookup `QuartalDate` untuk event start.
5. Seed 8 task Planning hard-coded (slug `{$tanggalId}/edit...`): "Melengkapi data event", "Sinkronisasi budget event", "Membuat tujuan/materi/panitia/kebutuhan/rundown event", "Membuat daftar SDM non panitia". `updateOrCreate`, `input_phase='Planning'`, `status=0`.
6. Sync `AktivitasKunci` (join `fase_program_kerja` → `fase_aktifitas`) → `LinimasaProgramKerja` per fase dengan tanggal rencana per fase; fase `Design` auto `status=1`.
7. Auto-complete task "Sinkronisasi budget event" bila `updateAnggaranProgramKerja` ada.
Pemenuh `isDataSyncComplete()` (langkah 6 mengisi `id_aktivitas_kunci`).

### `EventDataSyncHelper::copyDataToFirstFrekuensi`
`app/Utils/Event/EventDataSyncHelper.php:21`. Copy relasi Planning event (daftarMateri, panitiaEvent, kebutuhanEvent, rundownTanggal, daftarSdmNonPanitia, linimasaProgramKerja) ke frekuensi pertama, re-point FK via `$idMapping` (mis. `id_daftar_materi` rundown → materi baru). **Set `status_perencanaan=APPROVED`** di frekuensi pertama (`:81`). Lalu panggil `copyPlanningToPreparation` dalam transaksi yang sama. Dipanggil saat approve KEPALA_UNIT (tanpa budget), KEUANGAN, YAYASAN.

### `EventDataSyncHelper::copyPesertaToDateFrekuensi`
`:154`. Copy `sasaranPeserta` ke frekuensi. Periodik (Bulanan/Bulan2/Kuartal): semua frekuensi, index 0 overwrite, index >0 insert-if-empty. Non-periodik: frekuensi pertama saja. Dipanggil saat PIC submit/resubmit proposal.

### `EventDataSyncHelper::copyPlanningToPreparation`
`:212`. Copy relasi Planning frekuensi → relasi `*Persiapan` paralel (panitiaEventPersiapan, daftarMateriPersiapan, daftarSdmPersiapan, kebutuhanEventPersiapan, rundownPersiapan) dengan `id_original` preserve. Bila `id_employee` set: seed 6 task validasi Preparation ke `LinimasaEventFrekuensi` (`input_phase='Preparation'`, `status=0`) + clone `LinimasaProgramKerja` event fase Preparation. Dipanggil saat KEPALA_UNIT approve perencanaan (`approve_perencanaan`).

### `CreateUserForEmployee::execute`
`app/Services/CreateUserForEmployee.php:13` — `execute(int $employeeId, bool $picEvent=false, bool $picLinimasa=false)`. Ensure Employee punya User + role `PIC` (+ `PIC_EVENT`/`PIC_LINIMASA` bila flag). `User::firstOrCreate` email `Str::slug(nama)@mail.com`, password default mengikuti config `app.default_employee_password` (nilai fallback internal tidak dicantumkan di dokumen).

## 10. Mapping penyelesaian linimasa per Edit sub-page

Setiap Edit sub-page `afterSave()` menandai task `LinimasaProgramKerja` selesai via `->where('kegiatan', "...")->update(['aktual_selesai'=>now(), 'status'=>1])`. Tidak dispatch event, tidak panggil sync helper.

| File | Relasi diedit | Task linimasa diselesaikan |
|---|---|---|
| `EditTanggalPelaksanaanKegiatan.php` (`afterSave:266`) | event + `kegiatanOutputKunci` | "Melengkapi data event (lokasi, output kunci, dll)" |
| `EditTujuanEvent.php` (`afterSave:172`) | `tujuanEvent` + `karakterSpiritualEvent` | "Membuat tujuan event" |
| `EditPanitiaEvent.php` (`afterSave:285`) | `panitiaEvent` + `aktorPanitiaProgramKerja` | "Membuat daftar panitia" |
| `EditDaftarMateriEvent.php` (`afterSave:155`) | `daftarMateri` | "Membuat daftar materi event" |
| `EditSdmNonPanitiaEvent.php` (`afterSave:160`) | `daftarSdmNonPanitia` + `aktorSdmBukanPanitia` | "Membuat daftar SDM non panitia" |
| `EditDaftarKebutuhan.php` (`afterSave:191`) | `kebutuhanEvent` + `rincianKebutuhanEvent` | "Membuat daftar kebutuhan" |
| `EditRundownEvent.php` (`afterSave:214`) | `rundownTanggal` + `rundownEvent` | "Membuat daftar rundown" |
| `EditPesertaEvent.php` (`afterSave:117`) | `pesertaEvent` | "Membuat daftar peserta" — **pola berbeda**: `updateOrCreate` (create bila belum ada), set `input_phase='Planning'`, `rencana_mulai/selesai` dari min/max `created_at/updated_at` |

Catatan: 6 page pertama pakai `->update()` — no-op bila task belum di-seed `SyncLinimasa`. `EditPesertaEvent` pakai `updateOrCreate` (idempoten, tidak bergantung seed).

## 11. Pemetaan 9 file titik mulai

### `EventPlanningHelper.php`
Facade statis. Method: `catatanAction(name, FasePerencanaan, heading)` (catatan per sub-fase, delete-then-createMany by `fase_perencanaan` + `created_by`), `canEdit()`, `getUnreadNotesCount()`, `emptyStateFooterAction()` (PIC/PIC_EVENT/SUPER_ADMIN), `editAction()` (canEdit), `copyDataToFirstFrekuensi`/`copyPesertaToDateFrekuensi`/`copyPlanningToPreparation` (delegasi `EventDataSyncHelper`), `checkBudgetRule`/`checkScheduleConflict` (delegasi), `getRuleBisnisColumn` (kolom aturan bisnis + warning 5% baseline), `getQuartalFilter`.

### `TanggalPelaksanaanKegiatanResource.php`
Nav group 'Perencanaan Project', sort 99. `shouldRegisterNavigation`: PIC/MANAJEMEN/SUPER_ADMIN/PIC_EVENT (`:46-49`). `getPages`: index, create, edit, view, editJoined, viewJoined, editTujuan, editPanitia, editDaftarMateri, editSdmNonPanitia, editPeserta, editDaftarKebutuhan, editRundown, view-pencairan, view-honor, view-project-manajemen.

### `EditTanggalPelaksanaanKegiatan.php`
`beforeSave`: cek konflik jadwal via `EventScheduleConflictHelper::getRawConflictsFromFormState`; bila ada konflik, mount `openConflictConfirmation` (bisa "Tetap Simpan/Abaikan Konflik" → `ignoreConflicts=true`). Snapshot ke `TanggalPelaksanaanKegiatanDesain` bila belum ada (`:145-166`). `afterSave`: sync `sasaranPeserta` ke frekuensi, dispatch `OccuranceDatesProjectJob` bila tanggal berubah, mark task "Melengkapi data event" (`:266`), propagate `id_employee`/`lokasi_kegiatan` ke frekuensi.

### `ViewTanggalPelaksanaanKegiatan.php`
Hub approval. Header action semua transisi `StatusApprovalProposal` (§5). `aktifRelation()` (`:64-84`): tab aktif = 'linimasa' bila kosong, 'budget' bila ada task "Sinkronisasi budget event" status=0. Relation managers: `budget` (AnggaranProgramKerjaRelationManager), `linimasa` (LinimasaProgramKerjaRelationManager), `perencanaanBerulang` (TanggalFrekuensiPelaksanaanProjectRelationManager). Infolist tab (Event/Tujuan/Panitia/Materi/SDM/Kebutuhan/Rundown) visible bila linimasa task terkait ada; tab "Design" visible bila snapshot Desain ada. Action `sync` (`Tarik data linimasa event`) → `SyncLinimasa::execute`.

### `ViewTanggalFrekuensiPelaksanaanProject.php`
Approval `StatusPerencanaan` per frekuensi. Header action: `submit_perencanaan` (PIC, gate `isReadyForPersiapan`), `approve_perencanaan`/`reject_perencanaan` (KEPALA_UNIT, status SUBMITTED), `lihat_event`, `status_indicator`, `getRecurringPlanCopyAction` (salin rencana dari frekuensi sumber yang dipilih). Infolist: tab sama + section "Catatan Revisi Perencanaan" bila `revisiPerencanaan` ada.

### `LinimasaProgramKerjaRelationManager.php`
CRUD `linimasaProgramKerja`. `canViewForRecord()`: `false` untuk role `MANAJEMEN` atau record `isManajemenProject()` (alur manajemen tidak menggunakan linimasa). `isReadOnly()` (`:49-68`): PIC only; proposal !rejected → read-only. Header action: `restore_additional_tasks` (PIC, pulihkan 8 task default bila ada yang terhapus), `sync` (Tarik data linimasa). Record action: preview PDF, edit, delete. Kolom `kegiatan` clickable via `slug` → halaman edit terkait. Ordering `FIELD(input_phase, 'Design','Planning','Preparation',...)`.

### `TanggalFrekuensiPelaksanaanProjectRelationManager.php`
`canViewForRecord` (`:32-39`): visible bila `frekuensi` ∈ [Bulanan, Bulan2, Kuartal] AND PIC/PIC_EVENT/SUPER_ADMIN. Query exclude frekuensi pertama (`:65-69`). Row action `lihat_perencanaan` → `ViewTanggalFrekuensiPelaksanaanProject`. `isReadOnly`: PIC false, lainnya true.

### `ApprovalEvent.php`
Page KEUANGAN/PLH/YAYASAN, nav 'Approval Proposal Perencanaan'. `getNavigationBadge`: count `pendingFinance()`/`pendingED()`/`pendingYayasan()` per role. Tabs: KEUANGAN (Submitted/Approved/Rejected), PLH (Eskalasi ED/Approved/Rejected), YAYASAN (Eskalasi Yayasan/Approved/Rejected). Record action: approve/eskalasi/reject per role (§5) + `cancel_approval`/`cleansing_data` (SUPER_ADMIN). Default sort `stamp_diapprove_kepala_unit asc`.

### `ApprovalProposalResource.php`
`shouldRegisterNavigation`: KEPALA_UNIT/SUPER_ADMIN (`:40-43`). Badge: count `DIAJUKAN` own-org. Table `ApprovalProposalsTable`: query scoped own-org (`:24-40`); row action `submit_event` (KEPALA_UNIT approve → DIAJUKAN_KE_FINANCE/DIAPPROVE_KEPALA_UNIT), `reject_event`, `submit_event_unit` (UNIT eskalasi SLA 5 hari); SLA column `getSlaColumn('stamp_diajukan_ke_kepala_unit', 5, DIREJECT_KEPALA_UNIT, isApprovedOrAdvancedKU)`. Tidak ada bulk action.

## 12. Konflik jadwal

`app/Utils/Event/EventScheduleConflictHelper.php` (facade) → `app/Utils/ScheduleConflict/EventFrekuensiConflictChecker.php`. 5 kategori:

| Key | Sumber | Cek |
|---|---|---|
| `event` | `TanggalFrekuensiPelaksanaanProject` lain | overlap date/time, filter `penjadwalanKategori.priority` & jenjang |
| `activity` | `PenjadwalanAktivitas` | jenjang match, priority ≤ my priority |
| `school_hours` | `SchoolHoursProvider` | jam sekolah per jenjang |
| `holiday` | `HolidayProvider` (`PenjadwalanHariLibur`) | overlap tanggal libur |
| `foundation` | `FoundationProvider` | Hari Pondasi/Yayasan |

`getRawConflicts($event)` → array 5-key. `buildHtmlMessageFiltered($conflicts, $category)` → HTML per kategori. Dicek di: modal `submit_event`/`submit_event_kepala_unit`/`submit_event_unit`/`resubmit_event` (ViewTanggalPelaksanaanKegiatan), tabel `ApprovalProposalsTable`/`ApprovalEvent` (kolom `getConflictTableColumn`), `EditTanggalPelaksanaanKegiatan::beforeSave` (bisa abaikan konflik).

## 13. Matriks role

| Role | Akses | Transisi yang dipicu |
|---|---|---|
| PIC / PIC_EVENT | Edit planning, submit proposal/resubmit, submit perencanaan | (baru)/rejected → DIAJUKAN; null/REJECTED → SUBMITTED |
| KEPALA_UNIT | ApprovalProposalResource, approve/reject proposal + perencanaan | DIAJUKAN → DIAJUKAN_KE_FINANCE/DIAPPROVE_KEPALA_UNIT/DIREJECT_KEPALA_UNIT; SUBMITTED → APPROVED/REJECTED |
| UNIT | Eskalasi SLA (5 hari kerja) | DIAJUKAN → DIAJUKAN_KE_FINANCE_OLEH_UNIT/DIAPPROVE_UNIT |
| KEUANGAN | ApprovalEvent | pendingFinance → DIAPPROVE_FINANCE/DIAJUKAN_KE_EXECUTIVE_DIRECTOR/DIREJECT_FINANCE |
| PLH | ApprovalEvent | DIAJUKAN_KE_EXECUTIVE_DIRECTOR → DIAJUKAN_KE_YAYASAN/DIREJECT_EXECUTIVE_DIRECTOR |
| YAYASAN | ApprovalEvent | DIAJUKAN_KE_YAYASAN → DIAPPROVE_FINANCE/DIREJECT_YAYASAN |
| MANAJEMEN | Edit via `ViewProjectManajemen`. **Bypass Linimasa**: Status perencanaan otomatis selesai (*Perencanaan event selesai*). Tidak mengisi sub-page linimasa. | — (Langsung siap persiapan/pencairan) |
| SUPER_ADMIN | ApprovalEvent (semua tab) | DIAPPROVE_FINANCE → DIREJECT_FINANCE (cancel); cleansing_data |

## 14. Sistem Catatan Reject (`RevisiEvent`)

Saat proposal ditolak pada tingkat manapun, pengguna diwajibkan memberikan catatan reject yang tersimpan di tabel **`revisi_events`**.
- Sistem mendukung fitur balasan (thread reply) yang disimpan di tabel **`balasan_revisi_events`**.
- **User Interface**: 
  - Saat me-reject, user wajib mengisi form *Textarea* "Catatan Reject".
  - Ada tombol **"Lihat Catatan"** di halaman tabel persetujuan untuk memunculkan modal riwayat.
  - Komponen **`EventRevisionSchema`** juga terinjeksi penuh di *Infolist* halaman detail proposal (jika catatan ada).
  - Ada tombol **"Tambah Catatan"** untuk menambahkan catatan manual tanpa proses *reject*.

## 15. Caveats

- `DIAPPROVE_EXECUTIVE_DIRECTOR(12)` ada di enum, **tidak dipakai** di alur event (approve Yayasan → `DIAPPROVE_FINANCE`).
- Inkonsistensi tipe stamp: `stamp_diajukan_ke_kepala_unit`/`stamp_diapprove_kepala_unit` = `timestamp`; `stamp_waktu_under_review`/`stamp_waktu_approved` = `dateTime`.
- `status_under_review` fillable tapi tidak pernah ditulis.
- `TanggalFrekuensiPelaksanaanProject::linimasaProgramKerja()` return `LinimasaEventFrekuensi` (bukan `LinimasaProgramKerja`) — naming trap.
- `copyDataToFirstFrekuensi` memaksa frekuensi pertama `APPROVED` — bypass submit/approve manual untuk frekuensi pertama.
- 6 Edit sub-page pakai `->update()` untuk mark task — no-op bila `SyncLinimasa` belum jalan. `EditPesertaEvent` pakai `updateOrCreate` (idempoten).
- Tidak ada `isPendingED()`/`isPendingYayasan()` instance method (hanya static `pendingED()`/`pendingYayasan()`).
- Aturan 20% budget = display only; 5% baseline = gate KEUANGAN approve-vs-eskalasi.
- Domain LPJ (`lpj-approval-flow-analysis.md`) pakai enum sama, SLA 7 hari, chain `DIAJUKAN → DIAPPROVE_KEPALA_UNIT → DIAJUKAN_KE_EXECUTIVE_DIRECTOR → DIAPPROVE_EXECUTIVE_DIRECTOR` — jangan tertukar dengan alur event.
- `ApprovalProposalResource` model nominal `ApprovalProposal` tapi `ApprovalProposalsTable` query leftJoin `tanggal_pelaksanaan_kegiatan` untuk sorting.

## 16. File terkait

**Enum**
- `app/Enums/StatusApprovalProposal.php`, `app/Enums/StatusPerencanaan.php`, `app/Enums/FasePerencanaan.php`, `app/Enums/StatusFrekuensi.php`

**Service**
- `app/Services/SyncLinimasa.php`, `app/Services/CreateUserForEmployee.php`

**Util**
- `app/Utils/Event/EventPlanningHelper.php`, `app/Utils/Event/EventDataSyncHelper.php`, `app/Utils/Event/EventBudgetRuleHelper.php`, `app/Utils/Event/EventScheduleConflictHelper.php`, `app/Utils/Event/ApprovalDeadlineHelper.php`
- `app/Utils/ScheduleConflict/EventFrekuensiConflictChecker.php`
- `app/Utils/Budget/UnitBudgetCalculationHelper.php`
- `app/Utils/Event/EventProgressCalculator.php` (gate `isDataSyncComplete` — lihat `event_transition.md`)

**Model**
- `app/Models/ApprovalProposal.php`, `app/Models/TanggalPelaksanaanKegiatan.php`, `app/Models/TanggalFrekuensiPelaksanaanProject.php`, `app/Models/LinimasaProgramKerja.php`, `app/Models/LinimasaEventFrekuensi.php`, `app/Models/CatatanEvent.php`, `app/Models/RevisiPerencanaan.php`, `app/Models/TanggalPelaksanaanKegiatanDesain.php`, `app/Models/AktivitasKunci.php`, `app/Models/RevisiEvent.php`, `app/Models/BalasanRevisiEvent.php`

**Filament — titik mulai**
- `app/Filament/Resources/TanggalPelaksanaanKegiatans/TanggalPelaksanaanKegiatanResource.php`
- `app/Filament/Resources/TanggalPelaksanaanKegiatans/Pages/EditTanggalPelaksanaanKegiatan.php`
- `app/Filament/Resources/TanggalPelaksanaanKegiatans/Pages/ViewTanggalPelaksanaanKegiatan.php`
- `app/Filament/Resources/TanggalFrekuensiPelaksanaanProjects/Pages/ViewTanggalFrekuensiPelaksanaanProject.php`
- `app/Filament/Resources/TanggalPelaksanaanKegiatans/RelationManagers/LinimasaProgramKerjaRelationManager.php`
- `app/Filament/Resources/TanggalPelaksanaanKegiatans/RelationManagers/TanggalFrekuensiPelaksanaanProjectRelationManager.php`
- `app/Filament/Pages/Event/ApprovalEvent.php`
- `app/Filament/Resources/ApprovalProposals/ApprovalProposalResource.php`

**Filament — Edit sub-pages**
- `app/Filament/Resources/TanggalPelaksanaanKegiatans/Pages/EditTujuanEvent.php`
- `app/Filament/Resources/TanggalPelaksanaanKegiatans/Pages/EditPanitiaEvent.php`
- `app/Filament/Resources/TanggalPelaksanaanKegiatans/Pages/EditDaftarMateriEvent.php`
- `app/Filament/Resources/TanggalPelaksanaanKegiatans/Pages/EditSdmNonPanitiaEvent.php`
- `app/Filament/Resources/TanggalPelaksanaanKegiatans/Pages/EditPesertaEvent.php`
- `app/Filament/Resources/TanggalPelaksanaanKegiatans/Pages/EditDaftarKebutuhan.php`
- `app/Filament/Resources/TanggalPelaksanaanKegiatans/Pages/EditRundownEvent.php`

**Filament — Tables**
- `app/Filament/Resources/ApprovalProposals/Tables/ApprovalProposalsTable.php`

**Dokumen pasangan**
- `docs/event_transition.md` — konsumsi skor fase + gate
- `docs/alur_fase_desain.md` — fase sebelumnya (status_approval `DIAPPROVE_PLH`)
- `docs/lpj-approval-flow-analysis.md` — domain LPJ (enum sama, chain berbeda)
