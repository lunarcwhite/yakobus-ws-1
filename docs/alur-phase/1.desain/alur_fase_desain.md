# Alur Fase Desain (Approval Phase Flow)

> Dokumentasi **produksi** `status_approval` pada `ProgramKerja` — state machine, service pembaruan status, penulisan stamp, jalur reject/revisi, fast-track, resubmit, dan gating role.
>
> Pasangan: [`event_transition.md`](../event_transition.md) mendokumentasikan **konsumsi** `status_approval` (mapping skor Desain `DIAJUKAN=4 / DIAPPROVE_KEPALA_UNIT=6 / DIAJUKAN_KE_PLH=8 / DIAPPROVE_PLH=10` dan gate `DIAPPROVE_PLH` untuk transisi Desain→Perencanaan). Dokumen ini tidak mengulang isi tersebut; hanya referensi silang.

## 1. Konteks

Fase **Desain** = rentang status `status_approval` dari `PENDING` (draft) sampai `DIAPPROVE_PLH` (disetujui Pelaksana Harian/Executive Director). Setelah `DIAPPROVE_PLH`, project beralih ke fase Perencanaan (lihat `event_transition.md`).

Lima file titik mulai:

| File | Peran dalam alur |
|---|---|
| `app/Filament/Resources/ProgramKerjas/ProgramKerjaResource.php` | Hub CRUD + approval Project (pages `view`, `reject`, `catatan`, `perencanaan`, `view-project-report`) |
| `app/Filament/Resources/AnggaranProgramKerjas/AnggaranProgramKerjaResource.php` | Budget project; tanpa transisi status; editable hanya saat `status in showForEditable()` |
| `app/Filament/Resources/ApprovalProgramKerjas/ApprovalProgramKerjaResource.php` | Antrian approval Kepala Unit (`DIAJUKAN`) + PLH (`DIAJUKAN_KE_PLH`) |
| `app/Filament/Pages/ProgramKerja/AjukanKePlh.php` | Kepala Unit meneruskan `DIAPPROVE_KEPALA_UNIT → DIAJUKAN_KE_PLH` (single + bulk) |
| `app/Filament/Resources/ApprovalProgramKerjaPLHS/ApprovalProgramKerjaPLHResource.php` | PLH approval massal per unit (`approveUnit`/`rejectUnit`) |

## 2. Diagram state machine

```mermaid
stateDiagram-v2
    [*] --> PENDING
    PENDING --> DIAJUKAN: UNIT/PIC submit
    PENDING --> DIAJUKAN_KE_PLH: UNIT/PIC fast-track (GA1/GA2)
    DIAJUKAN --> DIAPPROVE_KEPALA_UNIT: Kepala Unit approve
    DIAJUKAN --> DIREJECT_KEPALA_UNIT: Kepala Unit reject (+ revisi)
    DIAPPROVE_KEPALA_UNIT --> DIAJUKAN_KE_PLH: Kepala Unit ajukan ke PLH
    DIAJUKAN_KE_PLH --> DIAPPROVE_PLH: PLH approve
    DIAJUKAN_KE_PLH --> DIREJECT_PLH: PLH reject (+ revisi)
    DIREJECT_KEPALA_UNIT --> DIAJUKAN: UNIT/PIC resubmit
    DIREJECT_PLH --> DIAJUKAN: UNIT/PIC resubmit
    DIREJECT_PLH --> DIAJUKAN_KE_PLH: UNIT/PIC resubmit (fast-track GA1/GA2)
    DIAPPROVE_PLH --> [*]: terminal → fase Perencanaan
```

Catatan: `DIAJUKAN_KE_PLH → DIAJUKAN` **tidak** diizinkan. Jalur bypass MANAJEMEN (`InputProjectManajemen`) membuat project langsung di `DIAPPROVE_PLH` — di luar state machine ini (lihat §9).

## 3. Enum `StatusApproval`

`app/Enums/StatusApproval.php:10-16` — `enum StatusApproval: int implements HasColor, HasLabel`.

