# Dokumentasi API - Yakobus Workspace 1 (Anggaran & Proker)

Dokumentasi ini merupakan panduan terpadu dan referensi teknis seluruh antarmuka Application Programming Interface (API) yang disediakan oleh **Yakobus Workspace 1 (WS-1)**.

---

## 1. Arsitektur & Skema Autentikasi

Aplikasi WS-1 menyediakan beberapa kelompok API dengan mekanisme autentikasi dan otorisasi yang berbeda sesuai kebutuhan integrasi:

| Kategori API | Middleware / Mekanisme | Header Wajib | Deskripsi |
|---|---|---|---|
| **Webhook Sync WS-4** | `VerifyWs4ApiKey` | `X-YKBS-CLIENT-ID`<br/>`X-YKBS-CLIENT-SECRET` | Digunakan oleh WS-4 (HR) untuk mentrigger sinkronisasi data instan saat ada operasi CRUD |
| **Webhook Sync WS-2** | `VerifyWs2ApiKey` | `X-API-Key` | Digunakan oleh WS-2 (Ekskul & Binpres) untuk mentrigger sinkronisasi data instan |
| **Honor & Master Fee WS-2** | `VerifyWs2ApiKey` / Key Validation | `X-API-Key` | Digunakan oleh WS-2 untuk membaca master tarif, honor pelatih, dan rekap gaji |
| **SSO & Launch Portal** | HMAC-SHA256 Signature / Token | `X-SSO-Signature`<br/>`X-SSO-Timestamp` / `X-API-Key` | Digunakan oleh SSO Portal untuk manifest, account linking, dan notifikasi |
| **Penjadwalan & User** | Laravel Sanctum | `Authorization: Bearer <token>` | Digunakan untuk sesi interaktif modul Penjadwalan Pembelajaran |
| **Public / Master View** | Public (Guest / Read-only) | `Accept: application/json` | Digunakan untuk membaca metadata umum (status approval, kalender libur, tahun pelajaran) |

---

## 2. Standar Format Request & Response

### A. Headers Standar
Setiap request ke API WS-1 wajib menyertakan header HTTP berikut:
```http
Accept: application/json
Content-Type: application/json
```

### B. Struktur Response Sukses (200 / 201)
```json
{
  "success": true,
  "message": "Deskripsi hasil operasi",
  "data": {},
  "timestamp": "2026-08-21T16:00:00+07:00"
}
```

### C. Struktur Response Validasi Gagal (422 Unprocessable Entity)
```json
{
  "success": false,
  "message": "Entity atau parameter tidak valid.",
  "errors": {
    "field_name": [
      "Pesan error validasi spesifik"
    ]
  }
}
```

### D. Struktur Response Autentikasi Gagal (401 Unauthorized)
```json
{
  "success": false,
  "message": "Unauthorized"
}
```

### E. Struktur Response Server Error (500 Internal Server Error)
```json
{
  "success": false,
  "message": "Terjadi kesalahan pada server.",
  "error": "Detail pesan error teknis (saat APP_DEBUG=true)"
}
```

---

## 3. Daftar Modul API & Dokumentasi Detail

Silakan merujuk ke dokumen spesifik untuk rincian parameter, endpoint, contoh request, dan skema JSON response:

0. 📜 **[Spesifikasi OpenAPI 3.0 (YAML)](file:///d:/Gawe/Yakobus%20web%20apps/yakobus-workspace-one/docs/api/openapi_ws1.yml)**
   - Format standar OpenAPI / Swagger 3.0.3 YAML yang dapat langsung diimpor ke **Postman**, **Bruno**, **Swagger UI**, **Insomnia**, atau **ApiDog**.

1. 🔄 **[Dokumentasi Webhook Sync Data (WS-2 & WS-4)](file:///d:/Gawe/Yakobus%20web%20apps/yakobus-workspace-one/docs/api/webhook_sync_api.md)**
   - Trigger sinkronisasi otomatis dari WS-4 (Pegawai, Cabang, Wali Kelas, MPP, Ekskul WS4).
   - Trigger sinkronisasi otomatis dari WS-2 (Master Ekskul, Master Binpres Akademik/Non-Akademik, Laporan Kehadiran/Honor).

2. 💰 **[Dokumentasi API Honor, Transport & Rate Pelatih (WS-2)](file:///d:/Gawe/Yakobus%20web%20apps/yakobus-workspace-one/docs/api/honor_ekskur_binpres_api.md)**
   - API pengambilan honor pelatih per pertemuan terverifikasi Finance.
   - API rekapitulasi gaji bulanan pelatih.
   - API master fee dan tarif biaya transport harian pelatih.

3. 📊 **[Dokumentasi API Project, Master Data & Anggaran Program Kerja](file:///d:/Gawe/Yakobus%20web%20apps/yakobus-workspace-one/docs/api/project_anggaran_api.md)**
   - Endpoint Tahun Pelajaran, Unit Organisasi, Status Approvals.
   - API detail project, jadwal pelaksanaan, fase, RACI, PIC, dan anggaran program kerja.

4. 🔐 **[Dokumentasi API Integrasi Single Sign-On (SSO)](file:///d:/Gawe/Yakobus%20web%20apps/yakobus-workspace-one/docs/api/sso_integration_api.md)**
   - Manifest metadata aplikasi WS-1.
   - Launch & Account Introspection.
   - Webhook Callback Linking/Unlinking akun SSO.
   - Endpoint Notifikasi Approval & Tugas SSO.

5. 📦 **[Koleksi API & Tooling (`docs/api/collections/`)](file:///d:/Gawe/Yakobus%20web%20apps/yakobus-workspace-one/docs/api/collections/README.md)**
   - `README.md`: Panduan lengkap import, konfigurasi environment, dan filter status warna.
   - `openapi_ws1.yml`: Spesifikasi resmi OpenAPI 3.0 WS-1 (dipakai juga oleh Scalar UI).
   - `public_api_collection.json`: Postman Collection API Publik, Kalender & Status Warna.
   - `ws_1ekskur_honor_api.json`: Postman Collection API Honor & Presensi WS-1.
   - `ws2_ekskur_binpres.yml`: Bruno OpenCollection untuk WS-2.
   - `HR Yakobus.postman_collection.json`: Postman Collection integrasi data HR (WS-4).
   - `Yakobus Kurikulum API.yml`: OpenAPI spesifikasi Kurikulum & Penjadwalan.

---

## 4. Konfigurasi Environment (`.env`)

Pastikan konfigurasi kunci integrasi berikut telah terpasang di file `.env` WS-1:

```env
# Integrasi Webhook & API WS-4 (HR/Kepegawaian)
WS4_URL=https://hr.domain.com/api
WS4_CLIENT_ID=your-ws4-client-id
WS4_CLIENT_SECRET=your-ws4-client-secret

# Integrasi Webhook & API WS-2 (Ekskul & Binpres)
WS2_URL=https://ekskur.domain.com/api
API_KEY_WS_2=your-ws2-api-key

# Integrasi SSO Portal
SSO_PORTAL_URL=https://sso.domain.com
SSO_CLIENT_ID=ws1_app
SSO_CLIENT_SECRET=your-sso-secret
SSO_WEBHOOK_SECRET=your-sso-webhook-hmac-secret
```
