# API Reference: Webhook Trigger Sync Data (WS-4 & WS-2 -> WS-1)

Dokumentasi ini ditujukan bagi tim pengembang **WS-4 (HR/Kepegawaian)** dan **WS-2 (Ekskul & Bina Prestasi)** untuk melakukan pemanggilan *webhook trigger* secara otomatis ke WS-1 saat terjadi operasi CRUD pada data terkait.

---

## 1. Ikhtisar Alur Integrasi

Saat user pada WS-4 atau WS-2 menambah, mengubah, atau menghapus data (misal: penambahan pegawai baru di HR atau update presensi di sistem ekskul), server WS-4/WS-2 langsung mengirimkan HTTP POST request ke endpoint webhook WS-1.
WS-1 akan langsung menjalankan service sinkronisasi (*synchronous lifecycle*) dan mengembalikan response JSON status hasil pemrosesan.

```mermaid
sequenceDiagram
    autonumber
    participant Client as WS-2 / WS-4 Server
    participant WS1 as WS-1 API Gateway
    participant DB as WS-1 Database

    Client->>WS1: POST /api/webhooks/{source}/{entity}
    Note over Client,WS1: Membawa Kredensial Auth (Header) & Payload JSON
    alt Autentikasi Gagal
        WS1-->>Client: 401 Unauthorized
    else Entity Tidak Dikenali
        WS1-->>Client: 422 Unprocessable Entity
    else Sukses
        WS1->>Client: Fetch Latest API Resource
        Client-->>WS1: Return Resource Data
        WS1->>DB: Upsert Records / Transaksi
        DB-->>WS1: Commit OK
        WS1-->>Client: 200 OK (Sync Result)
    end
```

---

## 2. Webhook Endpoints WS-4 (HR System)

### A. Autentikasi Request WS-4
Seluruh request ke prefix `/api/webhooks/ws4/*` wajib menyertakan header:
- `X-YKBS-CLIENT-ID`: Kredensial Client ID WS-4 yang terdaftar di WS-1.
- `X-YKBS-CLIENT-SECRET`: Kredensial Client Secret WS-4 yang terdaftar di WS-1.
- `Accept`: `application/json`
- `Content-Type`: `application/json`

---

### B. Daftar Endpoints WS-4

#### 1. Sinkronisasi Dinamis via Payload (`/sync`)
- **URL**: `POST /api/webhooks/ws4/sync`
- **Request Body**:
```json
{
  "entity": "employees"
}
```
*Pilihan nilai `entity`: `employees`, `organizations`, `branch-kelas`, `mpp-assignments`, `ekskur`, `all`.*

#### 2. Sinkronisasi Pegawai & Posisi Penugasan (`/employees`)
- **URL**: `POST /api/webhooks/ws4/employees`
- **Alias**: `POST /api/webhooks/ws4/pegawai`
- **Deskripsi**: Mengambil seluruh master data karyawan dari endpoint `/employees/all` WS-4. Menjalankan pencocokan multi-tier (Primary WS-4 ID -> NIK/Fallback -> Email -> Nama+Unit), menyinkronkan status keaktifan (`is_active`), status ikatan kerja (`employment_status`), relasi multi-unit (`branch_assignments` -> `employee_organization`), serta normalisasi seluruh riwayat penugasan/jabatan ke tabel `employee_positions` dengan mekanisme *Smart Upsert & Prune*.
- **Dokumentasi Detail**: Lihat [alur_sinkronisasi_pegawai_dan_posisi.md](../../alur-phase/alur_sinkronisasi_pegawai_dan_posisi.md).

#### 3. Sinkronisasi Organisasi / Unit Cabang (`/organizations`)
- **URL**: `POST /api/webhooks/ws4/organizations`
- **Alias**: `POST /api/webhooks/ws4/branches`, `POST /api/webhooks/ws4/unit`
- **Deskripsi**: Mengambil daftar cabang/unit dari endpoint `/branches` WS-4 dan memperbarui tabel `organization` di WS-1.

#### 4. Sinkronisasi Wali Kelas & Branch Kelas (`/branch-kelas`)
- **URL**: `POST /api/webhooks/ws4/branch-kelas`
- **Alias**: `POST /api/webhooks/ws4/wali-kelas`
- **Deskripsi**: Mengambil penugasan struktural wali kelas dari `/job-structurals` WS-4 dan memperbarui tabel `branch_kelas` di WS-1.

#### 5. Sinkronisasi MPP Teacher Assignments (`/mpp-assignments`)
- **URL**: `POST /api/webhooks/ws4/mpp-assignments`
- **Alias**: `POST /api/webhooks/ws4/mpp-teacher-assignments`
- **Deskripsi**: Mengambil penugasan guru MPP per unit (TK, SD, SMP, SMA) dari `/mpp-teacher-assigments` WS-4.