| Konstanta | Nilai | Label | Warna | Arti |
|---|---|---|---|---|
| `PENDING` | 0 | Pending | gray | Draft; belum diajukan |
| `DIAPPROVE_KEPALA_UNIT` | 1 | Approved By Head Unit/Division | success | Disetujui Kepala Unit |
| `DIREJECT_KEPALA_UNIT` | 2 | Rejected By Head Unit/Division | danger | Ditolak Kepala Unit (+ revisi) |
| `DIAJUKAN` | 3 | Submitted | info | Diajukan ke Kepala Unit |
| `DIAJUKAN_KE_PLH` | 4 | Submitted to Executive Director | info | Diteruskan ke PLH/ED |
| `DIREJECT_PLH` | 5 | Rejected By Executive Director | danger | Ditolak PLH (+ revisi) |
| `DIAPPROVE_PLH` | 6 | Approved By Executive Director | success | Disetujui PLH — terminal fase Desain |

Helper bucket di enum yang memengaruhi UI/editabilitas:

- `showForEditable()` → `[PENDING, DIREJECT_KEPALA_UNIT, DIREJECT_PLH]` — status yang masih boleh diedit/diajukan ulang oleh UNIT/PIC.
- `hiddenForEditable()` → `[DIAJUKAN, DIAPPROVE_KEPALA_UNIT, DIAJUKAN_KE_PLH, DIAPPROVE_PLH]` — status yang mengunci edit project & budget.
- `showInApprovalKepalaUnit()` → `[DIAPPROVE_KEPALA_UNIT, DIAJUKAN]`.
- `showInApprovalPLH()` → `[DIREJECT_KEPALA_UNIT, DIREJECT_PLH, DIAPPROVE_KEPALA_UNIT, DIAJUKAN]`.
- `conflictBlockers()` / `canCalculateAnggaran()` → `[DIAJUKAN_KE_PLH, DIAPPROVE_PLH, DIAPPROVE_KEPALA_UNIT, DIAJUKAN]`.

## 4. `ProgramKerjaStatusUpdater` — single source of truth

`app/Services/ProgramKerjaStatusUpdater.php`. Tidak ada kelas rule terpisah; transition map dan guard ada di sini.

### `ALLOWED_TRANSITIONS` (`:11-42`)

```
PENDING(0)               => [DIAJUKAN(3)]
DIAJUKAN(3)              => [DIAPPROVE_KEPALA_UNIT(1), DIREJECT_KEPALA_UNIT(2)]
DIAPPROVE_KEPALA_UNIT(1) => [DIAJUKAN_KE_PLH(4)]
DIAJUKAN_KE_PLH(4)       => [DIAPPROVE_PLH(6), DIREJECT_PLH(5)]
DIREJECT_KEPALA_UNIT(2)  => [DIAJUKAN(3)]              // resubmit
DIREJECT_PLH(5)          => [DIAJUKAN(3), DIAJUKAN_KE_PLH(4)]  // resubmit / fast-track
DIAPPROVE_PLH(6)         => []                          // terminal
```

### `update()` (`:60-82`)

```php
public function update(
    $record,                          // ProgramKerja (untyped)
    StatusApproval $toStatus,
    ?string $phase = null,
    ?Authenticatable $actor = null,
    bool $enforceTransition = true,
): void
```

1. `$actor ??= auth()->user()` (`:67`).
2. Resolve `$fromStatus` dari `$record->status_approval` — terima enum sudah ter-cast atau cast via `StatusApproval::from((int) ...)` (`:69-71`).
3. Jika `enforceTransition === true`, panggil `assertCanTransition($fromStatus, $toStatus)` (`:73-75`) — melempar `AuthorizationException("Transisi status tidak valid: {from} → {to}")` bila tidak valid. `enforceTransition: false` dipakai jalur bulk yang sudah memfilter via `where('status_approval', ...)`.
4. Tulis via `$record->update($this->payload(...))` (`:77-81`). Tidak ada try/catch — exception naik ke caller (sebagian besar caller membungkus diam-diam).

### `payload()` (`:88-126`)

```php
public function payload(
    StatusApproval $toStatus,
    ?Authenticatable $actor = null,
    ?string $phase = null,
    ?string $forceChangedBy = null,   // hardcode 'Kepala Unit' / 'PLH'
): array
```

Isi array yang dikembalikan:

