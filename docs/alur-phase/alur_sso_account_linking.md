# Alur SSO Account Linking & Launch (WS1 ↔ Portal SSO)

> Dokumen ini adalah *single source of truth* untuk proses bisnis integrasi SSO pada WS1.
> Referensi teknis lengkap: `docs/sso/analisis-kesesuaian-ws1-dengan-client-demo.md` dan `docs/sso/panduan-integrasi-aplikasi-dengan-sso.md`.

---

## 1. Konteks & Prinsip Bisnis

WS1 terintegrasi dengan **Portal SSO Terpusat** (`sso-server-yakobus/portal`) agar pengguna dapat:

- **Satu identitas untuk semua aplikasi** — login sekali di Portal, luncurkan WS1 tanpa password ulangan.
- **Penautan akun yang dikendalikan dua arah** — akun lokal WS1 dihubungkan ke identitas Portal melalui persetujuan eksplisit pengguna.
- **Sinkronisasi status** — pemutusan tautan di Portal otomatis tercermin di WS1 (dan sebaliknya tidak diizinkan; unlink selalu dari Portal).

Prinsip keamanan yang diterapkan:

| Prinsip | Implementasi |
|---|---|
| Server-to-server auth | Bearer `client_id:secret` raw (integration API) + `X-Client-Token = oidc_client_id` (exchange) |
| Anti-replay callback | HMAC SHA-256 `t=...,v1=...`, toleransi 300 detik |
| Idempotency | Tabel `sso_callback_events` keyed `event_id`; header `Idempotency-Key` saat link request |
| Single-use code | `sso_code_*` kedaluwarsa 3 menit, ditandai `used_at`+`revoked_at` saat ditukar |
| Least privilege launch | Hanya user lokal yang ada + linked account berstatus `ACTIVE` boleh auto-login |

---

## 2. Diagram Alur (Mermaid)

### 2.1 Flow A — WS-Initiated Account Linking

```mermaid
sequenceDiagram
    actor U as Pengguna
    participant W as WS1
    participant P as Portal SSO

    U->>W: Klik "Kaitkan Akun dengan SSO" (halaman Akun SSO)
    W->>W: Cek isConfigured() — tombol disembunyikan bila .env belum lengkap
    W->>P: POST /api/integration/v1/link-requests<br/>(Bearer id:secret, Idempotency-Key, payload local_account)
    P-->>W: data.authorization_url
    W-->>U: Redirect ke Portal (halaman konfirmasi)
    U->>P: Konfirmasi penautan
    P--)W: POST /api/sso/v1/link-callback (HMAC signed, ACCOUNT_LINKED)
    W->>W: Verifikasi HMAC → idempotency → upsert sso_linked_accounts ACTIVE
    W-->>P: 200 OK
```

### 2.2 Flow B — Callback Event Lain

```mermaid
flowchart LR
    P[Portal SSO] -->|ACCOUNT_UNLINKED| W1[unlink-callback<br/>status→UNLINKED]
    P -->|ACCOUNT_SYNCED| W2[sync-linked-account<br/>update nama/email]
    P -->|payload akun tak dikenal| W3[HTTP 404<br/>retry portal berhenti wajar]
```

Semua callback: verifikasi HMAC → cek idempotency (`SsoCallbackEvent`) → transaksi DB → status PROCESSED/FAILED.

### 2.3 Flow C — Launch dari Portal ke WS1

```mermaid
sequenceDiagram
    actor U as Pengguna
    participant P as Portal SSO
    participant W as WS1

    U->>P: Klik "Luncurkan" pada aplikasi WS1
    P->>P: Generate code sso_code_* (sekali pakai, 3 menit)
    P-->>U: Redirect {WS1}/sso/launch?code=...
    W->>P: POST /api/v1/sso/exchange-code (X-Client-Token)
    P-->>W: data{local_user_id, roles, application_code, ...}
    W->>W: Validasi application_code == WS1
    W->>W: User::find(local_user_id)? — tolak bila absen
    W->>W: Linked account ACTIVE? — tolak bila UNLINKED/SUSPENDED/REVOKED
    W->>W: Upsert linked account + Auth::login + session()->regenerate()
    W->>W: Set active_role (default mode ALL via SSO_FORCE_ALL_ROLE_ON_LAUNCH=true)
    W->>W: Kirim Filament Toast Notification (Login SSO Berhasil, durasi 6 detik)
    W-->>U: Redirect ke target URL (?redirect / redirect_to / target / data.redirect_url) atau /admin
```

### 2.4 UI Halaman Akun SSO