#### 6. Sinkronisasi Ekstrakurikuler WS4 (`/ekskur`)
- **URL**: `POST /api/webhooks/ws4/ekskur`
- **Alias**: `POST /api/webhooks/ws4/extracurriculars`
- **Deskripsi**: Mengambil relasi pembina ekskul dan jumlah kelas dari `/class-extracurriculars` dan `/extracurricular-coaches` WS-4.

#### 7. Sinkronisasi Menyeluruh WS-4 (`/all`)
- **URL**: `POST /api/webhooks/ws4/all`
- **Deskripsi**: Menjalankan seluruh rangkaian sinkronisasi WS-4 secara berurutan.

---

### C. Contoh Request WS-4 (cURL)
```bash
curl -X POST "https://ws1.domain.com/api/webhooks/ws4/employees" \
  -H "Accept: application/json" \
  -H "Content-Type: application/json" \
  -H "X-YKBS-CLIENT-ID: your-ws4-client-id" \
  -H "X-YKBS-CLIENT-SECRET: your-ws4-client-secret"
```

### D. Contoh Response Sukses WS-4 (200 OK)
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

## 3. Webhook Endpoints WS-2 (Ekskul & Binpres)

### A. Autentikasi Request WS-2
Seluruh request ke prefix `/api/webhooks/ws2/*` wajib menyertakan header:
- `X-API-Key`: Nilai API Key WS-2 yang cocok dengan konfigurasi WS-1 (`API_KEY_WS_2`).
- `Accept`: `application/json`
- `Content-Type`: `application/json`

---

### B. Daftar Endpoints WS-2

#### 1. Sinkronisasi Dinamis via Payload (`/sync`)
- **URL**: `POST /api/webhooks/ws2/sync`
- **Request Body**:
```json
{
  "entity": "master-ekskur"
}
```
*Pilihan nilai `entity`: `master-ekskur`, `master-binpres`, `master-bpn`, `master-pm`, `master-binsus`, `master-bimbingan-khusus`, `kehadiran-ekskur`, `kehadiran-binpres`, `kehadiran-bpn`, `kehadiran-pm`, `kehadiran-binsus`, `all`.*

#### 2. Sinkronisasi Master Ekstrakurikuler (`/master-ekskur`)
- **URL**: `POST /api/webhooks/ws2/master-ekskur`
- **Alias**: `POST /api/webhooks/ws2/ekskul`, `POST /api/webhooks/ws2/ekskur`
- **Deskripsi**: Mengambil data master seluruh ekskul dari `/master-ekskur` WS-2 dan memperbarui tabel `ekstrakurikulers` di WS-1.

#### 3. Sinkronisasi Master Fee Bina Prestasi Akademik (`/master-binpres`)
- **URL**: `POST /api/webhooks/ws2/master-binpres`
- **Alias**: `POST /api/webhooks/ws2/master-fee-binpres`, `POST /api/webhooks/ws2/binpres-akademik`
- **Deskripsi**: Mengambil tarif & master kegiatan BP Akademik dari `/master-binpres` WS-2 dan memperbarui tabel `master_fee_bina_prestasi_akademik` di WS-1.

#### 4. Sinkronisasi Master Fee Bina Prestasi Non-Akademik (`/master-bpn`)
- **URL**: `POST /api/webhooks/ws2/master-bpn`
- **Alias**: `POST /api/webhooks/ws2/master-fee-bpn`, `POST /api/webhooks/ws2/binpres-non-akademik`
- **Deskripsi**: Mengambil tarif & master kegiatan BP Non-Akademik dari `/master-bpn` WS-2 dan memperbarui tabel `master_fee_bina_prestasi_non_akademik` di WS-1.

#### 5. Sinkronisasi Master Fee Pendalaman Materi (`/master-pm`)
- **URL**: `POST /api/webhooks/ws2/master-pm`
- **Alias**: `POST /api/webhooks/ws2/master-pendalaman-materi`
- **Deskripsi**: Mengambil data program & master tarif Pendalaman Materi dari `/master-pm` WS-2 dan memperbarui tabel `master_fee_pendalaman_materi` di WS-1 tanpa menimpa fee lokal yang sudah diatur.

#### 6. Sinkronisasi Master Fee Bimbingan Khusus (`/master-binsus`)
- **URL**: `POST /api/webhooks/ws2/master-binsus`
- **Alias**: `POST /api/webhooks/ws2/master-bimbingan-khusus`
- **Deskripsi**: Mengambil data program & master tarif Bimbingan Khusus dari `/master-binsus` WS-2 dan memperbarui tabel `master_fee_bimbingan_khusus` di WS-1 tanpa menimpa fee lokal yang sudah diatur.