- `status_approval` => `$toStatus` (`:103`).
- `status_changed_by` => label role (`:104`). Logika (`:96-100`): `$forceChangedBy` jika di-set; else `'Kepala Unit'` bila actor `KEPALA_UNIT`; else `'PLH'` bila `PLH`; else `'Unit'`.
- `status_phase` => `$phase` hanya bila `!== null` (`:107-109`). Nilai string bebas yang dipakai caller: `'Diajukan'`, `'Approved'`, `'Rejected'`, `'Diajukan Langsung ke Pelaksana Harian (ED)'`.
- Stamp timestamp (`:117-126`), untuk target berikut:
  - `DIAJUKAN` → `stamps_diajukan = now()`
  - `DIAPPROVE_KEPALA_UNIT` → `stamps_diapprove_kepala_unit = now()`
  - `DIAJUKAN_KE_PLH` → `stamps_diajukan_ke_plh = now()`
  - `DIAPPROVE_PLH` → `stamps_diapprove_plh = now()`
  Reject **tidak** menulis stamp.
- Bila `$toStatus === DIAJUKAN`: `batas_waktu_diapprove = now()->addWeekdays(5)` (`:121-123`) — SLA 5 hari kerja.

### Yang TIDAK dilakukan updater

- Tidak menulis catatan (`catatanProgramKerja`) — di caller, mis. `AjukanProgramKerjaAction:146`.
- Tidak membuat `RevisiProgramKerja` — dilayani `App\Services\BuatCatatanRevisi` di caller **sebelum** update.
- Tidak mengirim Filament Notification — di caller.
- Tidak menulis activity log — via trait `LogsActivity` di model `ProgramKerja` (`tapActivity` `:261`, format `status_approval` pakai `StatusApproval::allStatus()` `:329`).

## 5. Kolom stamp & pola penamaan

Migration: `database/migrations/2025_12_08_145313_add_stamps_column_in_program_kerja_table.php`.

| Kolom | Tipe | Ditulis saat |
|---|---|---|
| `stamps_diajukan` | dateTime, nullable | target `DIAJUKAN` |
| `stamps_diapprove_kepala_unit` | dateTime, nullable | target `DIAPPROVE_KEPALA_UNIT` |
| `stamps_diajukan_ke_plh` | dateTime, nullable | target `DIAJUKAN_KE_PLH` |
| `stamps_diapprove_plh` | dateTime, nullable | target `DIAPPROVE_PLH` |
| `batas_waktu_diapprove` | dateTime, nullable | target `DIAJUKAN` (SLA `now()->addWeekdays(5)`) |

Kolom `status_changed_by` & `status_phase` (string nullable): migration `2025_11_28_041254_add_column_status_changed_by_status_phase_on_program_kerja_table.php`.

Kolom basis `status_approval`: `integer('status_approval')->default(0)->nullable()` — migration `2025_11_07_075524_create_program_kerjas_table.php:27`. Default `0` = `PENDING`.

Pola penamaan stamp: `stamps_` + verb-Indonesia + aktor (snake_case). Hanya milestone approve/submit yang dapat stamp; **reject tidak menulis stamp** — hanya flip `status_approval` + baris `RevisiProgramKerja`. Semua kolom ini ada di `ProgramKerja::$fillable` dan `status_approval` ter-cast ke `StatusApproval::class` (`app/Models/ProgramKerja.php:67-98`).

## 6. Matriks role / level

Role (Spatie `hasRole`, string uppercase): `SUPER_ADMIN, PLH, KEPALA_UNIT, UNIT, PIC, PIC_EVENT, MANAJEMEN, KEUANGAN, YAYASAN`. Kolom `users.level` (enum terpisah): `kepala_unit, unit, plh, keuangan, yayasan, super_admin` — mekanisme paralel, dipakai `checkIfKepalaUnit()`.

