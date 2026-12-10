# API Reference: Honor, Transport & Rate Pelatih (WS-1 -> WS-2)

Dokumentasi ini menjelaskan antarmuka API yang disediakan oleh **WS-1** untuk dikonsumsi oleh **WS-2 (Ekskul & Bina Prestasi)** guna mengambil rincian honor pelatih yang telah disetujui oleh Finance (`DIAPPROVE_FINANCE`), master tarif fee kegiatan, dan tarif transport standar harian pelatih.

---

## 1. Skema Autentikasi

Seluruh endpoint di bawah ini diproteksi menggunakan **API Key**:
- **Header**: `X-API-Key: <WS2_API_KEY>`
- **Header Standar**: `Accept: application/json`

---

## 2. Ringkasan Matriks Endpoint

| Modul | Detail Honor Terverifikasi | Rekap Gaji Bulanan | Master Tarif / Rates |
|---|---|---|---|
| **Global (Lintas Modul)** | - | - | `GET /api/public/transport` |
| **Ekstrakurikuler** | `GET /api/public/ekskur/honor-pelatih` | `GET /api/public/ekskur/gaji` | `GET /api/public/ekskur/rates` |
| **Bina Prestasi Akademik** | `GET /api/public/bina-prestasi-akademik/honor-pelatih` | `GET /api/public/bina-prestasi-akademik/gaji` | `GET /api/public/bina-prestasi-akademik/rates` |
| **Bina Prestasi Non-Akademik** | `GET /api/public/bina-prestasi-non-akademik/honor-pelatih` | `GET /api/public/bina-prestasi-non-akademik/gaji` | `GET /api/public/bina-prestasi-non-akademik/rates` |
| **Pendalaman Materi** | `GET /api/public/pendalaman-materi/honor-pelatih` | `GET /api/public/pendalaman-materi/gaji` | `GET /api/public/pendalaman-materi/rates` |
| **Bimbingan Khusus** | `GET /api/public/bimbingan-khusus/honor-pelatih` | `GET /api/public/bimbingan-khusus/gaji` | `GET /api/public/bimbingan-khusus/rates` |

---

## 3. Detail Endpoint & Parameter

### A. Tarif Transport Standar Harian Pelatih (`/api/public/transport`)
Mengambil besaran tarif biaya transport standar harian pelatih yang berlaku di WS-1.

- **URL**: `GET /api/public/transport` (atau `/api/public/ekskur/transport`)
- **Query Parameter**: Tidak ada
- **Contoh Response**:
```json
{
  "success": true,
  "data": {
    "transport_fee": 50000,
    "formatted": "Rp 50.000",
    "currency": "IDR",
    "updated_at": "2026-08-20T10:00:00+07:00"
  }
}
```

---

### B. Master Tarif / Rates Kegiatan

Kelima endpoint rates mengembalikan `fee` dari fee per pertemuan dan `fee_alternate` dari fee alternate. Keduanya berupa angka Rupiah. Field baru tidak mengubah perhitungan honor.

#### 1. Tarif Ekstrakurikuler (`/api/public/ekskur/rates`)
- **URL**: `GET /api/public/ekskur/rates`
- **Query Parameters**:
  - `ekskul_id` (opsional): Filter ID ekskul spesifik.
- **Contoh Response**:
```json
{
  "success": true,
  "data": [
    {
      "ekskul_id": "ekskul-uuid-1",
      "ekskul_name": "Basket",
      "unit": "SMA",
      "fee": 150000,
      "fee_alternate": 75000
    }
  ]
}
```

#### 2. Tarif Bina Prestasi Akademik (`/api/public/bina-prestasi-akademik/rates`)
- **URL**: `GET /api/public/bina-prestasi-akademik/rates`
- **Query Parameters**: `bp_id` (opsional), `unit_id` (opsional)

#### 3. Tarif Bina Prestasi Non-Akademik (`/api/public/bina-prestasi-non-akademik/rates`)
- **URL**: `GET /api/public/bina-prestasi-non-akademik/rates`
- **Query Parameters**: `bpn_id` (opsional), `unit_id` (opsional)

#### 4. Tarif Pendalaman Materi (`/api/public/pendalaman-materi/rates`)
- **URL**: `GET /api/public/pendalaman-materi/rates`
- **Query Parameters**: `pm_id` (opsional), `unit_id` (opsional)

