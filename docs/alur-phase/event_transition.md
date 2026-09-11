# Event Phase Transition — Analisa Alur & Aturan Transisi Fase

Dokumen ini mendokumentasikan logika transisi fase event dari **Desain → Perencanaan → Persiapan → Pelaksanaan → Evaluasi** berdasarkan skor progres dan aturan bisnis yang berlaku.

---

## 1. Hierarki Data

```
ProgramKerja
  └── TanggalPelaksanaanKegiatan (Event / blueprint)
        ├── LinimasaProgramKerja          (timeline level event, FK: id_tanggal_pelaksanaan_kegiatan)
        │     ├── id_aktivitas_kunci      (nullable → NOT NULL = sudah sinkron)
        │     └── input_phase             (Design|Planning|Preparation|Implementation and Monitoring|Reporting and Evaluation)
        │
        └── TanggalFrekuensiPelaksanaanProject (1..N frekuensi)
              ├── status_perencanaan      (null|SUBMITTED|APPROVED|REJECTED)
              ├── status_persiapan        (null|1)
              ├── tanggal_mulai / tanggal_selesai
              │
              └── LinimasaEventFrekuensi  (timeline level frekuensi, FK: id_tgl_frekuensi)
```

Dua model timeline:
| Model | Level | FK Parent |
|---|---|---|
| `LinimasaProgramKerja` | Event | `id_tanggal_pelaksanaan_kegiatan` |
| `LinimasaEventFrekuensi` | Frekuensi | `id_tgl_frekuensi` |

---

## 2. Lima Fase Event

| No | Fase | Skor Maks | Kunci Determinasi |
|----|------|-----------|-------------------|
| 1 | **Desain** | 10 | `ProgramKerja.status_approval` + sinkronisasi data |
| 2 | **Perencanaan** | 20 | `TanggalFrekuensi.status_perencanaan` |
| 3 | **Persiapan** | 20 | `status_persiapan` atau progres task `input_phase = 'Preparation'` |
| 4 | **Pelaksanaan** | 0* | Semua fase sebelumnya selesai + belum lewat `tanggal_selesai` |
| 5 | **Evaluasi** | 0* | Semua fase sebelumnya selesai + sudah lewat `tanggal_selesai` |

> \*Fase Pelaksanaan dan Evaluasi belum memiliki skor terukur (placeholder 0 di `calculateFrequencyScores()`).

---

## 3. Detail Skor Per Fase

### 3.1 Fase Desain — `getDesainScore($programKerja)`
| Status Approval | Skor |
|---|---|
| `DIAJUKAN` | 4 |
| `DIAPPROVE_KEPALA_UNIT` | 6 |
| `DIAJUKAN_KE_PLH` | 8 |
| `DIAPPROVE_PLH` | 10 ✅ (selesai) |

### 3.2 Gate: Sinkronisasi Data — `isDataSyncComplete($event)`
Sebelum transisi Desain → Perencanaan, event **wajib** sudah melakukan sinkronisasi data
dari `AktivitasKunci` ke `LinimasaProgramKerja` melalui tombol **"Tarik data linimasa event"**.

```php
// Logika deteksi: apakah sudah pernah klik "Tarik data linimasa event"
LinimasaProgramKerja::whereNotNull('id_aktivitas_kunci')
    ->where('id_tanggal_pelaksanaan_kegiatan', $event->id)
    ->exists();
```

Gate ini konsisten dengan visibilitas tombol sync di `LinimasaProgramKerjaRelationManager`:
- Tombol **"Tarik data linimasa event"** → tampil jika belum ada `id_aktivitas_kunci`
- Tombol **"Pulihkan Linimasa Default"** → tampil jika linimasa sudah ada

### 3.3 Fase Perencanaan — `getPerencanaanScore($freq)`
| Status Perencanaan | Skor |
|---|---|
| `null` / `REJECTED` | 0 |
| `SUBMITTED` (1) | 10 |
| `APPROVED` (2) | 20 ✅ (selesai) |

**Single-tanggal**: nilai diambil dari frekuensi pertama.  
**Multi-tanggal** (Bulanan / Bulan2 / Kuartal): nilai dirata-rata dari seluruh frekuensi.

### 3.4 Fase Persiapan — `getPersiapanScore($freq)`
| Kondisi | Skor |
|---|---|
| `status_persiapan !== null` | 20 ✅ (selesai) |
| Ada task Preparation | `(completed / total) * 20` |
| Tidak ada task | 0 |

---

## 4. Diagram Alur Transisi

```
┌─────────────────────────────────────────────────────┐
│                     FASE DESAIN                      │
│  Skor < 10? ──Ya──▶ Tetap Desain                    │
│  Skor = 10? ──Ya──▶ Cek sinkronisasi data           │
│                      │                              │
│        ┌─────────────┴─────────────┐                │
│        ▼                           ▼                │
│   Belum sinkron              Sudah sinkron           │
│   → Tetap Desain             → Lanjut cek            │
│                                Perencanaan           │
└─────────────────────────────────────────────────────┘
                         │
                         ▼
┌─────────────────────────────────────────────────────┐
│                  FASE PERENCANAAN                    │
│  Skor < 20? ──Ya──▶ Tetap Perencanaan               │
│  Skor = 20? ──Ya──▶ Lanjut cek Persiapan            │
└─────────────────────────────────────────────────────┘
                         │
                         ▼
┌─────────────────────────────────────────────────────┐
│                   FASE PERSIAPAN                     │
│  Skor < 20? ──Ya──▶ Tetap Persiapan                 │
│  Skor = 20? ──Ya──▶ Cek tanggal selesai             │
│                      │                              │
│        ┌─────────────┴─────────────┐                │
│        ▼                           ▼                │
│   Now > tgl_selesai           Now ≤ tgl_selesai      │
│   → EVALUASI                  → PELAKSANAAN          │
└─────────────────────────────────────────────────────┘
```