| Resource / Page | Siapa lihat (navigasi) | Siapa picu transisi |
|---|---|---|
| `ProgramKerjaResource` | Semua (shield-gated, group `Rencana Kerja Tahunan`, sort 1) | UNIT/PIC submit; KEPALA_UNIT approve/reject; PLH approve/reject tahap PLH; SUPER_ADMIN duplicate/export/sync |
| `ApprovalProgramKerjaResource` | `checkIfKepalaUnit()` (`:93-108`): TRUE untuk `level=='kepala_unit'` atau fallback (MANAJEMEN/SUPER_ADMIN); FALSE untuk `level=='unit'`, `level=='plh'`/`hasRole('PLH')`. Badge = count own-org `DIAJUKAN` | KEPALA_UNIT: approve→`DIAPPROVE_KEPALA_UNIT`, reject→`DIREJECT_KEPALA_UNIT`, bulk approve; PLH: approve/reject `DIAJUKAN_KE_PLH`, bulk |
| `AjukanKePlh` (Page) | `HasPageShield`. Badge = count own-org `DIAPPROVE_KEPALA_UNIT` | KEPALA_UNIT: `ajukanProgramKU` `DIAPPROVE_KEPALA_UNIT → DIAJUKAN_KE_PLH` (single + bulk) |
| `ApprovalProgramKerjaPLHResource` | Shield-gated (PLH/SUPER_ADMIN). Model `ApprovalProgramKerjaUnit` | PLH: `approveUnit`/`rejectUnit` massal per org → `DIAPPROVE_PLH`/`DIREJECT_PLH` |
| `AnggaranProgramKerjaResource` | `shouldRegisterNavigation` FALSE hanya untuk `MANAJEMEN` (`:33-40`) | Tanpa transisi status. KEPALA_UNIT: `SetMaximumBudgetAction`; UNIT/PIC: create/edit budget (gated `hiddenForEditable`) |
| `InputProjectManajemen` (Page) | MANAJEMEN (shield) | Bypass: buat langsung `DIAPPROVE_PLH` |

## 7. Katalog transisi

| Dari → Ke | Role picu | Lokasi trigger (file:line) | `phase` | Revisi? | Stamp ditulis |
|---|---|---|---|---|---|
| `PENDING → DIAJUKAN` | UNIT/PIC | `app/Filament/Actions/AjukanProgramKerjaAction.php:153` | `Diajukan` | Tidak (catatan_bentrok ke `catatanProgramKerja`) | `stamps_diajukan`, `batas_waktu_diapprove` |
| `PENDING → DIAJUKAN_KE_PLH` (fast-track GA1/GA2) | UNIT/PIC | `AjukanProgramKerjaAction.php:137-138` | `Diajukan Langsung ke Pelaksana Harian (ED)` | Tidak | — |
| `DIAJUKAN → DIAPPROVE_KEPALA_UNIT` | KEPALA_UNIT | `app/Filament/Actions/ApproveProgramKerjaAction.php:26` (bulk `ApprovalProgramKerjasTable.php:364`) | `Approved` | Tidak | `stamps_diapprove_kepala_unit` |
| `DIAJUKAN → DIREJECT_KEPALA_UNIT` | KEPALA_UNIT | `app/Filament/Resources/ProgramKerjas/Pages/RejectProgramKerja.php:116` (`BuatCatatanRevisi:110`); action `RejectProgramKerjaByKepalaUnitAction.php:44` | `Rejected` | Ya (`status_revisi=1`) | — |
| `DIAPPROVE_KEPALA_UNIT → DIAJUKAN_KE_PLH` | KEPALA_UNIT | `app/Filament/Pages/ProgramKerja/AjukanKePlh.php:249` (bulk `:276`) | `Approved` | Tidak | — |
| `DIAJUKAN_KE_PLH → DIAPPROVE_PLH` | PLH | `ApprovalProgramKerjasTable.php:216` (bulk `:364`); `ViewProgramKerja.php:51`; `CatatanExecutiveProgramKerja.php:155` | `Approved` | Hanya via `CatatanExecutiveProgramKerja` (`BuatCatatanRevisi:148`) | `stamps_diapprove_plh` |
| `DIAJUKAN_KE_PLH → DIREJECT_PLH` | PLH | `ApprovalProgramKerjasTable.php:234` (bulk `:405`); `ViewProgramKerja.php:69`; `CatatanExecutiveProgramKerja.php:162` | `Rejected` | Ya via `CatatanExecutiveProgramKerja`/`rejectUnit`; inline `rejectProgramPlh` tanpa revisi | — |
| `DIAJUKAN_KE_PLH → DIAPPROVE_PLH` (mass per org) | PLH | `ApprovalProgramKerjaPLHSTable.php:168-179` | `null` | Tidak | `stamps_diapprove_plh` (via `payload` + mass `ProgramKerja::where(...)->update(...)`, `forceChangedBy:'PLH'`) |
| `DIAJUKAN_KE_PLH → DIREJECT_PLH` (mass per org) | PLH | `ApprovalProgramKerjaPLHSTable.php:232-252` | `null` | Ya (`bagian='catatan dari Executive Director'`, `status_revisi=2`) | — |
| `DIREJECT_KEPALA_UNIT → DIAJUKAN` (resubmit) | UNIT/PIC | `ProgramKerjasTable.php:589-608` (bulk) | `Diajukan` | Tidak | `stamps_diajukan`, `batas_waktu_diapprove` |
| `DIREJECT_PLH → DIAJUKAN` / `→ DIAJUKAN_KE_PLH` (resubmit) | UNIT/PIC | `ProgramKerjasTable.php:589-608` (bulk; fast-track GA1/GA2 → `DIAJUKAN_KE_PLH`) | `Diajukan` / `Diajukan Langsung ke Pelaksana Harian (ED)` | Tidak | `stamps_diajukan`+SLA bila target `DIAJUKAN` |

