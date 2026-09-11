# Alur Integrasi Trigger Webhook Sync Data (WS-2 & WS-4 -> WS-1)

Dokumen ini mendefinisikan arsitektur, spesifikasi teknis, mekanisme autentikasi, serta daftar endpoint webhook trigger sinkronisasi data dari Workspace Eksternal (**WS-2** dan **WS-4**) ke Workspace Utama (**WS-1** / Anggaran).

---

## 1. Konteks & Prinsip Integrasi

Aplikasi WS-1 membutuhkan sinkronisasi data master dan data operasional dari WS-2 dan WS-4:
- **WS-4 (HR/Kepegawaian)**: Pegawai, Cabang/Unit Organisasi, Wali Kelas / Branch Kelas, Penugasan MPP Guru, dan Ekstrakurikuler WS4.
- **WS-2 (Ekskul & Bina Prestasi)**: Master Ekstrakurikuler, Master Fee Bina Prestasi (Akademik & Non-Akademik), serta Laporan Kehadiran / Presensi Pelatih.

### Mekanisme Trigger Otomatis
Alih-alih mengandalkan cron sync polling berkala yang lambat, setiap kali terjadi operasi **CRUD (Create, Update, Delete)** data terkait di WS-2 atau WS-4, sistem WS-2/WS-4 dapat memanggil endpoint webhook WS-1 secara instan.
WS-1 akan langsung mengeksekusi service sinkronisasi terkait secara *real-time* (*synchronous lifecycle*) dan mengembalikan status hasil sinkronisasi.

---

## 2. Diagram Alur Sinkronisasi (Mermaid)

```mermaid
sequenceDiagram
    autonumber
    participant WS as WS-2 / WS-4
    participant Mid as Middleware Auth (WS-1)
    participant Ctrl as SyncWebhookController
    participant Svc as Sync Service / Importer
    participant DB as Database WS-1

    WS->>Mid: POST /api/webhooks/{source}/{entity} (Headers + Payload)
    Note over WS,Mid: WS-4: X-YKBS-CLIENT-ID & X-YKBS-CLIENT-SECRET<br/>WS-2: X-API-Key
    
    alt Autentikasi Gagal
        Mid-->>WS: 401 Unauthorized
    else Autentikasi Berhasil
        Mid->>Ctrl: Forward Request
        Ctrl->>Ctrl: Validasi entity target & parameter
        alt Entity Tidak Dikenali / Kosong
            Ctrl-->>WS: 422 Unprocessable Entity
        else Entity Valid
            Ctrl->>Svc: Jalankan Sync / Import Service
            Svc->>WS: Fetch Latest API Data
            WS-->>Svc: Response Data JSON
            Svc->>DB: Upsert / Transaksi Data
            DB-->>Svc: Commit Result
            Svc-->>Ctrl: Array / Int Sync Result
            Ctrl-->>WS: 200 OK (JSON Result & Status)
        end
    end
```

---

## 3. Spesifikasi Keamanan & Header Autentikasi

### A. Webhook WS-4 (HR System)
WS-4 memvalidasi kredensial sistem menggunakan Client ID & Secret yang cocok dengan konfigurasi WS-1:
- **Header Wajib**:
  - `X-YKBS-CLIENT-ID`: Kredensial Client ID WS-4 (nilai sama dengan `WS4_CLIENT_ID` di WS-1).
  - `X-YKBS-CLIENT-SECRET`: Kredensial Client Secret WS-4 (nilai sama dengan `WS4_CLIENT_SECRET` di WS-1).
  - `Accept`: `application/json`
  - `Content-Type`: `application/json`

### B. Webhook WS-2 (Ekskul & Binpres)
WS-2 memvalidasi API Key yang cocok dengan konfigurasi WS-1:
- **Header Wajib**:
  - `X-API-Key`: Kredensial API Key WS-2 (nilai sama dengan `API_KEY_WS_2` di WS-1).
  - `Accept`: `application/json`
  - `Content-Type`: `application/json`

---

## 4. Daftar Endpoint & Entity Webhook

### A. Endpoints WS-4 (`/api/webhooks/ws4`)

| URL Endpoint | Method | Entity | Deskripsi |
|---|---|---|---|
| `/api/webhooks/ws4/sync` | `POST` | Dinamis via body (`{"entity": "..."}`) | Endpoint fleksibel menerima parameter `entity` dalam payload |
| `/api/webhooks/ws4/employees` | `POST` | `employees` / `pegawai` | Sinkronisasi master pegawai, multi-unit pivot, serta penugasan posisi (`employee_positions`) |
| `/api/webhooks/ws4/organizations` | `POST` | `organizations` / `branches` / `unit` | Sinkronisasi daftar unit/cabang |
| `/api/webhooks/ws4/branch-kelas` | `POST` | `branch-kelas` / `wali-kelas` | Sinkronisasi data wali kelas & branch |
| `/api/webhooks/ws4/mpp-assignments` | `POST` | `mpp-assignments` / `mpp-teacher-assignments` | Sinkronisasi penugasan MPP guru (TK, SD, SMP, SMA) |
| `/api/webhooks/ws4/ekskur` | `POST` | `ekskur` / `extracurriculars` | Sinkronisasi data pembina & kelas ekskul WS4 |
| `/api/webhooks/ws4/all` | `POST` | `all` | Menjalankan seluruh rangkaian sinkronisasi WS-4 |

