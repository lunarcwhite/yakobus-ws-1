# Analisa & Plan Perbaikan Alur Approval LPJ (+ Stage PLH / Executive Director)

> Snapshot analisa per 2026-07-29, **sudah diimplementasi**. Tidak di-update otomatis saat kode berubah.
> Lihat [`alur_fase_pelaporan.md`](alur_fase_pelaporan.md) untuk dokumentasi produksi terkini, [`alur_cash_in.md`](alur_cash_in.md) untuk rincian alur sisa dana Cash In, serta [`alur_defisit.md`](alur_defisit.md) untuk rincian alur Defisit LPJ & Bukti Pengeluaran Kas/Bank.



## Context

Dua gelombang kerja dari analisa alur approval LPJ (Laporan Pertanggungjawaban):

**Gelombang 1 — fix bug alur existing.** Dari analisa 4 file utama + dependensi (`StatusApprovalProposal`, `ApprovalLpj`/`TanggalFrekuensiPelaksanaanProject`/`RealisasiAnggaran`/`CashIn`, `LpjBudgetHelper`/`ApprovalDeadlineHelper`, submit page `ViewLpj`), ditemukan: (a) bug kritis approve KEUANGAN dari `ViewLpj` tidak buat CashIn (drift dari duplikasi logika approve di 2 tempat), (b) `submit_lpj` non-atomik, (c) deadline SLA cosmetic, (d) legacy dead Resource. User pilih: fix CashIn (Opsi B modal), bungkus submit transaction, simpan analisa ke docs.

**Gelombang 2 — tambah stage approval PLH (Executive Director).** Alur baru: PIC → Kepala Unit → Keuangan → **PLH (label Executive Director)**. Konsep sama KEUANGAN (approve/reject + deadline 7 hari kerja). Role string = `'PLH'` (Pelaksana Harian). Terminal LPJ bergeser dari `DIAPPROVE_FINANCE` ke case baru `DIAPPROVE_EXECUTIVE_DIRECTOR` (=12). CashIn + modal pilih jenis pengembalian pindah dari KEUANGAN approve ke PLH approve (final). Kolom baru `stamp_waktu_executive_director`. Tidak ada data LPJ approved existing → tanpa data migration.

## State machine LPJ (target)

```
[no row ApprovalLpj]
   │ submit_lpj (ViewLpj.php, DB::transaction)
   │   - set lpj_submitted_at = now() di TanggalFrekuensiPelaksanaanProject
   │   - ApprovalLpj::updateOrCreate → status_approved = DIAJUKAN, status_lpj = 1
   │   - LinimasaEventFrekuensi::updateOrCreate
   ▼
DIAJUKAN (0)  ── KEPALA_UNIT approve ──▶ DIAPPROVE_KEPALA_UNIT (6) + stamp_waktu_under_review=now
            ── KEPALA_UNIT reject  ──▶ DIREJECT_KEPALA_UNIT (3)   [terminal reject]
   ▼
DIAPPROVE_KEPALA_UNIT (6)  ── KEUANGAN approve ──▶ DIAJUKAN_KE_EXECUTIVE_DIRECTOR (8) + stamp_waktu_approved=now  [anchor deadline PLH]
                          ── KEUANGAN reject  ──▶ DIREJECT_FINANCE (4)            [terminal reject]
   ▼
DIAJUKAN_KE_EXECUTIVE_DIRECTOR (8)  ── PLH approve ──▶ DIAPPROVE_EXECUTIVE_DIRECTOR (12, NEW) + stamp_waktu_executive_director=now  [terminal sukses] + buat CashIn
                                   ── PLH reject  ──▶ DIREJECT_EXECUTIVE_DIRECTOR (9)  [terminal reject]
   ▼
DIREJECT_* → submit ulang diizinkan (isRejected() check, ViewLpj.php:140/151/176) → balik ke DIAJUKAN
```

Catatan: `DIAPPROVE_FINANCE` (=1) TIDAK dipakai lagi di flow LPJ (tetap terminal di flow proposal/event, jangan diubah global). KEUANGAN approve di LPJ sekarang menulis `DIAJUKAN_KE_EXECUTIVE_DIRECTOR` (=8), bukan `DIAPPROVE_FINANCE`.