## 8. Pemetaan 5 file titik mulai

### `ProgramKerjaResource.php`
Hub CRUD Project. Pages (`getPages:58-69`): `index`, `create`, `view` (hub approval), `view-project-report`, `edit`, `reject` (`RejectProgramKerja`), `catatan` (`CatatanExecutiveProgramKerja`). `ViewProgramKerja` memusatkan header action approval: `AjukanProgramKerjaAction`, `ApproveProgramKerjaAction`, `Reject project` (KEPALA_UNIT, status `DIAJUKAN`), `approveProgramPlh`/`rejectProgramPlh` (PLH, status `DIAJUKAN_KE_PLH`), `EditAction` (hidden saat `status in hiddenForEditable()`), `lihat_perencanaan` (saat `DIAPPROVE_PLH`).

### `AnggaranProgramKerjaResource.php`
Budget project; **tidak** memicu transisi `status_approval`. `shouldRegisterNavigation` false untuk `MANAJEMEN`. Editabilitas budget tergated `hiddenForEditable()` — `Buat`/`editAnggaran` hanya tampil saat `status in showForEditable()`. `SetMaximumBudgetAction` (KEPALA_UNIT) menulis `max_anggaran`, bukan status.

### `ApprovalProgramKerjaResource.php`
Antrian approval. Tabel query (`ApprovalProgramKerjasTable.php:37-48`): `QueryUtils::applyAccessControl` + `DIAJUKAN_KE_PLH` (PLH) atau `DIAJUKAN` (lainnya), scoped own-org kecuali SUPER_ADMIN/PLH. Badge = count own-org `DIAJUKAN` (`:34-47`). Row action: `Reject project`, `Beri catatan` (PLH → `CatatanExecutiveProgramKerja`), `ApproveProgramKerjaAction`, `approveProgramPlh`, `rejectProgramPlh`. Bulk: `approveProgramKU` (KU), `approveProgramPlhBulk`, `rejectProgramPlhBulk`. `defaultSort('batas_waktu_diapprove','asc')` (SLA). Hanya `index` terdaftar.

### `AjukanKePlh.php`
Page shield-gated, group `Approval RKT`, sort 2. Kepala Unit melihat baris `DIAPPROVE_KEPALA_UNIT` (PLH melihat semua `DIAJUKAN_KE_PLH`). Action `ajukanProgramKU` (single `:241-258` + bulk `:262-301`): `update(record, DIAJUKAN_KE_PLH, phase:'Approved', actor)`. Redirect → `ApprovalProgramKerjaResource` index. Header action: `CekRenstraAction`, `ExecutiveDirectorNotesAction`.