```mermaid
flowchart TD
    M[Menu avatar → Akun SSO] --> PG[/admin/akun-sso read-only/]
    PG --> Q{Konfigurasi .env lengkap?}
    Q -->|Tidak| BN[Banner 'belum dikonfigurasi' — tombol disembunyikan]
    Q -->|Ya| ST{Status linked account?}
    ST -->|ACTIVE| AC[Badge Aktif + identitas SSO + tanggal]
    ST -->|belum ada| BT[Badge Belum Tertaut + tombol Kaitkan]
    ST -->|riwayat UNLINKED| WR[Banner riwayat pemutusan]
    PG -.->|error bag sso dari initiateLink gagal| ER[Banner error + notifikasi danger]
```

### 2.5 Flow D — Notifikasi SSO Terpusat (Push & Pull)

```mermaid
flowchart TD
    S["Scheduler tiap 5 menit / php artisan sso:sync-notifications"] --> F{SSO_NOTIFICATION_PUSH_ENABLED?}
    F -- false --> X[Skip tanpa HTTP request]
    F -- true --> C["SsoNotificationService::getActiveNotifications() (8 modul lifecycle)"]
    C --> D["SsoNotificationPushService::sync() bandingkan payload_hash dgn sso_notification_pushes"]
    D -->|Baru / Berubah / Gagal| J["PushSsoNotificationJob -> POST /api/integration/v1/notifications (1 objek JSON, X-API-Key/Bearer/X-Client-ID = SSO_CLIENT_TOKEN)"]
    D -->|Hash sama & SENT| K[Skip idempoten]
    D -->|Hilang dr aktif| R[Tandai RESOLVED di lokal]
    J -->|2xx| OK[Status SENT, simpan last_response]
    J -->|4xx/5xx| ERR[Status FAILED, retry jika 429/5xx]
```

---

## 3. Formula & Helper

Tidak ada kalkulasi bisnis numerik pada modul ini. Helper penting:

- `SsoPortalClient::isConfigured(): bool` — gate render tombol linking (cek `portal_url`, `integration_client_id`, `integration_client_secret`).
- `SsoPortalClient::getIntegrationToken()` — token mentah `id:secret` (**tanpa** base64; kontrak portal mem-parse karakter `:`).
- `SsoPortalClient::pushNotification(array $payload)` — mengirim 1 objek JSON notifikasi tunggal ke Portal SSO menggunakan `SSO_CLIENT_TOKEN` / `SSO_NOTIFICATION_CLIENT_ID` via header terkonfigurasi (`X-API-Key`, `Authorization: Bearer`, atau `X-Client-ID`); menolak batch array dan payload tanpa `notification_type` / identifier `recipient`.
- `SsoCallbackController::verifySignature()` — HMAC `hash_hmac('sha256', "{t}.{body}", secret)` vs header `X-Portal-Signature`.
- Guard launch (`SsoLaunchController::launch()`) — urutan wajib: validasi app_code → cari user → **cek status ACTIVE sebelum upsert** (agar status UNLINKED tidak "hidup kembali") → login → `resolveRedirectResponse()` membaca `redirect`/`redirect_to`/`target`/`data['redirect_url']` dengan validasi host aman (ekstrak path untuk host lokal/aplikasi, allowlist `portal_url`/`allowed_redirect_hosts`, tolak host eksternal tak dikenal & skema berbahaya ke `/admin`).
- `SsoNotificationService::getActiveNotifications()` — mengumpulkan item pending 8 modul (`ProgramKerja`, `ApprovalProposal`, `TanggalFrekuensiPelaksanaanProject`, `PengajuanPencairanAnggaran`, `ApprovalLpj`, `PengajuanHonor`, `NonaktifEvent`, `Defisit`), mengisi `recipient.employee_id` (`employee.employee_id`), `content.summary`, serta URL aksi aktual (`/admin/approval-honor-kepala-unit` & `/admin/approval-honor-keuangan`).

---

## 4. Model, Lifecycle Hook & UI

### 4.1 Model

| Model | Tabel | Peran |
|---|---|---|
| `SsoLinkedAccount` | `sso_linked_accounts` | Status penautan per user per aplikasi. Unique `(application_code, local_user_id)` — migrasi `2026_08_22_000001`. Lifecycle: `linked_at` (saat ACCOUNT_LINKED), `unlinked_at` (saat ACCOUNT_UNLINKED), `last_synced_at` (tiap sync/launch) |
| `SsoCallbackEvent` | `sso_callback_events` | Jurnal idempotency callback: `event_id` unik, status RECEIVED→PROCESSING→PROCESSED/FAILED |
| `SsoNotificationPush` | `sso_notification_pushes` | Pelacakan idempotensi push notifikasi ke Portal (`external_id` unik, `payload_hash`, `version`, status `PENDING`/`SENT`/`FAILED`/`RESOLVED`); di-blacklist pada `GlobalActivityObserver` |