## Peran tiap file (alur LPJ)

| File | Peran |
|------|-------|
| `app/Filament/Resources/TanggalFrekuensiPelaksanaanProjects/Pages/ViewLpj.php` | Page detail LPJ (`view-lpj`). Entry point submit + approve/reject dari sisi PIC/approver melihat detail event. Tab: linimasa, nota, realisasi anggaran. |
| `app/Filament/Pages/Event/ApprovalLpj.php` | Page list LPJ dengan tab Submitted/Approved/Rejected, role-aware. Entry point approve/reject kedua, dari tabel. Aksi `tambah_catatan_lpj` (info, sejajar approve/reject): tulis `review_notes` `GENERAL_NOTE` section `lpj` tanpa ubah status; PIC terima via kategori review Pusat Notifikasi, baca penuh di section "Catatan LPJ" ViewLpj, tutup via aksi "Tandai Sudah Dibaca" (`LpjCatatanResolver`, khusus PIC/PIC_EVENT yang ditugaskan). |
| `app/Livewire/Event/NotificationLpjApproval.php` | Livewire dropdown notifikasi pending LPJ di header. `lihat()` redirect ke `view-lpj` pakai `id_tgl_frekuensi`. |
| `app/Filament/Resources/ApprovalLpjs/ApprovalLpjResource.php` | Legacy/dead. `shouldRegisterNavigation=false`. Table boolean-based konflik dengan enum flow. |
| `app/Filament/Resources/ProgramKerjas/RelationManagers/RealisasiAnggaranReportRelationManager.php` | Tabel realisasi read-only di ProgramKerja, surplus/defisit anggaran vs realisasi. |

### Helper budget (`app/Utils/Budget/LpjBudgetHelper.php`)
- `calculateTotalAnggaran` = Transfer pencairan (DIAPPROVE_FINANCE) + Cash diambil PIC.
- `calculateSisaBudgetLPJ` = `budget_cair − Σ realisasi.total − Σ CashIn(sumber='lpj')`.
- `calculateSisaPencairanBelumDiambil` = Cash pencairan belum diambil − CashIn(sumber='pencairan').
- `syncTransferToRealisasi` = auto-upsert `RealisasiAnggaran` dari transfer pencairan (badge "Auto-Sync Transfer" via `id_pencairan_anggaran`).
- Scoping single vs multi-tanggal via `getBudgetFilter` + `StatusFrekuensi::isSingleTanggal`.

### Helper deadline (`app/Utils/Event/ApprovalDeadlineHelper.php`)
- `getRemainingDaysText`/`getRemainingDaysColor` generic, lakukan branching enum di caller (ApprovalLpj.php), bukan di helper.
- SLA 7 hari kerja (exclude weekend + `PenjadwalanHariLibur`). Cosmetic — tidak ada enforcement/auto-reject.

## Temuan bug (urut severitas)

### 🔴 Kritis — approve KEUANGAN inkonsisten antar entry point
`ViewLpj.php:291-295` approve KEUANGAN hanya set status, tidak buat `CashIn`. `ApprovalLpj.php:377-402` approve KEUANGAN membuat 2 `CashIn`. Approve dari halaman detail → uang sisa tidak tercatat. Root cause: duplikasi logika approve di 2 tempat tanpa single source of truth.

### 🟠 Tinggi — `submit_lpj` tidak dibungkus DB transaction
`ViewLpj.php:190-216` 3 write non-atomik (frekuensi, ApprovalLpj, Linimasa). Gagal tengah → status tidak konsisten.

### 🟠 Tinggi — deadline SLA cosmetic
7 hari approval + 30 hari submit deadline hanya render badge/tooltip. Tidak ada scheduled command/job auto-reject.

### 🟡 Sedang — dead/legacy `ApprovalLpjResource`
`ApprovalLpjsTable.php` pakai schema boolean lama konflik enum flow. `recordUrl` L124 bisa null/error. Field `status_under_review` tidak pernah ditulis di enum flow.

### 🟡 Sedang — query hack RelationManager
`RealisasiAnggaranReportRelationManager.php:42-48` manipulasi `->getQuery()->wheres` langsung + `setBindings`. Fragile.