---

## 5. Dua Metode Perhitungan

### 5.1 Per-Frekuensi: `getFaseBerjalan(TanggalFrekuensiPelaksanaanProject)`
Digunakan oleh:
- `MonitoringEventTableWidget` (tabel monitoring utama)
- `ProgresEventChartWidget`
- `EventPhaseStatusCalculator::getPhaseStatusLabel()`
- `MonitoringEventBanner` (Livewire)

### 5.2 Aggregate Event: `calculateEventScores(TanggalPelaksanaanKegiatan)`
Digunakan oleh:
- `SebaranFaseEventChartWidget` (chart sebaran fase di dashboard)
- `getFaseBerjalanForEvent()` → dipakai `MonitoringBudget` dan `EventPhaseStatusCalculator`

**Perbedaan kunci:**
| Aspek | `getFaseBerjalan()` | `calculateEventScores()` |
|---|---|---|
| Input | `TanggalFrekuensiPelaksanaanProject` | `TanggalPelaksanaanKegiatan` |
| Perencanaan Score | Dari frekuensi tunggal | Single: frek pertama; Multi: rata-rata |
| Persiapan Score | Dari frekuensi tunggal | Single: frek pertama; Multi: rata-rata |
| Gate sinkronisasi | Via `$freq->tanggalPelaksanaanKegiatan` | Via `$event` langsung |

---

## 6. Alur Sinkronisasi Data

### 6.1 SyncLinimasa (Event-Level)
Dipanggil saat user klik **"Tarik data linimasa event"**.

1. Copy `OutputOutcome` → `kegiatanOutputKunci`
2. Buat 8 task Planning hardcoded (Melengkapi data event, Sinkronisasi budget, Membuat tujuan/materi/panitia/kebutuhan/rundown/SDM)
3. Copy `AktivitasKunci` → `LinimasaProgramKerja` dengan `id_aktivitas_kunci` terisi
4. Auto-complete task "Sinkronisasi budget event" jika `updateAnggaranProgramKerja` sudah ada

### 6.2 EventDataSyncHelper::copyDataToFirstFrekuensi (Event → Frek Pertama)
Dipanggil saat status perencanaan disetujui. Copy seluruh data planning dari event ke frekuensi pertama, lalu panggil `copyPlanningToPreparation()`.

### 6.3 EventDataSyncHelper::copyPlanningToPreparation (Planning → Preparation)
Copy data dari relasi Planning ke relasi Preparation dalam satu frekuensi, plus buat 6 task validasi Preparation di `LinimasaEventFrekuensi`.

---

## 7. Ringkasan Aturan Bisnis

| Transisi | Syarat |
|---|---|
| Desain → Perencanaan | `status_approval = DIAPPROVE_PLH` **DAN** `isDataSyncComplete()` |
| Perencanaan → Persiapan | `status_perencanaan = APPROVED` (rata-rata untuk multi-frekuensi) |
| Persiapan → Pelaksanaan | `status_persiapan = 1` atau semua task Preparation selesai **DAN** `now ≤ tanggal_selesai` |
| Persiapan → Evaluasi | Sama seperti di atas **DAN** `now > tanggal_selesai` |

---

## 8. File Terkait

| File | Peran |
|---|---|
| `app/Utils/Event/EventProgressCalculator.php` | Kalkulasi skor dan determinasi fase |
| `app/Utils/Event/EventPhaseStatusCalculator.php` | Label dan warna status per fase |
| `app/Utils/Event/EventDataSyncHelper.php` | Sinkronisasi data event→frekuensi dan planning→preparation |
| `app/Services/SyncLinimasa.php` | Sinkronisasi AktivitasKunci→LinimasaProgramKerja |
| `app/Enums/StatusApproval.php` | Enum status approval program kerja |
| `app/Enums/StatusPerencanaan.php` | Enum status perencanaan (SUBMITTED/APPROVED/REJECTED) |
| `app/Enums/StatusFrekuensi.php` | Enum frekuensi event + helper `isSingleTanggalValue()` |
| `app/Models/LinimasaProgramKerja.php` | Timeline level event |
| `app/Models/LinimasaEventFrekuensi.php` | Timeline level frekuensi |
| `app/Filament/Resources/.../LinimasaProgramKerjaRelationManager.php` | UI tombol sync & restore linimasa |

---

## 9. Transisi Pasca-Persiapan (Fase 4 & 5)

Dokumen ini berfokus pada transisi skor-based (Desain → Perencanaan → Persiapan). Fase selanjutnya menggunakan mekanisme **timestamp cap** yang berbeda:

| Transisi | Mekanisme | Gate | Referensi Dokumentasi |
|---|---|---|---|
| Persiapan → **Pelaksanaan** | `now ≤ tanggal_selesai` + persiapan tuntas | Skor persiapan = 20 | [`alur_fase_pelaksanaan.md`](4.pelaksanaan/alur_fase_pelaksanaan.md) |
| Pelaksanaan → **LPJ** | Timestamp cap | `pelaksanaan_submitted_at !== null` | [`alur_fase_pelaporan.md`](5.pelaporan/alur_fase_pelaporan.md) |
| LPJ → **Selesai** | State machine approval | `status_approved = DIAPPROVE_EXECUTIVE_DIRECTOR` | [`lpj-approval-flow-analysis.md`](5.pelaporan/lpj-approval-flow-analysis.md) |

