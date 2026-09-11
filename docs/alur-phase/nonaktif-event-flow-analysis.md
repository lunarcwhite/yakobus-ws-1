# Nonaktif Event — Analisa Alur & Aturan Bisnis

Dokumen ini mendokumentasikan alur proses **menonaktifkan event** (sebuah `TanggalPelaksanaanKegiatan`) melalui halaman **Nonaktif Event** (`app/Filament/Pages/Event/NonaktifEvent.php`), termasuk state machine, aksi per role, gate bisnis, dan kontrol akses baris.

---

## 1. State Machine — `StatusActiveEvent`

Enum `app/Enums/StatusActiveEvent.php` (backed `int`):

| Status | Nilai | Label | Warna Badge |
|---|---|---|---|
| `ACTIVE` | 1 | Active | success |
| `NEED_APPROVAL` | 2 | Need Approval to be Non Active | warning |
| `NON_ACTIVE` | 0 | Non Active | danger |

`NON_ACTIVE` adalah **state terminal** — tidak ada aksi yang mengubahnya kembali ke status lain di halaman ini.

---

## 2. Diagram Alur Transisi

```
                    ┌────────────────────────────────────────────┐
                    │                 ACTIVE (1)                  │
                    └─────────────────────┬──────────────────────┘
                                          │
                          PIC / PIC_EVENT │  klik "Ajukan Nonaktif"
                     (is_active = ACTIVE) │  + canBeDeactivated()
                                          ▼
                    ┌────────────────────────────────────────────┐
                    │           NEED_APPROVAL (2)                 │
                    │      (menunggu keputusan Kepala Unit)        │
                    └──────────────┬──────────────┬───────────────┘
                                   │              │
                    KEPALA_UNIT    │              │  KEPALA_UNIT
                     "Approve"     │              │  "Reject"
                                   ▼              ▼
                    ┌─────────────────────────┐  ┌────────────────────────┐
                    │      NON_ACTIVE (0)     │  │      ACTIVE (1)        │
                    │  (final, tidak kembali) │  │  (kembali ke awal)     │
                    └─────────────────────────┘  └────────────────────────┘
```

Tiga transisi yang mungkin:

| # | Dari → Ke | Aksi | Pelaku |
|---|---|---|---|
| 1 | `ACTIVE` → `NEED_APPROVAL` | **Ajukan Nonaktif** | PIC / PIC_EVENT |
| 2 | `NEED_APPROVAL` → `NON_ACTIVE` | **Approve Nonaktif** | KEPALA_UNIT |
| 3 | `NEED_APPROVAL` → `ACTIVE` | **Reject Nonaktif** | KEPALA_UNIT |

---

## 3. Tiga Aksi pada Halaman

Halaman menggunakan `recordActions` (tabel). Setiap aksi punya kondisi `visible()` untuk menentukan siapa yang bisa melihat, dan `action()` untuk efek sampingnya.

### 3.1 `ajukan_nonaktif` — Pengajuan (PIC / PIC_EVENT)
**Visible** (semua harus terpenuhi):
- `auth()->user()` punya role `PIC` **atau** `PIC_EVENT`
- `is_active = ACTIVE`
- `EventDeactivationHelper::canBeDeactivated($record)` bernilai `true`

**Efek** (saat submit form `catatan`):
1. `$record->update(['is_active' => NEED_APPROVAL])` — state berubah ke menunggu approval.
2. Buat `CatatanNonaktifEvent` baru: `catatan` = alasan dari form, `created_by` = `auth()->id()`.
3. Notification sukses "Pengajuan Nonaktif Terkirim".

Catatan: form `Textarea::make('catatan')` **required** — alasan penonaktifan wajib diisi.

### 3.2 `approve_nonaktif` — Persetujuan (KEPALA_UNIT)
**Visible**:
- Role `KEPALA_UNIT`
- `is_active = NEED_APPROVAL`

**Efek**:
1. `requiresConfirmation()` — muncul dialog konfirmasi sebelum eksekusi.
2. `$record->update(['is_active' => NON_ACTIVE])` — event resmi nonaktif.
3. Notification sukses "Event Dinonaktifkan".

### 3.3 `reject_nonaktif` — Penolakan (KEPALA_UNIT)
**Visible**:
- Role `KEPALA_UNIT`
- `is_active = NEED_APPROVAL`

**Efek** (saat submit form `catatan`):
1. `$record->update(['is_active' => ACTIVE])` — event kembali aktif.
2. Ambil `CatatanNonaktifEvent` **terbaru** (`latest()->first()`), lalu buat `BalasanCatatanNonaktifEvent`: `catatan` = alasan penolakan, `created_by` = `auth()->id()`.
3. Notification danger "Pengajuan Ditolak".