### 🟢 Rendah — working vs calendar days
`ApprovalDeadlineHelper.php:143` color pakai `diffInDays` (calendar), text pakai working days.

### 🟢 Rendah — N+1 `NotificationLpjApproval`
`proposalDiajukan` dipanggil 3× di blade.

## Plan fix (disepakati)

Keputusan: fix CashIn (Opsi B modal shared) + submit transaction + stage PLH (CashIn & modal pindah ke PLH approve, kolom baru `stamp_waktu_executive_director`, tanpa data migration).

### A. Enum: tambah terminal PLH
**File:** `app/Enums/StatusApprovalProposal.php`
- Tambah `DIAPPROVE_EXECUTIVE_DIRECTOR = 12` (setelah `DIREJECT_YAYASAN = 11`).
- `getLabel()`: `'Approved by Executive Director'`.
- `getColor()`: tambah ke baris success (L53).
- `rejected()` sudah include `DIREJECT_EXECUTIVE_DIRECTOR` (L90) → `isRejected()` otomatis jalan.
- `pendingED()` (L66) sudah return `[DIAJUKAN_KE_EXECUTIVE_DIRECTOR]` → dipakai query PLH.

### B. Migration: kolom stamp ED
**File baru:** `database/migrations/2026_07_29_000000_add_stamp_waktu_executive_director_to_approval_lpj_table.php`
- `$table->dateTime('stamp_waktu_executive_director')->nullable()->after('stamp_waktu_approved');`
- Tanpa data migration (belum ada LPJ approved).

**File:** `app/Models/ApprovalLpj.php`
- Tambah `stamp_waktu_executive_director` ke `$fillable` (L11-18).

### C. Helper: ekstrak CashIn + schema (single source of truth)
**File:** `app/Utils/Budget/LpjBudgetHelper.php`
- Tambah `processSisaCashInOnApprove(TanggalFrekuensiPelaksanaanProject $frekuensi, array $data): void` setelah `calculateSisaPencairanBelumDiambil` (~L86). Membungkus logika inline `ApprovalLpj.php:377-402`:
  - Jika `!empty($data['input_sisa_lpj_ke_cash_in'])`: hitung `calculateSisaBudgetLPJ`, jika `>0` buat `CashIn` (`sumber_pengembalian=SUMBER_LPJ`, `jenis_pengembalian=$data['jenis_pengembalian_sisa_lpj'] ?? JenisPengembalian::CASH->value`, `id_tanggal_frekuensi_pelaksanaan_project=$frekuensi->id`).
  - Jika `!empty($data['input_sisa_pencairan_ke_cash_in'])`: hitung `calculateSisaPencairanBelumDiambil`, jika `>0` buat `CashIn` (`sumber_pengembalian=SUMBER_PENCAIRAN`, `jenis_pengembalian=$data['jenis_pengembalian_sisa_pencairan'] ?? JenisPengembalian::CASH->value`).
  - Pakai konstanta `SUMBER_LPJ`/`SUMBER_PENCAIRAN`. Tambah `use App\Models\CashIn;` + `use App\Enums\JenisPengembalian;`.

**File baru:** `app/Filament/Resources/ApprovalLpjs/Schemas/SisaCashInSchema.php`
- Method static `make(TanggalFrekuensiPelaksanaanProject $frekuensi): array` — array Section identik `ApprovalLpj.php:304-362`:
  - Jika `calculateSisaBudgetLPJ > 0`: Section "Sisa Budget LPJ" (Placeholder + Toggle `input_sisa_lpj_ke_cash_in` default true + Select `jenis_pengembalian_sisa_lpj` visible jika toggle on, required).
  - Jika `calculateSisaPencairanBelumDiambil > 0`: Section "Sisa Pencairan Belum Diambil" (Placeholder + Toggle `input_sisa_pencairan_ke_cash_in` default true + Select `jenis_pengembalian_sisa_pencairan`).
  - Return `[]` jika keduanya 0.
- Pola mengikuti `ApprovalLpjForm`/`ApprovalLpjInfolist` di folder `Schemas/`.