Tidak ada trait logging pada model ini — aktivitas dipantau otomatis oleh `GlobalActivityObserver` (kebijakan §2 AGENTS.md), kecuali `SsoNotificationPush` yang dikecualikan agar sinkronisasi berkala tidak membanjiri `activity_log`.

### 4.2 Endpoint & Command WS1

| Route / Command | Controller / Handler | Fungsi |
|---|---|---|
| `GET /admin/akun-sso` | `Filament\Pages\Akun\AkunSso` | Halaman status + pintu masuk linking |
| `GET|POST /sso/launch` (+ alias `/launch`, `/sso/v1/launch`) | `SsoLaunchController@launch` | Target launch dari Portal + dukungan direct redirect |
| `GET|POST /initiate-sso-link`, `/sso/link/initiate` | `SsoLaunchController@initiateLink` | Mulai Flow A |
| `POST /api/sso/v1/link-callback` `-unlink-callback` `-sync-linked-account` | `SsoCallbackController` | Callback Portal (HMAC) |
| `POST /api/sso/v1/accounts/introspect` | `SsoCallbackController@introspect` | Verifikasi akun oleh Portal |
| `GET /api/sso/v1/manifest` | `SsoCallbackController@manifest` | Deklarasi kemampuan integrasi |
| `GET /api/sso/v1/notifications` (+ `/api/v1/sso/notifications`, `/admin/api/v1/sso/notifications`) | `SsoNotificationApiController@index` | Agregator notifikasi pull (opsional `X-API-Key` / `Bearer` / `X-Client-ID`) |
| `php artisan sso:sync-notifications` | `SsoSyncNotificationsCommand` | Sinkronisasi push terjadwal (5 menit) ke `POST /api/integration/v1/notifications` |

### 4.3 Konfigurasi (.env)

| Variabel | Sumber nilai |
|---|---|
| `SSO_PORTAL_URL` | URL dasar Portal SSO |
| `SSO_INTEGRATION_CLIENT_ID` / `_SECRET` | Diberikan pengelola Portal (client integration WS1) |
| `SSO_CLIENT_TOKEN` | `applications.oidc_client_id` milik aplikasi WS1 di DB Portal (dipakai exchange & push notifikasi) |
| `SSO_CALLBACK_SECRET` | String `secret_hash` client integration di DB Portal (**bukan** plaintext) |
| `SSO_NOTIFICATION_API_KEY` | Opsional; mengunci endpoint pull notifikasi (`X-API-Key` / `Bearer` / `X-Client-ID`) |
| `SSO_NOTIFICATION_PUSH_ENABLED` | Saklar fitur push notifikasi terjadwal ke Portal (`true`/`false`, default `false`) |
| `SSO_NOTIFICATION_PUSH_ENDPOINT` | Path endpoint ingest Portal (default `/api/integration/v1/notifications`) |
| `SSO_NOTIFICATION_CLIENT_ID` | Opsional override OIDC Client ID untuk push (default memakai `SSO_CLIENT_TOKEN`) |
| `SSO_NOTIFICATION_PUSH_AUTH_HEADER` | Header auth push ke Portal: `X-API-Key` (default), `Authorization: Bearer`, atau `X-Client-ID` |
| `SSO_ACTION_BASE_URL` | Opsional base URL `action.url` agar cocok dengan domain WS1 yang terdaftar di Portal |
| `SSO_ALLOWED_REDIRECT_HOSTS` | Opsional daftar host eksternal tepercaya (dipisah koma) untuk direct redirect pasca-launch |

Tanpa variabel inti di atas: halaman Akun SSO menampilkan banner "belum dikonfigurasi", launch/push menolak dengan pesan jelas, callback berjalan tanpa verifikasi signature (tidak direkomendasikan untuk produksi).

### 4.4 Test Terkait

- `tests/Feature/Sso/SsoAccountPageTest.php` — halaman Akun SSO (7 kasus).
- `tests/Feature/Sso/SsoLaunchTest.php` — launch, exchange, direct redirect & validasi host aman, guard status, guard konfigurasi.
- `tests/Feature/Sso/SsoCallbackHmacTest.php` — verifikasi HMAC & idempotency.
- `tests/Feature/Sso/SsoNotificationApiTest.php` — proteksi API key (`X-API-Key`/`Bearer`/`X-Client-ID`), validasi `user_id`, format payload & perbaikan sumber data.
- `tests/Feature/Sso/SsoNotificationPushTest.php` — feature flag, dry-run, idempotensi push, bump version, status `RESOLVED`, isolasi kegagalan batch, queue & jadwal.
- `tests/Unit/Sso/SsoNotificationPushUnitTest.php` — validasi single object, variasi header OIDC client, fail-fast token kosong, `SSO_ACTION_BASE_URL` & omission `action`.
