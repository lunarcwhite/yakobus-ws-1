# Panduan & Dokumentasi Koleksi API (API Collections Guide)
### Yakobus Workspace 1 (WS-1) — Anggaran & Program Kerja

Dokumen ini merupakan panduan terpadu mengenai seluruh berkas koleksi API (*API Collections*) dan spesifikasi OpenAPI yang berada di dalam folder `docs/api/collections/`. Berkas-berkas ini digunakan untuk pengujian endpoint via **Postman**, **Bruno**, **Insomnia**, **Swagger UI**, maupun dokumentasi interaktif **Scalar**.

---

## 1. Ringkasan Koleksi API di Folder Ini

| Nama Berkas | Format | Target Klien / Modul | Deskripsi Singkat |
|---|---|---|---|
| [`openapi_ws1.yml`](file:///d:/Gawe/Yakobus%20web%20apps/yakobus-workspace-one/docs/api/collections/openapi_ws1.yml) | **OpenAPI 3.0.3 (YAML)** | Core WS-1 / Scalar UI | Spesifikasi resmi seluruh endpoint WS-1: Webhook WS-4, Webhook WS-2, Honor, Project, Anggaran, SSO, Penjadwalan, dan Status Warna Kegiatan. |
| [`public_api_collection.json`](file:///d:/Gawe/Yakobus%20web%20apps/yakobus-workspace-one/docs/api/collections/public_api_collection.json) | **Postman Collection v2.1** | Frontend / Guest / Dashboard | Koleksi endpoint publik (tanpa login) untuk membaca master data (Status Warna, Kategori, Hari Libur, Hari Pondasi, Unit, Kelas, Status Approvals) dan jadwal aktivitas kalender. |
| [`ws_1ekskur_honor_api.json`](file:///d:/Gawe/Yakobus%20web%20apps/yakobus-workspace-one/docs/api/collections/ws_1ekskur_honor_api.json) | **Postman Collection v2.1** | Finance & Integrasi WS-2 | Endpoint konsumsi data honor pelatih, verifikasi presensi, master tarif fee & transport, dan rekapitulasi gaji bulanan. |
| [`ws2_ekskur_binpres.yml`](file:///d:/Gawe/Yakobus%20web%20apps/yakobus-workspace-one/docs/api/collections/ws2_ekskur_binpres.yml) | **OpenAPI 3.0 / Bruno (YAML)** | Integrasi WS-2 (Ekskul & Binpres) | Spesifikasi webhook sinkronisasi dua arah untuk kegiatan Ekstrakurikuler dan Bina Prestasi (Akademik & Non-Akademik). |
| [`HR Yakobus.postman_collection.json`](file:///d:/Gawe/Yakobus%20web%20apps/yakobus-workspace-one/docs/api/collections/HR%20Yakobus.postman_collection.json) | **Postman Collection v2.1** | Integrasi WS-4 (HR & Kepegawaian) | Koleksi endpoint untuk pengujian data pegawai, multi-unit cabang, penugasan MPP, dan wali kelas dari sistem HR. |
| [`Yakobus Kurikulum API.yml`](file:///d:/Gawe/Yakobus%20web%20apps/yakobus-workspace-one/docs/api/collections/Yakobus%20Kurikulum%20API.yml) | **OpenAPI 3.0 (YAML)** | Kurikulum & Akademik | Spesifikasi teknis perhitungan Jam Pelajaran (JP), Jam Istirahat, dan Penjadwalan Efektif Kelas. |

---

## 2. Panduan Import & Konfigurasi Pengujian

### A. Pengujian via Postman
1. Buka aplikasi **Postman**.
2. Klik tombol **Import** di pojok kiri atas.
3. Seret (*drag & drop*) berkas `.json` (misalnya `public_api_collection.json` atau `ws_1ekskur_honor_api.json`) atau berkas `.yml` (`openapi_ws1.yml`).
4. Buat **Environment** baru di Postman dengan variabel berikut:

| Nama Variabel | Nilai Contoh (Lokal) | Keterangan |
|---|---|---|
| `base_url` | `http://localhost:8000` | URL aplikasi Laravel WS-1 |
| `token` | `1\|abcdef123456...` | Sanctum Bearer Token (didapat dari `POST /api/login`) |
| `api_key` | `your-ws2-api-key` | API Key untuk modul WS-2 & Fee Transport |
| `ws4_client_id` | `your-ws4-client-id` | Client ID Webhook WS-4 |
| `ws4_client_secret` | `your-ws4-client-secret` | Client Secret Webhook WS-4 |

### B. Dokumentasi Interaktif Scalar (Tanpa Perlu Import)
Aplikasi WS-1 telah dilengkapi dengan antarmuka dokumentasi web interaktif berbasis **Scalar** yang langsung membaca berkas [`openapi_ws1.yml`](file:///d:/Gawe/Yakobus%20web%20apps/yakobus-workspace-one/docs/api/collections/openapi_ws1.yml):
- Buka browser dan arahkan ke: `http://localhost:8000/docs/api`
- Seluruh endpoint, skema data, contoh curl, dan fitur *Try It Out* dapat langsung digunakan secara visual.

### C. Pengujian via Bruno
1. Buka aplikasi **Bruno**.
2. Pilih **Open Collection** atau **Import Collection** ➔ pilih format **OpenAPI V3**.
3. Pilih berkas [`openapi_ws1.yml`](file:///d:/Gawe/Yakobus%20web%20apps/yakobus-workspace-one/docs/api/collections/openapi_ws1.yml) atau [`ws2_ekskur_binpres.yml`](file:///d:/Gawe/Yakobus%20web%20apps/yakobus-workspace-one/docs/api/collections/ws2_ekskur_binpres.yml).

---

## 3. Fitur Khusus: Status Warna & Toggle "Kalender Bersih"

Aplikasi menerapkan sistem pembagian status kegiatan berbasis warna (*Color Status Classification*) untuk memvisualisasikan kalender program kerja secara terstruktur dan mencegah benturan jadwal:

### A. Klasifikasi 4 Status Warna (`StatusWarnaKegiatan`)

| Status | Kode Hex | Makna & Karakteristik | Masuk Grid Utama? |
|---|---|---|---|
| 🔴 **MERAH** | `#F4CCCC` | **Blocking (Tidak Boleh Ditabrak)**: Kegiatan utama yang mengikat seluruh siswa atau guru satu unit (misal: Misa Jumat Pertama, Ujian Sekolah, Retret). Seluruh kegiatan lain wajib mengalah. | **Ya** |
| 🔵 **BIRU** | `#D9EAF7` | **Routine (Kegiatan Rutin)**: Kegiatan pembiasaan atau jadwal berkala (misal: Senam Bersama, Upacara Bendera, Rapat Rutin). | **Ya** |
| 🟡 **KUNING** | `#FFF2CC` | **Perlu Detail (Warning/Konfirmasi)**: Kegiatan kelompok/sebagian siswa yang membutuhkan kejelasan target kelas atau penyesuaian jadwal (misal: Bimbingan Klasikal, ANBK, Simulasi). | **Ya, sebagai warning** |
| ⚪ **ABU-ABU** | `#E7E6E6` | **False Conflict (Di Luar Grid Utama)**: Kegiatan yang tidak mengganggu jadwal utama (misal: penugasan individu, pendampingan khusus). Disembunyikan pada tampilan kalender bersih. | **Tidak di grid utama** |

---

### B. Endpoint Master Status Warna

#### 1. Public Endpoint (Tanpa Login)
- **URL**: `GET /api/public/status-warna`
- **Headers**: `Accept: application/json`
- **Response Contoh (200 OK)**:
```json
{
  "success": true,
  "message": "Get status warna kegiatan successfully",
  "data": [
    {
      "id": 1,
      "status": "MERAH - Blocking (Tidak Boleh Ditabrak)",
      "kode_hex": "#F4CCCC",
      "makna": "Kegiatan utama yang mengikat seluruh siswa atau guru satu unit.",
      "masuk_grid": "Ya",
      "dihitung_sebagai_hari_terdampak": "Ya",
      "contoh": "Misa Jumat Pertama, Ujian Sekolah, Retret, Field Trip, Yakobian Day Trip",
      "cara_baca": "Semua kegiatan lain wajib mengalah. Kegiatan tidak boleh dijadwalkan bersamaan."
    },
    {
      "id": 2,
      "status": "BIRU - Routine, tidak perlu detail per kelas",
      "kode_hex": "#D9EAF7",
      "makna": "Kegiatan rutin atau pembiasaan yang sudah terjadwal tetap.",
      "masuk_grid": "Ya",
      "dihitung_sebagai_hari_terdampak": "Ya",
      "contoh": "Senam Bersama, Pembiasaan Pagi, Ibadat Rutin",
      "cara_baca": "Kegiatan tetap berjalan sesuai jadwal reguler."
    },
    {
      "id": 3,
      "status": "KUNING - Perlu detail per kelas untuk pastikan tidak bentrok",
      "kode_hex": "#FFF2CC",
      "makna": "Kegiatan yang melibatkan sebagian kelas atau butuh konfirmasi ketersediaan ruang/jam.",
      "masuk_grid": "Ya, sebagai warning",
      "dihitung_sebagai_hari_terdampak": "Kondisional",
      "contoh": "Bimbingan Klasikal, Layanan BK, ANBK, Tes Diagnostik",
      "cara_baca": "Perlu diperiksa detail kelas target agar tidak tumpang tindih."
    },
    {
      "id": 4,
      "status": "ABU-ABU - False conflict, abaikan",
      "kode_hex": "#E7E6E6",
      "makna": "Kegiatan pendukung atau administratif yang tidak mengunci slot waktu belajar mengajar.",
      "masuk_grid": "Tidak di grid utama",
      "dihitung_sebagai_hari_terdampak": "Tidak",
      "contoh": "Pendampingan individual, konsultasi orang tua perorangan",
      "cara_baca": "Tidak dimasukkan dalam kalender bersih utama."
    }
  ]
}
```

#### 2. Authenticated Endpoint (Sanctum)
- **URL**: `GET /api/status-warna`
- **Headers**:
  ```http
  Accept: application/json
  Authorization: Bearer <token>
  ```

---

### C. Panduan Filter & Toggle pada Endpoint Kalender

Pada endpoint `GET /api/project-activities` atau `GET /api/public/activities`, frontend dapat menerapkan parameter query berikut untuk mewujudkan tampilan kalender dinamis (menampilkan/menyembunyikan baris warna tertentu):

| Query Parameter | Nilai Contoh | Fungsi & Perilaku |
|---|---|---|
| `masuk_grid` | `true` atau `1` | **Mode Kalender Bersih**: Hanya mengambil kegiatan berstatus `masuk_grid = 'Ya'`, otomatis menyembunyikan kegiatan Abu-Abu. |
| `id_status_warna_kegiatan` | `1` atau `1,2,3` | Filter spesifik berdasarkan ID status warna (mendukung ID tunggal, array, atau koma). |
| `status_warna` | `merah` atau `merah,biru` | Filter nama warna secara fleksibel (*case-insensitive*). |
| `show_abu_abu` | `false` | Toggle cepat untuk menyembunyikan status Abu-Abu (*False Conflict*). |
| `exclude_status_warna` | `abu-abu` | Menyembunyikan status warna tertentu dari hasil query. |

#### Contoh Skenario Permintaan dari Frontend:
1. **Mengambil Tampilan Kalender Bersih (Hanya Merah, Biru, Kuning):**
   ```http
   GET /api/project-activities?masuk_grid=true
   ```
2. **Hanya Menampilkan Kegiatan Blocking (Merah):**
   ```http
   GET /api/project-activities?status_warna=merah
   ```
3. **Menampilkan Merah dan Biru (Tanpa Kuning & Abu-Abu):**
   ```http
   GET /api/project-activities?status_warna=merah,biru
   ```

---

## 4. Struktur Objek Data Jadwal (`status_warna`)

Setiap data jadwal pada respons API menyertakan informasi warna lengkap untuk memudahkan *styling* elemen UI di frontend:

```json
{
  "id": 45,
  "nama": "Misa Jumat Pertama",
  "tanggal_mulai": "2026-09-04",
  "tanggal_selesai": "2026-09-04",
  "jam_mulai": "07:30:00",
  "jam_selesai": "08:30:00",
  "id_status_warna_kegiatan": 1,
  "status_warna": {
    "id": 1,
    "status": "MERAH - Blocking (Tidak Boleh Ditabrak)",
    "kode_hex": "#F4CCCC",
    "makna": "Kegiatan utama yang mengikat seluruh siswa atau guru satu unit.",
    "masuk_grid": "Ya"
  }
}
```

---

## 5. Mekanisme Caching

Untuk menjamin performa tinggi dan waktu respons di bawah 50ms:
- Endpoint kalender dan master status warna **telah di-cache** menggunakan `CacheStd`.
- Key cache otomatis memasukkan hash MD5 dari seluruh query parameter (`$request->all()`). Setiap variasi filter toggle dari pengguna memiliki *cache slot* mandiri.
- Invalidation cache terjadi secara instan setiap kali ada perubahan data jadwal atau program kerja melalui mekanisme versi cache otomatis.

---

## 6. Standar Status Code HTTP

| Status Code | Kondisi Pengembalian |
|---|---|
| `200 OK` | Permintaan berhasil diproses dan mengembalikan payload JSON. |
| `401 Unauthorized` | Autentikasi gagal (token Bearer Sanctum kedaluwarsa atau tidak disertakan). |
| `403 Forbidden` | Kredensial valid tetapi role pengguna tidak memiliki hak akses data unit tersebut. |
| `404 Not Found` | Data atau entitas record tidak ditemukan di database. |
| `422 Unprocessable` | Validasi parameter atau body request gagal. |
| `429 Too Many Requests` | Melebihi batas Rate Limiter (Public: 60 req/min, Auth: 10 req/min). |
| `500 Server Error` | Terjadi galat internal pada backend server. |