### D. Page list `ApprovalLpj.php` — fix CashIn drift + stage PLH
**File:** `app/Filament/Pages/Event/ApprovalLpj.php`

**CashIn drift fix (gelombang 1):**
- `approve_lpj` schema (L298-363) → `->schema(fn ($record) => $user->hasRole('KEUANGAN') ? SisaCashInSchema::make($record->tanggalFrekuensi) : [])`.
- Blok inline CashIn (L377-402) → `\App\Utils\Budget\LpjBudgetHelper::processSisaCashInOnApprove($record->tanggalFrekuensi, $data);`. Hapus FQN `CashIn` inline.

**Stage PLH (gelombang 2) — per peta L62-442:**
- `getNavigationBadge()` (L62-83): tambah branch PLH → `where('status_approved', DIAJUKAN_KE_EXECUTIVE_DIRECTOR)`.
- `mount()` (L33-41): PLH default tab 'Eskalasi ED'.
- `getTabs()` (L90-135): tambah branch PLH — tab "Eskalasi ED" (`DIAJUKAN_KE_EXECUTIVE_DIRECTOR`), "Approved" (`DIAPPROVE_EXECUTIVE_DIRECTOR`), "Rejected" (`DIREJECT_EXECUTIVE_DIRECTOR`). KEUANGAN "Approved" L101 → `DIAPPROVE_EXECUTIVE_DIRECTOR`. KEPALA_UNIT "Approved" L123 → `whereIn([DIAPPROVE_KEPALA_UNIT, DIAJUKAN_KE_EXECUTIVE_DIRECTOR, DIAPPROVE_EXECUTIVE_DIRECTOR])`.
- `table()` query (L147-165): tambah match arm PLH; "Approved" KEUANGAN & KEPALA_UNIT → retarget `DIAPPROVE_EXECUTIVE_DIRECTOR` / whereIn.
- `sisa_hari_approval` state closure (L213-248): L221 `DIAPPROVE_FINANCE` → `DIAPPROVE_EXECUTIVE_DIRECTOR`. Tambah branch `DIAJUKAN_KE_EXECUTIVE_DIRECTOR` (state=`stamp_waktu_approved`, daysLimit=7, rejectedStatus=`DIREJECT_EXECUTIVE_DIRECTOR`, approvedCheck=`status === DIAPPROVE_EXECUTIVE_DIRECTOR`).
- `sisa_hari_approval` color closure (L249-279): L253 `DIAPPROVE_FINANCE` → `DIAPPROVE_EXECUTIVE_DIRECTOR`. Tambah branch `DIAJUKAN_KE_EXECUTIVE_DIRECTOR` paralel.
- `approve_lpj` visible (L289-296): tambah PLH + `DIAJUKAN_KE_EXECUTIVE_DIRECTOR`.
- `approve_lpj` action (L364-403): branch KEUANGAN (L372) → tulis `DIAJUKAN_KE_EXECUTIVE_DIRECTOR` + `stamp_waktu_approved=now()` (anchor deadline PLH). **Hapus CashIn dari KEUANGAN** (pindah ke PLH). Tambah branch PLH → tulis `DIAPPROVE_EXECUTIVE_DIRECTOR` + `stamp_waktu_executive_director=now()` + `SisaCashInSchema::make` + `processSisaCashInOnApprove($record->tanggalFrekuensi, $data)`. Modal schema: `->schema(fn ($record) => $user->hasRole('PLH') ? SisaCashInSchema::make($record->tanggalFrekuensi) : [])`.
- `reject_lpj` visible (L417-424): tambah PLH + `DIAJUKAN_KE_EXECUTIVE_DIRECTOR`.
- `reject_lpj` action (L426-435): tambah branch PLH → `DIREJECT_EXECUTIVE_DIRECTOR`.

### E. Page detail `ViewLpj.php` — mirror + fix CashIn drift + submit transaction
**File:** `app/Filament/Resources/TanggalFrekuensiPelaksanaanProjects/Pages/ViewLpj.php`

**submit_lpj transaction (gelombang 1):** bungkus isi action L190-216 dengan `DB::transaction(function () use ($record) { ... })`. `DB` sudah di-import (L25). Notification + dispatch `lpjSubmitted` di luar transaction.

