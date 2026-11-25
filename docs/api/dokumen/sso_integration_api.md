# API Reference: Integrasi Single Sign-On (SSO) Portal

Dokumentasi ini menjelaskan antarmuka API WS-1 untuk berintegrasi dengan **SSO Portal Terpusat Santo Yakobus**, mencakup *manifest aplikasi*, *launching token exchange*, *account introspection*, *webhook lifecycle callback*, dan *endpoint notifikasi approval*.

---

## 1. Skema Autentikasi SSO Webhook

Setiap request callback dari SSO Portal ke endpoint `/api/sso/v1/*` diamankan menggunakan verifikasi **HMAC-SHA256**:
- **Headers Wajib**:
  - `X-SSO-Signature`: Signature hash HMAC-SHA256 dari request body menggunakan `SSO_WEBHOOK_SECRET`.
  - `X-SSO-Timestamp`: Unix timestamp saat request dikirim (maksimal selisih toleransi 300 detik).
  - `Accept`: `application/json`
  - `Content-Type`: `application/json`

---

## 2. Endpoints Integrasi SSO

### A. Manifest Aplikasi (`GET /api/sso/v1/manifest`)
Mengembalikan metadata identitas, kapabilitas, role, dan spesifikasi integrasi aplikasi WS-1 ke SSO Portal.

- **URL**: `GET /api/sso/v1/manifest`
- **Autentikasi**: Publik / Portal Introspection
- **Contoh Response**:
```json
{
  "app_code": "ws1_anggaran",
  "app_name": "Sistem Anggaran & Program Kerja",
  "version": "2.0.0",
  "auth_type": "sso_launch",
  "endpoints": {
    "launch": "/api/sso/v1/launch",
    "introspect": "/api/sso/v1/accounts/introspect",
    "link_callback": "/api/sso/v1/link-callback",
    "unlink_callback": "/api/sso/v1/unlink-callback",
    "notifications": "/api/sso/v1/notifications"
  },
  "supported_roles": [
    "SUPER_ADMIN",
    "KEPALA_UNIT",
    "PIC",
    "KEUANGAN",
    "PLH",
    "YAYASAN"
  ]
}
```

---

### B. SSO Launch & Token Exchange (`GET|POST /api/sso/v1/launch`)
Menangani redirect login otomatis saat user mengklik aplikasi WS-1 atau notifikasi dari dashboard SSO Portal.

- **URL**: `GET /api/sso/v1/launch` atau `POST /api/sso/v1/launch` (alias web: `/sso/launch`, `/sso/v1/launch`, `/launch`)
- **Query / Body Parameters**:
  - `code` (string, wajib): Single-use authorization code dari SSO Portal.
  - `redirect` / `redirect_to` / `target` (string, opsional): URL tujuan tindakan (*direct redirection*) setelah login berhasil; juga mendukung `$data['redirect_url']` dari respons exchange SSO Portal.
- **Alur Kerja**:
  1. WS-1 menukar `code` dengan detail identitas user ke SSO Portal (`SSO_PORTAL_URL/api/v1/sso/token`).
  2. Mencocokkan akun lokal pengguna di database WS-1 dan memverifikasi status penautan `ACTIVE`.
  3. Memulai session login pengguna, menyetel `active_role`, lalu mengarahkan ke path tujuan jika valid/aman (mengekstrak path untuk host WS-1 terkonfigurasi) atau fallback ke dashboard Filament (`/admin`).

---

### C. Account Introspection (`POST /api/sso/v1/accounts/introspect`)
Mengecek status ketersediaan dan status penautan akun lokal berdasarkan email atau ID karyawan.

- **URL**: `POST /api/sso/v1/accounts/introspect`
- **Request Body**:
```json
{
  "email": "user@yakobus.sch.id",
  "employee_id": "EMP-001"
}
```
- **Contoh Response**:
```json
{
  "success": true,
  "exists": true,
  "user": {
    "id": 5,
    "name": "Budi Santoso",
    "email": "user@yakobus.sch.id",
    "is_linked": true,
    "organizations": [
      {
        "id": 3,
        "name": "SMA"
      }
    ]
  }
}
```