#### 7. Sinkronisasi Kehadiran & Kalkulasi Honor Ekskul (`/kehadiran-ekskur`)
- **URL**: `POST /api/webhooks/ws2/kehadiran-ekskur`
- **Alias**: `POST /api/webhooks/ws2/laporan-kehadiran-ekskur`
- **Deskripsi**: Mengambil laporan presensi pelatih ekskul dari WS-2 dan menghitung honor serta biaya transport ke tabel `honor` dan `pengajuan_honors`.
- **Request Body (Opsional)**:
```json
{
  "bulan": 8,
  "tahun": 2026,
  "hanya_resubmitted": false
}
```
*Jika `bulan` dan `tahun` dikosongkan, sistem otomatis menggunakan bulan dan tahun berjalan.*

#### 8. Sinkronisasi Kehadiran Bina Prestasi Akademik (`/kehadiran-binpres`)
- **URL**: `POST /api/webhooks/ws2/kehadiran-binpres`
- **Deskripsi**: Mengambil data laporan kehadiran pelatih BP Akademik dari WS-2 ke tabel `honor_bina_prestasi_akademik`.

#### 9. Sinkronisasi Kehadiran Bina Prestasi Non-Akademik (`/kehadiran-bpn`)
- **URL**: `POST /api/webhooks/ws2/kehadiran-bpn`
- **Deskripsi**: Mengambil data laporan kehadiran pelatih BP Non-Akademik dari WS-2 ke tabel `honor_bina_prestasi_non_akademik`.

#### 10. Sinkronisasi Kehadiran Guru Pendalaman Materi (`/kehadiran-pm`)
- **URL**: `POST /api/webhooks/ws2/kehadiran-pm`
- **Alias**: `POST /api/webhooks/ws2/presensi-pm`, `POST /api/webhooks/ws2/kehadiran-pendalaman-materi`
- **Deskripsi**: Mengambil laporan kehadiran guru/pengajar PM dari `/laporan-kehadiran-guru-pm` WS-2, mengevaluasi transport harian (1x/hari), dan menyimpan ke tabel `honor_pendalaman_materi` serta `pengajuan_honors` berstatus `DIAPPROVE_KEPALA_UNIT`.

#### 11. Sinkronisasi Kehadiran Guru Bimbingan Khusus (`/kehadiran-binsus`)
- **URL**: `POST /api/webhooks/ws2/kehadiran-binsus`
- **Alias**: `POST /api/webhooks/ws2/presensi-binsus`, `POST /api/webhooks/ws2/kehadiran-bimbingan-khusus`, `POST /api/webhooks/ws2/presensi-bimbingan-khusus`
- **Deskripsi**: Mengambil laporan kehadiran guru/pengajar Bimbingan Khusus dari `/laporan-kehadiran-guru-binsus` WS-2 (tanpa param filter; `guru_id` pada response menjadi identitas pelatih), mengevaluasi transport harian (1x/hari), fee aktif per `binsus_id`+`unit_id` (alternate dari `guru.is_alternate`), dan menyimpan ke tabel `honor_bimbingan_khusus` serta `pengajuan_honors` berstatus `DIAPPROVE_KEPALA_UNIT`. Pertemuan tanpa `approved_kepala_unit_at` membatalkan seluruh penarikan dengan exception.

#### 12. Sinkronisasi Menyeluruh WS-2 (`/all`)
- **URL**: `POST /api/webhooks/ws2/all`
- **Deskripsi**: Menjalankan seluruh proses sinkronisasi WS-2 (Master Ekskur, Master BP, Master BPN, Master PM, Master Bimbingan Khusus, Kehadiran Ekskur, Kehadiran BP, Kehadiran BPN, Kehadiran PM, Kehadiran Bimbingan Khusus) secara berurutan.

---

### C. Contoh Request WS-2 (cURL)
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

### D. Contoh Response Sukses WS-2 (200 OK)
```json
{
  "success": true,
  "message": "Sinkronisasi entity 'kehadiran-ekskur' dari WS-2 berhasil dijalankan.",
  "source": "ws2",
  "entity": "kehadiran-ekskur",
  "result": {
    "success": true,
    "synced": 24
  },
  "timestamp": "2026-08-21T16:21:00+07:00"
}
```

---

## 4. Penanganan Status Kode Error

| Status Code | Respon Body | Keterangan |
|---|---|---|
| `401 Unauthorized` | `{"success": false, "message": "Unauthorized"}` | Header autentikasi tidak disertakan atau nilai secret / API Key tidak sesuai konfigurasi WS-1. |
| `422 Unprocessable Entity` | `{"success": false, "message": "Entity '...' tidak valid.", "source": "...", "available_entities": [...]}` | Nama entity kosong atau tidak termasuk dalam daftar yang didukung. |
| `500 Internal Server Error` | `{"success": false, "message": "Terjadi kesalahan saat memproses sinkronisasi: ...", "source": "..."}` | Koneksi ke API sumber gagal atau terjadi exception transaksi database di WS-1. |