**CashIn drift fix + stage PLH (mirror):**
- `approve_lpj` visible (L265-278): tambah PLH + `DIAJUKAN_KE_EXECUTIVE_DIRECTOR`.
- `approve_lpj` action (L279-305): branch KEUANGAN (L293) → tulis `DIAJUKAN_KE_EXECUTIVE_DIRECTOR` + `stamp_waktu_approved=now()` (tanpa CashIn). Tambah branch PLH → tulis `DIAPPROVE_EXECUTIVE_DIRECTOR` + `stamp_waktu_executive_director=now()` + modal `SisaCashInSchema::make($record)` + `processSisaCashInOnApprove($record, $data)`. `$record` = `TanggalFrekuensiPelaksanaanProject`, helper terima langsung.
- `reject_lpj` visible (L312-325): tambah PLH + `DIAJUKAN_KE_EXECUTIVE_DIRECTOR`.
- `reject_lpj` action (L326-350): tambah branch PLH → `DIREJECT_EXECUTIVE_DIRECTOR`.

### F. Notifikasi LPJ — tambah role PLH
**File:** `app/Livewire/Event/NotificationLpjApproval.php`
- `checkUserRole()` (L23): tambah `'PLH'` ke `hasRole([...])`.
- `getProposalDiajukanProperty()` (L34-63): tambah branch PLH → `ApprovalLpj::where('status_approved', DIAJUKAN_KE_EXECUTIVE_DIRECTOR)->with([...])->get()`.
- Blade data-driven, tanpa branching status — tidak perlu ubah.

### G. ProjectReport — retarget terminal
**File:** `app/Filament/Pages/ProgramKerja/ProjectReport.php`
- L100, L108, L141, L153: `=== StatusApprovalProposal::DIAPPROVE_FINANCE` → `=== StatusApprovalProposal::DIAPPROVE_EXECUTIVE_DIRECTOR`.

### H. (Opsional) EventPhaseStatusCalculator — fix pre-existing bug
**File:** `app/Utils/Event/EventPhaseStatusCalculator.php`
- L236-241: match `$approvalLpj->status_approved->name` saat ini cek nama `StatusApproval` (ProgramKerja) yang tidak pernah match untuk LPJ → selalu `default => 'gray'`. Fix ke nama `StatusApprovalProposal` benar: `DIAPPROVE_KEPALA_UNIT`, `DIAJUKAN_KE_EXECUTIVE_DIRECTOR`, `DIAPPROVE_EXECUTIVE_DIRECTOR` => success/warning. Non-blocking.

## Files modified (saat implementasi)

- `app/Enums/StatusApprovalProposal.php` — case `DIAPPROVE_EXECUTIVE_DIRECTOR=12` + label + color.
- `database/migrations/2026_07_29_000000_add_stamp_waktu_executive_director_to_approval_lpj_table.php` — file baru.
- `app/Models/ApprovalLpj.php` — fillable + stamp ED.
- `app/Utils/Budget/LpjBudgetHelper.php` — `processSisaCashInOnApprove`, 2 import.
- `app/Filament/Resources/ApprovalLpjs/Schemas/SisaCashInSchema.php` — file baru.
- `app/Filament/Pages/Event/ApprovalLpj.php` — fix CashIn drift + stage PLH.
- `app/Filament/Resources/TanggalFrekuensiPelaksanaanProjects/Pages/ViewLpj.php` — submit transaction + mirror approve/reject + CashIn PLH.
- `app/Livewire/Event/NotificationLpjApproval.php` — role PLH + branch.
- `app/Filament/Pages/ProgramKerja/ProjectReport.php` — retarget terminal (4 titik).
- `app/Utils/Event/EventPhaseStatusCalculator.php` — (opsional) fix match nama enum.

## Tidak dikerjakan (dilewati sengaja)

- Enforcement deadline SLA 7 hari + 30 hari submit (perlu scheduled command di `app/Console/Commands` + `routes/console.php`).
- Hapus legacy `ApprovalLpjResource` + boolean table.
- Query hack `RealisasiAnggaranReportRelationManager`.
- N+1 `NotificationLpjApproval`.
- Data migration LPJ approved lama (user konfirmasi belum ada data).
- `readyForPersiapan()` — semua caller proposal context, bukan LPJ.

