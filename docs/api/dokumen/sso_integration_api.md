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
Menangani redirect login otomatis saat user mengklik aplikasi WS-1 dari dashboard SSO Portal.

- **URL**: `GET /api/sso/v1/launch` atau `POST /api/sso/v1/launch`
- **Query / Body Parameters**:
  - `code` (string, wajib): Single-use authorization code dari SSO Portal.
- **Alur Kerja**:
  1. WS-1 menukar `code` dengan detail identitas user ke SSO Portal (`SSO_PORTAL_URL/api/v1/sso/token`).
  2. Mencocokkan akun lokal pengguna di database WS-1.
  3. Memulai session login pengguna dan mengarahkan ke dashboard Filament (`/admin`).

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

### E. SSO Notifications API (`GET /api/v1/sso/notifications`)

Sistem lain dapat mengambil daftar tugas persetujuan aktif WS-1 dari backend.
Manifest SSO mengumumkan `/api/v1/sso/notifications`. Alias `/api/sso/v1/notifications` memberikan respons yang sama.

- Isi `SSO_NOTIFICATION_API_KEY` pada server WS-1 sebelum membuka akses integrasi. Kirim kunci tersebut melalui `X-API-Key` atau `Authorization: Bearer`. Kunci kosong atau salah menghasilkan HTTP `401` jika kunci server dikonfigurasi. Jika konfigurasi server kosong, pemeriksaan kunci dilewati.
- `user_id` menerima ID pengguna lokal WS-1. Tanpa parameter ini, hasil mencakup semua penerima yang memenuhi kriteria.
- HTTP `200` mengembalikan array JSON. Gunakan panjang array untuk menghitung tugas. Jika tidak ada tugas, responsnya `[]`.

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
      "title": "Laporan Pertanggungjawaban (LPJ) 'LDKS SMP' menunggu persetujuan"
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
