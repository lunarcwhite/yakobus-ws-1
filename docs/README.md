# Dokumentasi Terpadu - Yakobus Workspace 1 (WS-1)

Selamat datang di direktori dokumentasi resmi **Yakobus Workspace 1 (WS-1)**. Direktori `docs/` ini merupakan *single source of truth* arsitektur sistem, alur proses bisnis, rencana implementasi teknis, kontrak API, dan integrasi antar-aplikasi Yayasan Santo Yakobus.

---

## 1. Peta Struktur Direktori `docs/`

```
docs/
├── alur-phase/                  <- Dokumentasi Alur Bisnis & Siklus Produksi (Source of Truth)
│   ├── 1.desain/                <- Fase 1: Desain Program Kerja & Milestone Approval
│   ├── 2.perencanaan/           <- Fase 2: Perencanaan Proposal Kegiatan & Matriks RACI
│   ├── 3.persiapan/             <- Fase 3: Persiapan & Pencairan Anggaran (Kas/Transfer)
│   ├── 4.pelaksanaan/           <- Fase 4: Pelaksanaan & Penyelesaian Linimasa Tugas
│   └── 5.pelaporan/             <- Fase 5: Pelaporan LPJ, Sisa Dana, Defisit & Honor Pelatih
├── api/                         <- Dokumentasi API, Spesifikasi OpenAPI & Koleksi Request
│   ├── collections/             <- File OpenAPI YAML (.yml) & Koleksi Postman (.json) / Bruno (.yml)
│   └── dokumen/                 <- Panduan Teknis Terinci per Modul API (Webhook, Honor, Project, SSO)
├── plan/                        <- Rencana Implementasi Fitur, Keamanan & Status Eksekusi
│   ├── refactor-user-organisasi.md (+ IMPLEMENTASI) <- Pivot user_organization & employee_organization
│   ├── amankan-IDOR-*.md        <- Trait HasRecordAccessControl & Query Scoping
│   ├── switcher-role-user-plan.md <- Switcher Peran Topbar & Konteks Multi-Role
│   ├── plan_honor_bina_prestasi.md <- Arsitektur Honor Bina Prestasi WS-2
│   └── log-viewer-opcodesio-plan.md <- Log Viewer Observability Super Admin
├── reports-investigations/      <- Laporan Audit, Investigasi Anomali Data & Forensik Sistem
│   ├── README.md                <- Panduan & Indeks Dokumen Audit Investigasi
│   └── YYYY-MM-DD-*.md          <- Arsip Laporan Investigasi Spesifik per Kasus
├── sso/                         <- Arsitektur Integrasi SSO Portal Terpusat
│   ├── reference-code/          <- Contoh Implementasi Controller & Route Client SSO
│   ├── Formulir_Integrasi_SSO_Notifikasi_WS1-v2.md <- Formulir & Spesifikasi SSO
│   └── dokumentasi-teknis-integrasi-sso-ws1.md <- Arsitektur Teknis & HMAC Webhook
└── utils/                       <- Utilitas Sistem, Cache & Optimasi
    └── cache_implementation.md  <- Implementasi Cache & Strategi Invalidasi
```

---

## 2. Rincian Kategori Dokumentasi

### A. Alur Bisnis 5 Fase (`docs/alur-phase/`)
Dokumentasi alur bisnis aktif (*production state*) yang mengatur state machine, scoring progress, dan aturan transisi:

| Dokumen | Lokasi | Topik Utama |
|---|---|---|
| **Fase 1: Desain** | [`alur-phase/1.desain/`](file:///d:/Gawe/Yakobus%20web%20apps/yakobus-workspace-one/docs/alur-phase/1.desain/) | Siklus desain proker, approval Kepala Unit/PLH/Yayasan, dan milestone anggaran. |
| **Fase 2: Perencanaan** | [`alur-phase/2.perencanaan/`](file:///d:/Gawe/Yakobus%20web%20apps/yakobus-workspace-one/docs/alur-phase/2.perencanaan/) | Proposal kegiatan, tanggal frekuensi berulang, dan RACI matrix. |
| **Fase 3: Persiapan** | [`alur-phase/3.persiapan/`](file:///d:/Gawe/Yakobus%20web%20apps/yakobus-workspace-one/docs/alur-phase/3.persiapan/) | Pengajuan pencairan anggaran (Kas/Transfer), SLA deadline, dan verifikasi Keuangan. |
| **Fase 4: Pelaksanaan** | [`alur-phase/4.pelaksanaan/`](file:///d:/Gawe/Yakobus%20web%20apps/yakobus-workspace-one/docs/alur-phase/4.pelaksanaan/) | Pelaksanaan kegiatan, monitoring linimasa, dan submit gate pelaksanaan. |
| **Fase 5: Pelaporan (LPJ)** | [`alur-phase/5.pelaporan/`](file:///d:/Gawe/Yakobus%20web%20apps/yakobus-workspace-one/docs/alur-phase/5.pelaporan/) | LPJ, [Alur Defisit](file:///d:/Gawe/Yakobus%20web%20apps/yakobus-workspace-one/docs/alur-phase/5.pelaporan/alur_defisit.md), [Alur Cash In](file:///d:/Gawe/Yakobus%20web%20apps/yakobus-workspace-one/docs/alur-phase/5.pelaporan/alur_cash_in.md), [Laporan Honor](file:///d:/Gawe/Yakobus%20web%20apps/yakobus-workspace-one/docs/alur-phase/5.pelaporan/alur_laporan_honor.md), dan [Project Report](file:///d:/Gawe/Yakobus%20web%20apps/yakobus-workspace-one/docs/alur-phase/5.pelaporan/alur_project_report.md). |
| **Proses Lintas Fase** | [`alur-phase/`](file:///d:/Gawe/Yakobus%20web%20apps/yakobus-workspace-one/docs/alur-phase/) | Transisi skor ([`event_transition.md`](file:///d:/Gawe/Yakobus%20web%20apps/yakobus-workspace-one/docs/alur-phase/event_transition.md)), Logging Pengguna ([`alur_logging_aktivitas_pengguna.md`](file:///d:/Gawe/Yakobus%20web%20apps/yakobus-workspace-one/docs/alur-phase/alur_logging_aktivitas_pengguna.md)), Filter Terpusat ([`alur_filter_terpusat.md`](file:///d:/Gawe/Yakobus%20web%20apps/yakobus-workspace-one/docs/alur-phase/alur_filter_terpusat.md)), Sinkronisasi Pegawai & Posisi ([`alur_sinkronisasi_pegawai_dan_posisi.md`](file:///d:/Gawe/Yakobus%20web%20apps/yakobus-workspace-one/docs/alur-phase/alur_sinkronisasi_pegawai_dan_posisi.md)), Webhook Sync ([`alur_webhook_sync_data.md`](file:///d:/Gawe/Yakobus%20web%20apps/yakobus-workspace-one/docs/alur-phase/alur_webhook_sync_data.md)), dan Tahun Pelajaran Aktif ([`tahun_pelajaran_aktif_flow.md`](file:///d:/Gawe/Yakobus%20web%20apps/yakobus-workspace-one/docs/alur-phase/tahun_pelajaran_aktif_flow.md)). |

---

### B. Antarmuka API & Integrasi Antarsistem (`docs/api/`)
Panduan endpoint dan kontrak data untuk integrasi dengan sistem lain:

- 📖 **[docs/api/dokumen/README.md](file:///d:/Gawe/Yakobus%20web%20apps/yakobus-workspace-one/docs/api/dokumen/README.md)**: API Portal & Skema Autentikasi Global.
- 📜 **[docs/api/collections/openapi_ws1.yml](file:///d:/Gawe/Yakobus%20web%20apps/yakobus-workspace-one/docs/api/collections/openapi_ws1.yml)**: Spesifikasi OpenAPI 3.0.3 YAML standar (siap import ke Postman/Bruno/Swagger UI).
- 🔄 **[docs/api/dokumen/webhook_sync_api.md](file:///d:/Gawe/Yakobus%20web%20apps/yakobus-workspace-one/docs/api/dokumen/webhook_sync_api.md)**: Trigger sinkronisasi otomatis dari WS-4 & WS-2.
- 💰 **[docs/api/dokumen/honor_ekskur_binpres_api.md](file:///d:/Gawe/Yakobus%20web%20apps/yakobus-workspace-one/docs/api/dokumen/honor_ekskur_binpres_api.md)**: Endpoint konsumsi honor terverifikasi, tarif fee & transport.
- 📊 **[docs/api/dokumen/project_anggaran_api.md](file:///d:/Gawe/Yakobus%20web%20apps/yakobus-workspace-one/docs/api/dokumen/project_anggaran_api.md)**: Master data, jadwal project, dan anggaran proker.
- 🔐 **[docs/api/dokumen/sso_integration_api.md](file:///d:/Gawe/Yakobus%20web%20apps/yakobus-workspace-one/docs/api/dokumen/sso_integration_api.md)**: Manifest, launch token exchange, account introspect & notifikasi.
- 📦 **[docs/api/collections/](file:///d:/Gawe/Yakobus%20web%20apps/yakobus-workspace-one/docs/api/collections/)**: Kumpulan OpenAPI YAML, Postman Collection & Bruno OpenCollection.

---

### C. Rencana Teknis & Eksekusi (`docs/plan/`)
Arsitektur teknis, blueprint refactor, dan catatan pengujian fitur:

- 🏗️ **[keterkaitan-alur-phase-dan-plan.md](file:///d:/Gawe/Yakobus%20web%20apps/yakobus-workspace-one/docs/plan/keterkaitan-alur-phase-dan-plan.md)**: Dokumen koordinasi master dependensi & urutan eksekusi antar modul.
- 👥 **[refactor-user-organisasi.md](file:///d:/Gawe/Yakobus%20web%20apps/yakobus-workspace-one/docs/plan/refactor-user-organisasi.md)**: Refactor pivot multi-organisasi (`user_organization` & `employee_organization`).
- 🛡️ **[amankan-IDOR-semua-Resource-Filament-plan.md](file:///d:/Gawe/Yakobus%20web%20apps/yakobus-workspace-one/docs/plan/amankan-IDOR-semua-Resource-Filament-plan.md)**: Pengamanan isolasi data multi-tenant via `HasRecordAccessControl`.
- 🖨️ **[amankan-URL-injeksi-ID-IDOR-plan.md](file:///d:/Gawe/Yakobus%20web%20apps/yakobus-workspace-one/docs/plan/amankan-URL-injeksi-ID-IDOR-plan.md)**: Pengamanan route cetak dokumen dan export Excel dari IDOR.
- 🎭 **[switcher-role-user-plan.md](file:///d:/Gawe/Yakobus%20web%20apps/yakobus-workspace-one/docs/plan/switcher-role-user-plan.md)**: Livewire Topbar Role Switcher dropdown dan konteks sesi `active_role`.
- 📅 **[aktif-tahun-pelajaran-filter-plan.md](file:///d:/Gawe/Yakobus%20web%20apps/yakobus-workspace-one/docs/plan/aktif-tahun-pelajaran-filter-plan.md)**: Global Scope `ActiveTahunPelajaranScope` dan filter tahun pelajaran.
- 📝 **[aktivitas-pengguna-logging-plan.md](file:///d:/Gawe/Yakobus%20web%20apps/yakobus-workspace-one/docs/plan/aktivitas-pengguna-logging-plan.md)**: Universal audit log observer dan widget monitoring.
- 🎖️ **[plan_honor_bina_prestasi.md](file:///d:/Gawe/Yakobus%20web%20apps/yakobus-workspace-one/docs/plan/plan_honor_bina_prestasi.md)**: Plan integrasi honor Bina Prestasi Akademik & Non-Akademik.
- 🚀 **[gap-analysis-dan-roadmap-fitur-enterprise.md](file:///d:/Gawe/Yakobus%20web%20apps/yakobus-workspace-one/docs/plan/gap-analysis-dan-roadmap-fitur-enterprise.md)**: Analisis kesenjangan arsitektur & roadmap fitur enterprise (CI/CD, APM, 2FA, rate limiting, konsolidasi notifikasi, dsb.).

---

### D. Single Sign-On (SSO) Portal (`docs/sso/`)
Spesifikasi kontrak dan integrasi dengan Portal SSO Terpusat:

- 📋 **[Formulir_Integrasi_SSO_Notifikasi_WS1-v2.md](file:///d:/Gawe/Yakobus%20web%20apps/yakobus-workspace-one/docs/sso/Formulir_Integrasi_SSO_Notifikasi_WS1-v2.md)**: Formulir registrasi aplikasi WS-1 ke Portal SSO.
- 🔧 **[dokumentasi-teknis-integrasi-sso-ws1.md](file:///d:/Gawe/Yakobus%20web%20apps/yakobus-workspace-one/docs/sso/dokumentasi-teknis-integrasi-sso-ws1.md)**: Spesifikasi arsitektur token handshake, HMAC verification, dan skema database.
- 📖 **[panduan-implementasi-client-sso.md](file:///d:/Gawe/Yakobus%20web%20apps/yakobus-workspace-one/docs/sso/panduan-implementasi-client-sso.md)**: Panduan implementasi client SSO di framework Laravel.
- 💻 **[reference-code/](file:///d:/Gawe/Yakobus%20web%20apps/yakobus-workspace-one/docs/sso/reference-code/)**: Cuplikan kode controller dan rute client SSO.

---

### E. Utilitas & Performa (`docs/utils/`)
- ⚡ **[cache_implementation.md](file:///d:/Gawe/Yakobus%20web%20apps/yakobus-workspace-one/docs/utils/cache_implementation.md)**: Dokumentasi strategi caching query, session keys, dan auto-invalidation tags.

---

### F. Laporan Audit & Investigasi Data (`docs/reports-investigations/`)
Arsip forensik anomali data transaksi, audit saldo finansial, dan klarifikasi investigasi sistem:

- 📋 **[README.md](file:///d:/Gawe/Yakobus%20web%20apps/yakobus-workspace-one/docs/reports-investigations/README.md)**: Panduan tata kelola, format standar, dan indeks laporan audit.
- 🔍 **[2026-10-13-investigasi-cash-in-event-7-kaih.md](file:///d:/Gawe/Yakobus%20web%20apps/yakobus-workspace-one/docs/reports-investigations/2026-10-13-investigasi-cash-in-event-7-kaih.md)**: Analisa forensik terbentuknya data Cash In otomatis pada event 7KAIH (Unit TK).

---

## 3. Pedoman Pemeliharaan Dokumentasi

Setiap penambahan atau perubahan fitur wajib mematuhi aturan di [`AGENTS.md`](file:///d:/Gawe/Yakobus%20web%20apps/yakobus-workspace-one/AGENTS.md):
1. **Dokumentasi Alur**: Perubahan proses bisnis atau state machine wajib diperbarui di `docs/alur-phase/`.
2. **Dokumentasi API**: Perubahan endpoint, request payload, atau response wajib diperbarui di `docs/api/openapi_ws1.yml` dan dokumen terkait di `docs/api/`.
3. **Dokumentasi Plan**: Rencana fitur baru wajib ditempatkan di `docs/plan/` dan disinkronkan statusnya dengan `docs/plan/keterkaitan-alur-phase-dan-plan.md`.
