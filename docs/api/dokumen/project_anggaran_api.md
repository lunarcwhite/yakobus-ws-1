# API Reference: Project, Master Data & Anggaran Program Kerja

Dokumentasi ini menjelaskan antarmuka API WS-1 untuk mengakses master data referensi (Tahun Pelajaran, Unit/Divisi, Status Approval) serta struktur data Program Kerja, Project, Jadwal, RACI, dan Anggaran.

---

## 1. Master Data & Referensi

### A. Tahun Pelajaran (`GET /api/tahun-pelajaran`)
Mengambil daftar tahun pelajaran yang terdaftar di WS-1 beserta penanda tahun pelajaran aktif.

- **URL**: `GET /api/tahun-pelajaran`
- **Contoh Response**:
```json
{
  "status": "success",
  "data": [
    {
      "id": 1,
      "tahun_pelajaran": "2026/2027",
      "is_active": true
    }
  ]
}
```

---

### B. Unit Organisasi / Divisi (`GET /api/unit`)
Mengambil daftar unit organisasi aktif (TK, SD, SMP, SMA, GA, Yayasan, dll).

- **URL**: `GET /api/unit`
- **Contoh Response**:
```json
{
  "status": "success",
  "data": [
    {
      "id": 1,
      "nama_organization": "TK",
      "nama_organization_full": "TK Santo Yakobus",
      "kategori": "SEKOLAH"
    },
    {
      "id": 2,
      "nama_organization": "SD",
      "nama_organization_full": "SD Santo Yakobus",
      "kategori": "SEKOLAH"
    }
  ]
}
```

---

### C. Daftar Status Approvals (`GET /api/public/status-approvals`)
Mengambil kamus seluruh status approval yang berlaku di modul desain, proposal, pencairan, dan LPJ.

- **URL**: `GET /api/public/status-approvals`
- **Contoh Response**:
```json
{
  "success": true,
  "data": [
    {
      "value": 1,
      "name": "DRAFT",
      "label": "Draft",
      "color": "gray"
    },
    {
      "value": 2,
      "name": "DIAJUKAN",
      "label": "Diajukan ke Kepala Unit",
      "color": "warning"
    },
    {
      "value": 4,
      "name": "DIAPPROVE_FINANCE",
      "label": "Disetujui Finance",
      "color": "success"
    }
  ]
}
```

---

## 2. API Project & Program Kerja

| Method & URL | Deskripsi |
|---|---|
| `GET /api/project` | Mengambil seluruh daftar project / program kerja |
| `GET /api/project/{id}` | Mengambil detail spesifik project berdasarkan ID |
| `GET /api/project-hr` | Mengambil daftar project khusus divisi HR |
| `GET /api/project/all/phase` | Mengambil seluruh fase perencanaan & pelaksanaan project |
| `GET /api/project/{id}/phase` | Mengambil tahapan fase dari project tertentu |
| `GET /api/project/all/schedule` | Mengambil seluruh jadwal tanggal pelaksanaan project |
| `GET /api/project/{id}/schedule` | Mengambil jadwal pelaksanaan dari project tertentu |
| `GET /api/project/all/raci` | Mengambil pemetaan matriks RACI project |
| `GET /api/project/{id}/raci` | Mengambil matriks RACI dari project tertentu |
| `GET /api/project/all/pic` | Mengambil daftar PIC seluruh project |
| `GET /api/project/{id}/pic` | Mengambil penanggung jawab (PIC) project tertentu |

---

## 3. API Anggaran Program Kerja (`GET /api/anggaran-program-kerja`)

Mengambil rekapitulasi data anggaran program kerja per unit organisasi dan tahun pelajaran.

- **URL**: `GET /api/anggaran-program-kerja`
- **Query Parameters**:
  - `id_organization` (opsional): Filter ID unit organisasi
  - `id_tahun_pelajaran` (opsional): Filter ID tahun pelajaran
- **Contoh Response**:
```json
{
  "success": true,
  "data": [
    {
      "id": 12,
      "kode_program_kerja": "PROKER-SMA-001",
      "nama_program_kerja": "Pekan Olahraga & Seni",
      "unit": "SMA",
      "total_anggaran_desain": 25000000.00,
      "total_anggaran_proposal": 24500000.00,
      "total_realisasi_lpj": 24000000.00,
      "status_approval": "DIAPPROVE_EXECUTIVE_DIRECTOR"
    }
  ]
}
```