### `ApprovalProgramKerjaPLHResource.php`
PLH approval massal per unit. Model `ApprovalProgramKerjaUnit` (alias tabel `organization`). Tabel (`ApprovalProgramKerjaPLHSTable.php`) list `Organization::yangDitampilkan()` + `belum_diapprove_count` (count `status == DIAJUKAN_KE_PLH`). Row action `approveUnit` (`:152-187`): mass-update semua `DIAJUKAN_KE_PLH` org → `DIAPPROVE_PLH` via `payload(forceChangedBy:'PLH')` + `ProgramKerja::where(...)->update(...)`. `rejectUnit` (`:188-266`): buat `RevisiProgramKerja` (`bagian='catatan dari Executive Director'`) per proker + `update(record, DIREJECT_PLH)`.

## 9. Jalur khusus

- **Fast-track GA1/GA2**: bila `organization.nama_organization` ∈ `['GA1','GA2']`, submit langsung `PENDING → DIAJUKAN_KE_PLH` (skip Kepala Unit), phase `Diajukan Langsung ke Pelaksana Harian (ED)`. Logika di `AjukanProgramKerjaAction.php:134-138`; resubmit `ProgramKerjasTable.php:595` memilih target serupa berbasis `$isFastTrack`.
- **Resubmit setelah reject**: `DIREJECT_KEPALA_UNIT → DIAJUKAN`; `DIREJECT_PLH → DIAJUKAN` atau `→ DIAJUKAN_KE_PLH` (fast-track). `DIAJUKAN_KE_PLH → DIAJUKAN` tidak diizinkan.
- **Bypass MANAJEMEN**: `app/Filament/Pages/ProgramKerja/InputProjectManajemen.php:575-584` membuat `ProgramKerja` langsung `status_approval = DIAPPROVE_PLH`, `status_phase = 'Planning'`, `status_input_project = Utama` — melewati seluruh pipeline approval.
- **Reject + revisi**: `App\Services\BuatCatatanRevisi::execute` — `status_revisi = 1` (Kepala Unit) / `2` (PLH, `CatatanExecutiveDirector`). `storeManualRevisi` (dari `revisi[]`) + `storeAutoRevisi` (dari `revisi_issue_picker[]`, `bagian_yang_perlu_direvisi = 'Tanggal pelaksanaan event'`). PLH catatan-only (`CatatanExecutiveProgramKerja` action `save`) = revisi tanpa ubah status.
- **SLA**: `batas_waktu_diapprove = now()->addWeekdays(5)` saat target `DIAJUKAN`; tabel approval sort default `batas_waktu_diapprove asc`.

## 10. Duplikasi Desain Project Lintas Tahun Ajaran (Bulk Duplication via Queue)

Untuk memudahkan unit saat transisi ke tahun ajaran baru tanpa perlu menginput ulang desain dari nol:

### Prinsip Utama
1. **Hak Akses**: Dibatasi khusus untuk role `UNIT` dan `KEPALA_UNIT` pada unit organisasi masing-masing (`organizationIds()`).
2. **Batasan Fase (Strict Zero Carry-Over)**: Replikasi hanya menyalin hingga **Fase Desain (Fase 1)**. Fase-fase lanjutan (Perencanaan, Persiapan, Pelaksanaan, LPJ/Pelaporan) **tidak disalin**; pengguna akan menarik data linimasa/proposal secara mandiri di halaman terkait.
   - **Yang Disalin**: Header `ProgramKerja` (status bersih `PENDING`, phase `Design`, stamp di-reset `null`), pivot `programOrganization`, marker HR & Investasi, `Outcome` $\rightarrow$ `IndikatorOutcome` (membersihkan field `aktual` & `attachment` menjadi `null`) & `OutputOutcome`, 5 Fase `FaseProgramKerja` $\rightarrow$ `AktivitasKunci`, kegiatan aktif terkini `TanggalPelaksanaanKegiatan` $\rightarrow$ `SasaranPeserta` & `BiWeeklyDates`, pemetaan kalender via `OccuranceDatesProjectJob`, anggaran aktif terkini `AnggaranProgramKerja` (RAB Desain disalin dari baris budget aktif dan dipetakan ke event baru dengan kalkulasi otomatis `total_budget_line`), serta RACI (`Aktor`) dengan otomatis memperbarui pejabat *Accountable* ke `KepalaUnit` aktif unit saat ini.
   - **Yang Tidak Disalin**: `LinimasaProgramKerja`, `PanitiaProgramKerja`, `KebutuhanEvent`, `RundownTanggal`, `DaftarMateri`, transaksi realisasi/pencairan dana (`RincianItemPencairanAnggaran`), nota realisasi, dan LPJ.