## Verification (saat implementasi)

1. **Migration:** `php artisan migrate` → kolom `stamp_waktu_executive_director` ada.
2. **Submit atomik:** submit LPJ dari `ViewLpj`, simulasikan error tengah → `lpj_submitted_at` + `ApprovalLpj` rollback.
3. **KEUANGAN approve → pending PLH:** approve dari page list & `ViewLpj` → status `DIAJUKAN_KE_EXECUTIVE_DIRECTOR`, `stamp_waktu_approved` terisi, **tidak ada CashIn**. Muncul di tab "Eskalasi ED" untuk PLH.
4. **PLH approve buat CashIn (Opsi B):** login PLH, approve LPJ punya sisa budget/pencairan → modal `SisaCashInSchema` muncul, pilih CASH/TRANSFER → status `DIAPPROVE_EXECUTIVE_DIRECTOR`, `stamp_waktu_executive_director` terisi, 2 row `cash_ins` (`sumber='lpj'` & `'pencairan'`) terbentuk.
5. **PLH reject:** → `DIREJECT_EXECUTIVE_DIRECTOR`, tidak ada CashIn. Submit ulang diizinkan.
6. **Deadline badge PLH:** LPJ `DIAJUKAN_KE_EXECUTIVE_DIRECTOR` → `sisa_hari_approval` tampilkan sisa 7 hari kerja dari `stamp_waktu_approved`, merah jika lewat.
7. **Paritas entry point:** approve PLH dari page list & `ViewLpj` → hasil identik.
8. **ProjectReport:** LPJ `DIAPPROVE_EXECUTIVE_DIRECTOR` terhitung approved. `DIAJUKAN_KE_EXECUTIVE_DIRECTOR` TIDAK terhitung.
9. **Notifikasi PLH:** login PLH → dropdown `NotificationLpjApproval` tampilkan LPJ pending PLH + badge count.
10. **Reject path lama tetap jalan:** KEPALA_UNIT (`DIREJECT_KEPALA_UNIT`), KEUANGAN (`DIREJECT_FINANCE`) tidak tercemar.
11. **Enum global:** flow proposal (ApprovalEvent) tetap pakai `DIAPPROVE_FINANCE` terminal — tidak regresi.
12. **Run:** `php artisan test --filter=Lpj` atau test manual via browser di `view-lpj/{record}` dan page `ApprovalLpj` dengan user KEPALA_UNIT, KEUANGAN, PLH.

## Status

**✅ Sudah diimplementasi.** Perubahan telah diterapkan ke semua file yang terdaftar di bagian "Files modified".

### Divergensi dari Plan

Satu perbedaan signifikan antara plan dan implementasi aktual:

| Aspek | Plan | Implementasi Aktual |
|---|---|---|
| **CashIn processing** | Dipindah dari KEUANGAN approve ke PLH approve (final) | **Tetap di KEUANGAN approve**. PLH/ED hanya melakukan approve/reject terminal tanpa modal CashIn. |
| **`SisaCashInSchema` modal** | Tampil saat PLH approve | Tampil saat **KEUANGAN approve** (`ViewLpj.php:294-298`, `ApprovalLpj.php:345-351`) |
| **Rollback CashIn** | Saat PLH/ED reject | Saat **KEUANGAN reject DAN PLH/ED reject** (keduanya memanggil `rollbackSisaCashInOnReject`) |

Alasan: Keuangan lebih tepat secara bisnis untuk memproses rekonsiliasi keuangan karena mereka yang memverifikasi realisasi anggaran. PLH/ED fokus pada persetujuan akhir secara keseluruhan.

### Komponen yang Tidak Dikerjakan (tetap sesuai plan)

Item di bagian "Tidak dikerjakan" masih belum diimplementasi dan tetap menjadi utang teknis:
- Enforcement deadline SLA (scheduled command)
- Hapus legacy `ApprovalLpjResource`
- Query hack `RealisasiAnggaranReportRelationManager`
- N+1 `NotificationLpjApproval`