#### 5. Tarif Bimbingan Khusus (`/api/public/bimbingan-khusus/rates`)
- **URL**: `GET /api/public/bimbingan-khusus/rates`
- **Query Parameters**: `id` (opsional, integer positif; ID master lokal), `id_organization` (opsional, integer positif; ID organisasi lokal). Kedua filter digabungkan jika diberikan.
- **Contoh Response**:
```json
{
  "success": true,
  "data": [{
    "id": 1,
    "id_organization": 3,
    "unit": "SMA",
    "nama_kegiatan": "Bimbingan Matematika",
    "fee": 150000,
    "fee_alternate": 75000,
    "is_active": true
  }]
}
```

ID tersebut adalah ID lokal WS-1, bukan ID kegiatan atau unit WS-2. Endpoint memakai cache berversi (parameter `refresh=1` menaikkan versi cache; perubahan master fee otomatis menaikkan versi yang sama). Parameter yang tidak valid menghasilkan HTTP 422.

---

### C. Detail Honor Pelatih Terverifikasi Finance

Endpoint ini mengembalikan daftar rincian honor pertemuan pelatih yang **hanya berstatus disetujui Finance (`DIAPPROVE_FINANCE`)**.

#### 1. Honor Ekskul (`/api/public/ekskur/honor-pelatih`)
- **URL**: `GET /api/public/ekskur/honor-pelatih`
- **Query Parameters**:
  - `bulan` (int, opsional): Bulan pelaksanaan (1 - 12)
  - `tahun` (int, opsional): Tahun pelaksanaan (contoh: 2026)
  - `ekskul_id` (string, opsional): ID ekskul
  - `pelatih_id` (string, opsional): ID pelatih
  - `monitoring_ids` (array/string, opsional): Kumpulan ID pertemuan
  - `unit_id` (int, opsional): ID unit organisasi
- **Contoh Response**:
```json
{
  "success": true,
  "data": [
    {
      "monitoring_id": "mon-uuid-001",
      "tanggal_pertemuan": "2026-08-10",
      "jam_mulai": "10:00:00",
      "jam_selesai": "11:30:00",
      "waktu_pertemuan": "10:00 - 11:30",
      "pelatih": {
        "id": "PEL-001",
        "nama": "BUDI SANTOSO",
        "employee_id": 105
      },
      "kegiatan": {
        "id": "ekskul-uuid-1",
        "nama": "Basket",
        "unit": "SMA",
        "id_organization": 3
      },
      "nominal_honor": 150000,
      "nominal_transport": 50000,
      "total_diterima": 200000,
      "status_approval": "DIAPPROVE_FINANCE",
      "approved_at": "2026-08-15 14:30:00"
    }
  ],
  "summary": {
    "total_pertemuan": 1,
    "total_honor": 150000,
    "total_transport": 50000,
    "grand_total": 200000
  }
}
```

#### 2. Honor Bina Prestasi Akademik (`/api/public/bina-prestasi-akademik/honor-pelatih`)
- **URL**: `GET /api/public/bina-prestasi-akademik/honor-pelatih`
- **Query Parameters**:
  - `bulan` (int, opsional): Bulan pelaksanaan (1 - 12)
  - `tahun` (int, opsional): Tahun pelaksanaan (contoh: 2026)
  - `bp_id` (string, opsional): ID kegiatan Bina Prestasi Akademik
  - `bp_kelas_id` (string, opsional): ID kelas Bina Prestasi Akademik
  - `pelatih_id` (string, opsional): ID pelatih
  - `monitoring_ids` (array/string, opsional): Kumpulan ID pertemuan
  - `unit_id` (int, opsional): ID unit organisasi
- **Contoh Response**:
```json
{
  "success": true,
  "data": [
    {
      "monitoring_id": "mon-bp-uuid-001",
      "bp_id": "bp-uuid-1",
      "bp_kelas_id": "bpk-uuid-1",
      "unit_id": 3,
      "unit": "SMA",
      "pelatih_id": "PEL-001",
      "id_employee": 105,
      "nama_pelatih": "BUDI SANTOSO",
      "nama_kegiatan": "Olimpiade Matematika",
      "nama_kelas": "Kelas Persiapan OSN",
      "tanggal_pertemuan": "2026-08-10",
      "bulan": 8,
      "tahun": 2026,
      "status_approval": "DIAPPROVE_FINANCE",
      "approved_at": "2026-08-15 14:30:00",
      "approved_kepala_unit_at": "2026-08-14 10:00:00",
      "tanggal_dibayarkan": "2026-08-25",
      "jam_mulai": "13:00:00",
      "jam_selesai": "15:00:00",
      "waktu_pertemuan": "13:00 - 15:00",
      "nominal_honor": 200000,
      "nominal_transport": 50000,
      "total_diterima": 250000
    }
  ],
  "summary": {
    "total_records": 1,
    "total_honor": 200000,
    "total_transport": 50000,
    "total_diterima": 250000
  }
}
```

