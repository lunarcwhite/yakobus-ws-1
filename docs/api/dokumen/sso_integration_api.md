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

### E. SSO Notifications API (`GET /api/sso/v1/notifications`)
Mengembalikan ringkasan tugas approval yang menunggu tindakan (*pending tasks*) dari pengguna tertentu untuk ditampilkan pada widget lonceng notifikasi di SSO Portal.

- **URL**: `GET /api/sso/v1/notifications` (atau `/api/v1/sso/notifications`)
- **Headers**: `X-API-Key: <SSO_API_KEY>`
- **Query Parameters**:
  - `user_id` (int, opsional): Filter ID user tertentu
  - `email` (string, opsional): Filter email user
- **Contoh Response**:
```json
{
  "success": true,
  "data": {
    "pending_count": 3,
    "notifications": [
      {
        "id": "notif-001",
        "title": "Approval Proposal Kegiatan",
        "message": "Proposal 'Pentas Seni SMA' memerlukan persetujuan Kepala Unit.",
        "category": "APPROVAL_PROPOSAL",
        "url": "https://ws1.domain.com/admin/proposal-kegiatans/12/edit",
        "created_at": "2026-08-21T08:30:00+07:00"
      },
      {
        "id": "notif-002",
        "title": "Approval Pencairan Anggaran",
        "message": "Pengajuan pencairan 'Lomba OSN' menunggu verifikasi Finance.",
        "category": "APPROVAL_PENCAIRAN",
        "url": "https://ws1.domain.com/admin/pencairan-anggarans/8",
        "created_at": "2026-08-21T10:15:00+07:00"
      }
    ]
  }
}
```