> **Perbedaan kunci:** `approve` mengubah status tanpa menulis catatan tambahan; `reject` menulis balasan pada catatan nonaktif terbaru agar alasan penolakan tercatat sebagai riwayat.

---

## 4. Gate Bisnis Sebelum Pengajuan

`app/Utils/Event/EventDeactivationHelper.php`:

```php
public static function canBeDeactivated(TanggalPelaksanaanKegiatan $event): bool
{
    return !$event->pengajuanPencairanAnggaran()->exists();
}
```

**Aturan:** event **tidak boleh** dinonaktifkan jika sudah memiliki `PengajuanPencairanAnggaran` (pencairan anggaran). Jika `pengajuanPencairanAnggaran` sudah ada, tombol "Ajukan Nonaktif" tidak tampil — event dianggap sudah telanjur terikat proses anggaran.

---

## 5. Akses Data / Cakupan Baris

**Eager load** untuk menampilkan tabel dan riwayat:
```php
->with(['programKerja.organization', 'employee', 'catatanNonaktifEvents.balasanCatatanNonaktifEvent'])
```

**Kontrol akses baris** — `QueryUtils::applyAccessControl($query, 'programKerja', false)` (`app/Utils/Database/QueryUtils.php`):
- Role global `PLH`, `SUPER_ADMIN`, `KEUANGAN`, `YAYASAN` → melihat semua event.
- `PIC` → hanya event yang ia jadi aktor project (`programKerja.aktor` = dirinya, peran PIC).
- `PIC_EVENT` → hanya event dengan `employee.user_id = auth()->id()`.
- `KEPALA_UNIT` / `UNIT` / lainnya → hanya event di unit (`id_organization`) miliknya.

**Filter tambahan khusus KEPALA_UNIT** (`modifyQueryUsing`):
```php
if (auth()->user()->hasRole('KEPALA_UNIT')) {
    $query->where('is_active', StatusActiveEvent::NEED_APPROVAL);
}
```
Artinya KEPALA_UNIT hanya melihat daftar event yang **perlu persetujuan** (yang menunggu keputusan dia), bukan seluruh event.

---

## 6. Kolom Status & Riwayat Keterangan

Kolom `is_active` (badge berwarna sesuai enum) menampilkan **description** dinamis:

| State saat ini | Keterangan yang ditampilkan |
|---|---|
| `NEED_APPROVAL` | `"Alasan: <catatan terbaru>"` dari `catatanNonaktifEvents()->latest()` |
| `ACTIVE` | Jika ada balasan terbaru → `"Ditolak: <catatan balasan>"` dari `balasanCatatanNonaktifEvent()->latest()` |
| lainnya | `null` (tanpa keterangan) |

---

## 7. Ringkasan Aturan Bisnis

| Aturan | Keterangan |
|---|---|
| Siapa mengajukan | PIC / PIC_EVENT, hanya untuk event `ACTIVE` |
| Syarat bisa diajukan | Event belum punya `pengajuanPencairanAnggaran` |
| Siapa menyetujui/menolak | KEPALA_UNIT, hanya untuk event `NEED_APPROVAL` |
| Approve → | `NON_ACTIVE` (final, tanpa catatan tambahan) |
| Reject → | `ACTIVE` (kembali) + tulis `BalasanCatatanNonaktifEvent` |
| Alasan wajib? | Ya — form `catatan` required di aksi ajukan & reject |
| Kepala Unit melihat | Hanya baris `NEED_APPROVAL` |

---

## 8. File Terkait

| File | Peran |
|---|---|
| `app/Filament/Pages/Event/NonaktifEvent.php` | Halaman utama & tiga aksi (ajukan/approve/reject) |
| `app/Enums/StatusActiveEvent.php` | State machine ACTIVE / NEED_APPROVAL / NON_ACTIVE |
| `app/Utils/Event/EventDeactivationHelper.php` | Gate `canBeDeactivated()` (cek pencairan anggaran) |
| `app/Utils/Database/QueryUtils.php` | Kontrol akses baris per role |
| `app/Models/TanggalPelaksanaanKegiatan.php` | Model event + relasi `catatanNonaktifEvents`, `pengajuanPencairanAnggaran` |
| `app/Models/CatatanNonaktifEvent.php` | Persistensi alasan pengajuan |
| `app/Models/BalasanCatatanNonaktifEvent.php` | Persistensi alasan penolakan (balasan) |