#### 3. Honor Bina Prestasi Non-Akademik (`/api/public/bina-prestasi-non-akademik/honor-pelatih`)
- **URL**: `GET /api/public/bina-prestasi-non-akademik/honor-pelatih`
- **Query Parameters**:
  - `bulan` (int, opsional): Bulan pelaksanaan (1 - 12)
  - `tahun` (int, opsional): Tahun pelaksanaan (contoh: 2026)
  - `bpn_id` (string, opsional): ID kegiatan Bina Prestasi Non-Akademik
  - `bpn_kelas_id` (string, opsional): ID kelas Bina Prestasi Non-Akademik
  - `pelatih_id` (string, opsional): ID pelatih
  - `monitoring_ids` (array/string, opsional): Kumpulan ID pertemuan
  - `unit_id` (int, opsional): ID unit organisasi
- **Contoh Response**:
```json
{
  "success": true,
  "data": [
    {
      "monitoring_id": "mon-bpn-uuid-001",
      "bpn_id": "bpn-uuid-1",
      "bpn_kelas_id": "bpnk-uuid-1",
      "unit_id": 2,
      "unit": "SMP",
      "pelatih_id": "PEL-002",
      "id_employee": 210,
      "nama_pelatih": "SITI RAHAYU",
      "nama_kegiatan": "Paduan Suara Kompetisi",
      "nama_kelas": "Kelas Lomba Nasional",
      "tanggal_pertemuan": "2026-08-12",
      "bulan": 8,
      "tahun": 2026,
      "status_approval": "DIAPPROVE_FINANCE",
      "approved_at": "2026-08-16 09:15:00",
      "approved_kepala_unit_at": "2026-08-15 11:30:00",
      "tanggal_dibayarkan": "2026-08-25",
      "jam_mulai": "14:00:00",
      "jam_selesai": "16:30:00",
      "waktu_pertemuan": "14:00 - 16:30",
      "nominal_honor": 175000,
      "nominal_transport": 50000,
      "total_diterima": 225000
    }
  ],
  "summary": {
    "total_records": 1,
    "total_honor": 175000,
    "total_transport": 50000,
    "total_diterima": 225000
  }
}
```

#### 4. Honor Guru Pendalaman Materi (`/api/public/pendalaman-materi/honor-pelatih` / `/honor-guru`)
- **URL**: `GET /api/public/pendalaman-materi/honor-pelatih` (alias: `/api/public/pendalaman-materi/honor-guru`)
- **Query Parameters**:
  - `bulan` (int, opsional): Bulan pelaksanaan (1 - 12)
  - `tahun` (int, opsional): Tahun pelaksanaan (contoh: 2026)
  - `pm_id` (string, opsional): ID kegiatan Pendalaman Materi
  - `pm_kelas_id` (string, opsional): ID kelas Pendalaman Materi
  - `guru_id` / `pelatih_id` (string, opsional): ID guru/pelatih
  - `monitoring_ids` (array/string, opsional): Kumpulan ID pertemuan
  - `unit_id` (int, opsional): ID unit organisasi
- **Catatan**: Response memiliki field alias `guru_id` (sama dengan `pelatih_id`) dan `nama_guru` (sama dengan `nama_pelatih`) untuk kompatibilitas penamaan modul Pendalaman Materi.
- **Contoh Response**:
```json
{
  "success": true,
  "data": [
    {
      "monitoring_id": "mon-pm-uuid-001",
      "pm_id": "pm-uuid-1",
      "pm_kelas_id": "pmk-uuid-1",
      "unit_id": 3,
      "unit": "SMA",
      "pelatih_id": "GRU-001",
      "guru_id": "GRU-001",
      "id_employee": 320,
      "nama_pelatih": "AHMAD FAUZI",
      "nama_guru": "AHMAD FAUZI",
      "nama_kegiatan": "Pendalaman Matematika IPA",
      "nama_kelas": "Kelas XII IPA 1",
      "tanggal_pertemuan": "2026-08-11",
      "bulan": 8,
      "tahun": 2026,
      "status_approval": "DIAPPROVE_FINANCE",
      "approved_at": "2026-08-17 08:45:00",
      "approved_kepala_unit_at": "2026-08-16 14:20:00",
      "tanggal_dibayarkan": "2026-08-25",
      "jam_mulai": "07:30:00",
      "jam_selesai": "09:00:00",
      "waktu_pertemuan": "07:30 - 09:00",
      "nominal_honor": 125000,
      "nominal_transport": 50000,
      "total_diterima": 175000
    }
  ],
  "summary": {
    "total_records": 1,
    "total_honor": 125000,
    "total_transport": 50000,
    "total_diterima": 175000
  }
}
```