---

### D. Webhook Lifecycle Akun SSO

#### 1. Link Callback (`POST /api/sso/v1/link-callback`)
Diterima saat akun user dihubungkan dengan identitas SSO di SSO Portal.
- **Request Body**:
```json
{
  "event": "account.linked",
  "sso_user_id": "sso-uuid-999",
  "local_user_id": 5,
  "email": "user@yakobus.sch.id"
}
```

#### 2. Unlink Callback (`POST /api/sso/v1/unlink-callback`)
Diterima saat akun diputus tautannya dari SSO Portal.

#### 3. Sync Linked Account (`POST /api/sso/v1/sync-linked-account`)
Diterima saat terjadi sinkronisasi atribut profil atau otorisasi dari SSO Portal.

---

### E. SSO Notifications API (Push ke Portal & Pull Endpoint WS-1)

WS-1 mendukung **dua mekanisme** notifikasi SSO yang selaras dengan [SSO_Notifications_API.postman_collection.json](../collections/Notifikasi-SSO/SSO_Notifications_API.postman_collection.json):

1. **Push Terjadwal ke SSO Server (`POST {SSO_PORTAL_URL}/api/integration/v1/notifications`)**:
   - Dijalankan otomatis tiap 5 menit oleh scheduler `sso:sync-notifications` (aktif bila `SSO_NOTIFICATION_PUSH_ENABLED=true`).
   - Mengirim **1 objek JSON tunggal per request** (bukan array batch) dengan header OIDC Client (`X-API-Key`, `Authorization: Bearer`, atau `X-Client-ID`) bernilai `SSO_CLIENT_TOKEN` (atau `SSO_NOTIFICATION_CLIENT_ID`).
   - Status pengiriman dan perubahan payload dilacak di tabel `sso_notification_pushes` (`PENDING`, `SENT`, `FAILED`, `RESOLVED`) dengan kenaikan `version` saat konten berubah.
2. **Pull Endpoint WS-1 (`GET /api/v1/sso/notifications`, alias `/api/sso/v1/notifications`, `/admin/api/v1/sso/notifications`)**:
   - Isi `SSO_NOTIFICATION_API_KEY` pada server WS-1 sebelum membuka akses integrasi. Kirim kunci tersebut melalui `X-API-Key`, `Authorization: Bearer`, atau `X-Client-ID`. Kunci kosong atau salah menghasilkan HTTP `401` (`UNAUTHORIZED_CLIENT`) jika kunci server dikonfigurasi.
   - `user_id` opsional menerima bilangan bulat positif ID pengguna lokal WS-1 (nilai tidak valid ditolak HTTP `422` `VALIDATION_ERROR`).
   - HTTP `200` mengembalikan array JSON dengan struktur item identik payload push (`notification_type`: `approval` / `task` / `info` / `warning`, `content.title` & `content.summary`, `recipient.employee_id`, `action` opsional):

```json
[
  {
    "external_id": "NOTIF-WS1-LPJ-17-42",
    "application_code": "WS1",
    "notification_type": "approval",
    "recipient": {
      "sso_subject": "subject-42",
      "employee_id": "EMP-42",
      "local_user_id": "42",
      "role_code": "KEUANGAN",
      "role_label": "Staf Keuangan",
      "unit_scope": "SMP"
    },
    "content": {
      "title": "Laporan Pertanggungjawaban (LPJ) 'LDKS SMP' menunggu persetujuan",
      "summary": "Pengajuan LPJ kegiatan 'LDKS SMP' unit SMP membutuhkan review dan persetujuan dari Staf Keuangan."
    },
    "schedule": {
      "due_at": null
    },
    "action": {
      "label": "Tinjau",
      "url": "https://ws1.example.com/admin/approval-lpj"
    }
  }
]
```