> [!NOTE]
> Untuk rincian lengkap arsitektur sinkronisasi pegawai, strategi pencocokan 4-tier, penanganan pelatih eksternal, dan normalisasi tabel `employee_positions`, silakan merujuk ke dokumen:
> 📄 **[Alur Sinkronisasi Pegawai & Posisi (`alur_sinkronisasi_pegawai_dan_posisi.md`)](file:///d:/Gawe/Yakobus%20web%20apps/yakobus-workspace-one/docs/alur-phase/alur_sinkronisasi_pegawai_dan_posisi.md)**.

#### Contoh Request WS-4 (cURL):
```bash
curl -X POST "https://ws1.domain.com/api/webhooks/ws4/employees" \
  -H "Accept: application/json" \
  -H "Content-Type: application/json" \
  -H "X-YKBS-CLIENT-ID: your-ws4-client-id" \
  -H "X-YKBS-CLIENT-SECRET: your-ws4-client-secret"
```

#### Contoh Response Berhasil (200 OK):
```json
{
  "success": true,
  "message": "Sinkronisasi entity 'employees' dari WS-4 berhasil dijalankan.",
  "source": "ws4",
  "entity": "employees",
  "result": {
    "success": true,
    "synced": 308,
    "errors": 0,
    "total_in_api": 308
  },
  "timestamp": "2026-08-24T12:00:00+07:00"
}
```

---

### B. Endpoints WS-2 (`/api/webhooks/ws2`)

| URL Endpoint | Method | Entity | Parameter Tambahan (Opsional) | Deskripsi |
|---|---|---|---|---|
| `/api/webhooks/ws2/sync` | `POST` | Dinamis via body (`{"entity": "..."}`) | Sesuai entity | Endpoint fleksibel menerima parameter `entity` dalam payload |
| `/api/webhooks/ws2/master-ekskur` | `POST` | `master-ekskur` | - | Sinkronisasi master data ekstrakurikuler |
| `/api/webhooks/ws2/master-binpres` | `POST` | `master-binpres` | - | Sinkronisasi master fee Bina Prestasi Akademik |
| `/api/webhooks/ws2/master-bpn` | `POST` | `master-bpn` | - | Sinkronisasi master fee Bina Prestasi Non-Akademik |
| `/api/webhooks/ws2/master-pm` | `POST` | `master-pm` / `master-pendalaman-materi` | - | Sinkronisasi master program & fee Pendalaman Materi |
| `/api/webhooks/ws2/kehadiran-ekskur` | `POST` | `kehadiran-ekskur` | `bulan` (int, default: bulan berjalan), `tahun` (int, default: tahun berjalan), `hanya_resubmitted` (bool) | Import & kalkulasi kehadiran ekskul -> Honor Ekskur |
| `/api/webhooks/ws2/kehadiran-binpres` | `POST` | `kehadiran-binpres` | - | Import laporan kehadiran Binpres Akademik |
| `/api/webhooks/ws2/kehadiran-bpn` | `POST` | `kehadiran-bpn` | - | Import laporan kehadiran Binpres Non-Akademik |
| `/api/webhooks/ws2/kehadiran-pm` | `POST` | `kehadiran-pm` / `kehadiran-pendalaman-materi` | - | Import laporan kehadiran guru Pendalaman Materi |
| `/api/webhooks/ws2/all` | `POST` | `all` | `bulan`, `tahun` | Menjalankan seluruh rangkaian sinkronisasi WS-2 |

#### Contoh Request WS-2 (cURL):
```bash
curl -X POST "https://ws1.domain.com/api/webhooks/ws2/kehadiran-ekskur" \
  -H "Accept: application/json" \
  -H "Content-Type: application/json" \
  -H "X-API-Key: your-ws2-api-key" \
  -d '{
    "bulan": 8,
    "tahun": 2026
  }'
```

#### Contoh Response Berhasil (200 OK):
```json
{
  "success": true,
  "message": "Sinkronisasi entity 'kehadiran-ekskur' dari WS-2 berhasil dijalankan.",
  "source": "ws2",
  "entity": "kehadiran-ekskur",
  "result": {
    "success": true,
    "synced": 18
  },
  "timestamp": "2026-08-21T16:21:00+07:00"
}
```

---

## 5. Standar Kode Response HTTP

| HTTP Code | Kondisi | Format Response |
|---|---|---|
| `200 OK` | Sinkronisasi berhasil diproses | `{"success": true, "message": "...", "source": "...", "entity": "...", "result": {...}, "timestamp": "..."}` |
| `401 Unauthorized` | Header autentikasi hilang atau secret/API key tidak valid | `{"success": false, "message": "Unauthorized"}` |
| `422 Unprocessable Entity` | Parameter entity hilang atau nama entity tidak terdaftar | `{"success": false, "message": "Entity '...' tidak valid.", "source": "...", "available_entities": [...]}` |
| `500 Internal Server Error` | Terjadi kegagalan jaringan eksternal atau database | `{"success": false, "message": "Terjadi kesalahan saat memproses sinkronisasi: ...", "source": "..."}` |

---

## 6. Lokasi File Implementasi & Pengujian

- **Middleware WS-4**: `app/Http/Middleware/VerifyWs4ApiKey.php`
- **Middleware WS-2**: `app/Http/Middleware/VerifyWs2ApiKey.php`
- **Webhook Controller**: `app/Http/Controllers/Api/SyncWebhookController.php`
- **Route Definition**: `routes/api.php`
- **Feature Tests**: `tests/Feature/Api/SyncWebhookApiTest.php`