#### 5. Honor Guru Bimbingan Khusus (`/api/public/bimbingan-khusus/honor-pelatih` / `/honor-guru`)
- **URL**: `GET /api/public/bimbingan-khusus/honor-pelatih` (alias: `/api/public/bimbingan-khusus/honor-guru`)
- **Query Parameters**:
  - `bulan` (int, opsional): Bulan pelaksanaan (1 - 12)
  - `tahun` (int, opsional): Tahun pelaksanaan (contoh: 2026)
  - `binsus_id` (string, opsional): ID kegiatan Bimbingan Khusus
  - `binsus_kelas_id` (string, opsional): ID kelas Bimbingan Khusus
  - `guru_id` / `pelatih_id` (string, opsional): ID guru/pelatih
  - `id_employee` (int, opsional): ID pegawai internal
  - `monitoring_ids` (array/string, opsional): Kumpulan ID pertemuan
  - `unit_id` / `unit_api_id` (string, opsional): ID unit pada WS-2
  - `refresh` (boolean, opsional): Menaikkan versi cache honor Bimbingan Khusus
- **Catatan**: Response hanya memuat record berstatus `DIAPPROVE_FINANCE`, memiliki field alias `guru_id` (sama dengan `pelatih_id`) dan `nama_guru` (sama dengan `nama_pelatih`). Endpoint gaji: `GET /api/public/bimbingan-khusus/gaji` dengan parameter yang sama, mengelompokkan per pelatih, bulan, tahun, `binsus_id`, dan unit.
- **Contoh Response**:
```json
{
  "success": true,
  "data": [
    {
      "monitoring_id": "mon-binsus-uuid-001",
      "binsus_id": "binsus-uuid-1",
      "binsus_kelas_id": "bk-uuid-1",
      "unit_id": "unit-sma",
      "unit": "SMA",
      "pelatih_id": "GRU-001",
      "guru_id": "GRU-001",
      "id_employee": 320,
      "nama_pelatih": "AHMAD FAUZI",
      "nama_guru": "AHMAD FAUZI",
      "nama_kegiatan": "Bimbingan Matematika",
      "nama_kelas": "Kelas XII IPA 1",
      "tanggal_pertemuan": "2026-08-11",
      "bulan": 8,
      "tahun": 2026,
      "status_approval": "DIAPPROVE_FINANCE",
      "nominal_honor": 125000,
      "nominal_transport": 50000,
      "total_diterima": 175000
    }
  ],
  "summary": {
    "total_records": 1,
    "total_honor": 125000,
    "total_transport": 50000,
    "total_diterima": 175000
  }
}
```

---

### D. Rekapitulasi Gaji Bulanan Pelatih (`/gaji`)

Endpoint rekapitulasi mengelompokkan akumulasi honor dan transport per individu pelatih dalam satu periode bulan/tahun.

- **URL**:
  - `GET /api/public/ekskur/gaji`
  - `GET /api/public/bina-prestasi-akademik/gaji`
  - `GET /api/public/bina-prestasi-non-akademik/gaji`
  - `GET /api/public/pendalaman-materi/gaji`
  - `GET /api/public/bimbingan-khusus/gaji`
- **Query Parameters**:
  - `bulan` (int, wajib/default bulan aktif)
  - `tahun` (int, wajib/default tahun aktif)
  - `pelatih_id` (opsional)
  - `unit_id` (opsional)

- **Contoh Response**:
```json
{
  "success": true,
  "periode": {
    "bulan": 8,
    "tahun": 2026
  },
  "data": [
    {
      "pelatih_id": "PEL-001",
      "nama_pelatih": "BUDI SANTOSO",
      "total_pertemuan": 4,
      "total_fee": 600000,
      "total_transport": 200000,
      "total_gaji": 800000,
      "detail_kegiatan": [
        {
          "kegiatan": "Basket",
          "unit": "SMA",
          "pertemuan_count": 4,
          "subtotal": 800000
        }
      ]
    }
  ]
}
```

---

## 4. Aturan Bisnis Penghitungan Transport Lintas Modul
1. **Maksimal 1x Transport per Hari**: Jika pelatih mengajar di beberapa kegiatan atau unit pada tanggal kalender yang sama, biaya transport hanya dihitung satu kali (1x) pada pertemuan unit prioritas/pertama.
2. **Kesesuaian Status**: Hanya pertemuan yang telah berstatus `DIAPPROVE_FINANCE` yang diikutsertakan dalam kalkulasi gaji/honor yang dikembalikan ke API.