3. **Idempotency Guard**: Jika nama project pada unit yang sama sudah terdaftar di tahun ajaran tujuan (berstatus aktif / belum dihapus), project tersebut otomatis disaring dari daftar pilihan modal dan dicegah dari duplikasi ganda. Jika project hasil duplikasi sebelumnya dihapus (soft-deleted), sistem mengizinkan project tersebut untuk diduplikasi ulang.
4. **Background Queue (`DuplicateProjectsBatchJob`) & Realtime Livewire Auto-Refresh**: Proses bulk berjalan di latar belakang (queue) sehingga *non-blocking*. Selama antrean berjalan, komponen halaman `ListProgramKerjas` dan tabel memantau status secara otomatis (`poll('2s')`). Begitu antrean selesai, sistem langsung memunculkan notifikasi pop-up (toast) sukses/catatan di layar pengguna dan otomatis me-refresh tabel Livewire sehingga data project baru langsung muncul tanpa perlu refresh halaman secara manual (F5). Selain itu, riwayat tersimpan pada database notification pengguna.
5. **Penyesuaian Tanggal Otomatis**: Opsi menggeser tanggal pelaksanaan dan rentang program secara otomatis sebesar selisih tahun ajaran (`+1 tahun`).

## 11. Access control

`app/Utils/Database/QueryUtils.php:15-84` — `applyAccessControl($query, $relationToProgram = null, $withColaboration = false)`:

- User hilang atau `hasRole(['PLH','SUPER_ADMIN','KEUANGAN','YAYASAN'])` → query tak difilter (full visibility).
- PIC Project (`hasRole('PIC')` dan bukan KEPALA_UNIT/UNIT) → `whereHas('aktor.employee', user_id match + `id_peran == PicProject::getId()`).
- PIC Event (`hasRole('PIC_EVENT')`) → via `tanggalPelaksanaanKegiatan.employee`; di-OR dengan PIC bila keduanya.
- Default (UNIT/KEPALA_UNIT) → `id_organization == user->id_organization` (atau `whereHas($relationToProgram, ...)` bila relasi diberikan).

Shield: permission string konvensional `Action:Model` (mis. `ViewAny:ApprovalProgramKerjaUnit`, lihat `app/Policies/ApprovalProgramKerjaUnitPolicy.php`); page `view_ClassName` via `HasPageShield` (mis. `view_AjukanKePlh`). Permission di-generate via `php artisan shield:generate`, bukan di-seeder (`database/seeders/ShieldSeeder.php` hanya seed `SUPER_ADMIN` kosong). Akses efektif = Shield permission **AND** role check (`shouldRegisterNavigation`/`checkIfKepalaUnit`). Action-level approve/reject tidak di-permission terpisah — digating `visible(fn() => $user->hasRole('KEPALA_UNIT'))` di dalam kelas action.

## 12. Caveats

- `ApprovalProgramKerjaResource` model nominal `RevisiProgramKerja` (`:24`) tapi tabel query pakai `ProgramKerja::query()` (`ApprovalProgramKerjasTable.php:37`); hanya page `index` terdaftar (`:83-91`).
- `ApprovalProgramKerjaUnit` adalah alias tabel `organization` (`protected $table = 'organization'`), bukan tabel log approval terpisah.
- `RejectProgramKerjaByKepalaUnitAction` didefinisikan tapi **tidak dipakai** (baris 78 `ViewProgramKerja` dikomentari). Jalur reject live = page `RejectProgramKerja` via action `Reject project`.
- File `.bak.php` ada untuk `EditProgramKerja`, `CreateProgramKerja`, `ViewProgramKerja`; class aktif = non-`.bak`.
- Domain approval lain yang **bukan** fase Desain project: `StatusApprovalProposal` (LPJ/proposal, lihat `lpj-approval-flow-analysis.md`, konvensi stamp `stamp_waktu_*` berbeda), `StatusApprovalPencairanAnggaran` (pencairan), `StatusPerencanaan` (`ApprovalPerencanaan`), `ApprovalProjectReport` (sub-flow laporan project di `ViewProjectReport.php:45-203`).

## 13. File terkait

**Enum & service**
- `app/Enums/StatusApproval.php` — state machine enum
- `app/Enums/StatusRevisi.php`, `app/Enums/StatusInputProject.php`, `app/Enums/StatusCatatan.php`
- `app/Services/ProgramKerjaStatusUpdater.php` — transition map + `update`/`payload`
- `app/Services/BuatCatatanRevisi.php` — pembuatan revisi
- `app/Services/ProgramKerja/DuplicateProjectService.php` — duplikasi desain project lintas tahun
- `app/Jobs/DuplicateProjectsBatchJob.php` — queued job bulk duplikasi project

**Testing**
- `tests/Unit/ProgramKerja/DuplicateProjectServiceTest.php` — verifikasi batas fase desain, idempotency guard & anti-IDOR batch job

**Model**
- `app/Models/ProgramKerja.php`, `app/Models/RevisiProgramKerja.php`, `app/Models/AnggaranProgramKerja.php`, `app/Models/CatatanProgramKerja.php`, `app/Models/ApprovalProgramKerjaUnit.php`, `app/Models/Organization.php`, `app/Models/User.php`

**Migration**
- `database/migrations/2025_12_08_145313_add_stamps_column_in_program_kerja_table.php`
- `database/migrations/2025_11_28_041254_add_column_status_changed_by_status_phase_on_program_kerja_table.php`
- `database/migrations/2025_11_07_075524_create_program_kerjas_table.php`

**Filament — titik mulai**
- `app/Filament/Resources/ProgramKerjas/ProgramKerjaResource.php`
- `app/Filament/Resources/AnggaranProgramKerjas/AnggaranProgramKerjaResource.php`
- `app/Filament/Resources/ApprovalProgramKerjas/ApprovalProgramKerjaResource.php`
- `app/Filament/Pages/ProgramKerja/AjukanKePlh.php`
- `app/Filament/Resources/ApprovalProgramKerjaPLHS/ApprovalProgramKerjaPLHResource.php`

**Filament — Actions**
- `app/Filament/Actions/AjukanProgramKerjaAction.php`
- `app/Filament/Actions/ApproveProgramKerjaAction.php`
- `app/Filament/Actions/RejectProgramKerjaByKepalaUnitAction.php`
- `app/Filament/Actions/CatatanProgramKerjaByExecutiveDirector.php`
- `app/Filament/Actions/CekRenstraAction.php`
- `app/Filament/Actions/ExecutiveDirectorNotesAction.php`
- `app/Filament/Actions/SetMaximumBudgetAction.php`
- `app/Filament/Actions/UpdateRaciAction.php`

**Filament — Pages**
- `app/Filament/Resources/ProgramKerjas/Pages/ViewProgramKerja.php`
- `app/Filament/Resources/ProgramKerjas/Pages/RejectProgramKerja.php`
- `app/Filament/Resources/ProgramKerjas/Pages/CatatanExecutiveProgramKerja.php`
- `app/Filament/Resources/ProgramKerjas/Pages/ViewProjectReport.php`
- `app/Filament/Pages/ProgramKerja/InputProjectManajemen.php`

**Filament — Tables**
- `app/Filament/Resources/ProgramKerjas/Tables/ProgramKerjasTable.php`
- `app/Filament/Resources/ApprovalProgramKerjas/Tables/ApprovalProgramKerjasTable.php`
- `app/Filament/Resources/ApprovalProgramKerjaPLHS/Tables/ApprovalProgramKerjaPLHSTable.php`
- `app/Filament/Resources/AnggaranProgramKerjas/Tables/AnggaranProgramKerjasTable.php`

**Util / Policy**
- `app/Utils/Database/QueryUtils.php`
- `app/Policies/ApprovalProgramKerjaUnitPolicy.php`

**Dokumen pasangan**
- `docs/event_transition.md` — konsumsi `status_approval` (skor fase + gate)
- `docs/lpj-approval-flow-analysis.md` — domain approval LPJ/proposal terpisah
