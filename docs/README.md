# Dokumentasi Terpadu - Yakobus Workspace 1 (WS-1)

Selamat datang di direktori dokumentasi resmi **Yakobus Workspace 1 (WS-1)**. Direktori `docs/` ini merupakan *single source of truth* arsitektur sistem, alur proses bisnis, rencana implementasi teknis, kontrak API, dan integrasi antar-aplikasi Yayasan Santo Yakobus.

> **Catatan versioning:** `.gitignore` hanya mem-version-kan `docs/README.md`, `docs/alur-phase/`, `docs/reports-investigations/`, dan `docs/api/`. Folder `docs/plan/`, `docs/sso/`, `docs/devops/`, dan `docs/utils/` bersifat **lokal** (tidak ikut commit) — tautan ke folder tersebut hanya berfungsi di workspace pengembang.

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
├── devops/                      <- Panduan Operasional Server, Supervisor & Deployment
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
| **Fase 1: Desain** | [`alur-phase/1.desain/`](alur-phase/1.desain/) | Siklus desain proker, approval Kepala Unit/PLH/Yayasan, dan milestone anggaran. |
| **Fase 2: Perencanaan** | [`alur-phase/2.perencanaan/`](alur-phase/2.perencanaan/) | Proposal kegiatan, tanggal frekuensi berulang, dan RACI matrix. |
| **Fase 3: Persiapan** | [`alur-phase/3.persiapan/`](alur-phase/3.persiapan/) | Pengajuan pencairan anggaran (Kas/Transfer), SLA deadline, dan verifikasi Keuangan. |
| **Fase 4: Pelaksanaan** | [`alur-phase/4.pelaksanaan/`](alur-phase/4.pelaksanaan/) | Pelaksanaan kegiatan, monitoring linimasa, dan submit gate pelaksanaan. |
| **Fase 5: Pelaporan (LPJ)** | [`alur-phase/5.pelaporan/`](alur-phase/5.pelaporan/) | LPJ, [Alur Defisit](alur-phase/5.pelaporan/alur_defisit.md), [Alur Cash In](alur-phase/5.pelaporan/alur_cash_in.md), [Laporan Honor](alur-phase/5.pelaporan/alur_laporan_honor.md), dan [Project Report](alur-phase/5.pelaporan/alur_project_report.md). |
| **Proses Lintas Fase** | [`alur-phase/`](alur-phase/) | Transisi skor ([`event_transition.md`](alur-phase/event_transition.md)), Logging Pengguna ([`alur_logging_aktivitas_pengguna.md`](alur-phase/alur_logging_aktivitas_pengguna.md)), Filter Terpusat ([`alur_filter_terpusat.md`](alur-phase/alur_filter_terpusat.md)), Sinkronisasi Pegawai & Posisi ([`alur_sinkronisasi_pegawai_dan_posisi.md`](alur-phase/alur_sinkronisasi_pegawai_dan_posisi.md)), Webhook Sync ([`alur_webhook_sync_data.md`](alur-phase/alur_webhook_sync_data.md)), dan Tahun Pelajaran Aktif ([`tahun_pelajaran_aktif_flow.md`](alur-phase/tahun_pelajaran_aktif_flow.md)). |
| **Dashboard Finance** | [`alur-phase/dashboard_finance.md`](alur-phase/dashboard_finance.md) | Proposal dan LPJ event beranggaran pada dashboard utama Keuangan, termasuk nilai Cash dan Transfer. |

#### Dokumen Lintas Fase & Pendukung
- 🎭 **[alur_role_switcher.md](alur-phase/alur_role_switcher.md)**: Role switcher, simulasi Super Admin, dan impersonasi.
- 🛒 **[alur_role_purchasing.md](alur-phase/alur_role_purchasing.md)** & **[alur_role_manajemen.md](alur-phase/alur_role_manajemen.md)**: Scoping akses role operasional.
- 🏛️ **[alur_role_pengurus_yayasan.md](alur-phase/alur_role_pengurus_yayasan.md)**: Hak baca lintas unit & proteksi read-only.
- 🔔 **[alur_unified_notification_center.md](alur-phase/alur_unified_notification_center.md)** & **[alur_unified_review_notes.md](alur-phase/alur_unified_review_notes.md)**: Pusat notifikasi & catatan review terpadu.
- 🔗 **[alur_sso_account_linking.md](alur-phase/alur_sso_account_linking.md)**: Linking/unlinking akun SSO.
- 🧭 **[alur_pusat_panduan_sistem.md](alur-phase/alur_pusat_panduan_sistem.md)** & **[alur_proker_markers.md](alur-phase/alur_proker_markers.md)**: Pusat panduan in-app dan marker Proker.
- 🧪 **[Walkthrough_Record_2026-09-09.md](alur-phase/Walkthrough_Record_2026-09-09.md)**: Catatan walkthrough end-to-end (versi lengkap).
- 📊 Analisis historis: [desain](alur-phase/1.desain/desain-approval-flow-analysis.md), [perencanaan](alur-phase/2.perencanaan/perencanaan-approval-flow-analysis.md), [pencairan](alur-phase/3.persiapan/pencairan-anggaran-flow-analysis.md), [LPJ](alur-phase/5.pelaporan/lpj-approval-flow-analysis.md), [nonaktif event](alur-phase/nonaktif-event-flow-analysis.md) — *snapshot, bukan acuan status terkini*.

---

### B. Antarmuka API & Integrasi Antarsistem (`docs/api/`)
Panduan endpoint dan kontrak data untuk integrasi dengan sistem lain:

- 📖 **[api/dokumen/README.md](api/dokumen/README.md)**: API Portal & Skema Autentikasi Global.
- 📜 **[api/collections/openapi_ws1.yml](api/collections/openapi_ws1.yml)**: Spesifikasi OpenAPI 3.0.3 YAML standar (siap import ke Postman/Bruno/Swagger UI).
- 🔄 **[api/dokumen/webhook_sync_api.md](api/dokumen/webhook_sync_api.md)**: Trigger sinkronisasi otomatis dari WS-4 & WS-2.
- 💰 **[api/dokumen/honor_ekskur_binpres_api.md](api/dokumen/honor_ekskur_binpres_api.md)**: Endpoint konsumsi honor terverifikasi, tarif fee & transport.
- 📊 **[api/dokumen/project_anggaran_api.md](api/dokumen/project_anggaran_api.md)**: Master data, jadwal project, dan anggaran proker.
- 🔐 **[api/dokumen/sso_integration_api.md](api/dokumen/sso_integration_api.md)**: Manifest, launch token exchange, account introspect & notifikasi.
- 📦 **[api/collections/README.md](api/collections/README.md)**: Panduan impor koleksi, konfigurasi environment, dan filter status warna.
- 📦 **[api/collections/](api/collections/)**: Kumpulan OpenAPI YAML, Postman Collection & Bruno OpenCollection.

---

### C. Rencana Teknis & Eksekusi (`docs/plan/`)
Arsitektur teknis, blueprint refactor, dan catatan pengujian fitur:

- 🏗️ **[keterkaitan-alur-phase-dan-plan.md](plan/keterkaitan-alur-phase-dan-plan.md)**: Dokumen koordinasi master dependensi & urutan eksekusi antar modul.
- 👥 **[refactor-user-organisasi.md](plan/refactor-user-organisasi.md)**: Refactor pivot multi-organisasi (`user_organization` & `employee_organization`).
- 🧾 **[refactor-user-organisasi-IMPLEMENTASI.md](plan/refactor-user-organisasi-IMPLEMENTASI.md)** & **[aktif-tahun-pelajaran-IMPLEMENTASI.md](plan/aktif-tahun-pelajaran-IMPLEMENTASI.md)**: Catatan implementasi & verifikasi plan terkait.
- 🛡️ **[amankan-IDOR-semua-Resource-Filament-plan.md](plan/amankan-IDOR-semua-Resource-Filament-plan.md)**: Pengamanan isolasi data multi-tenant via `HasRecordAccessControl`.
- 🖨️ **[amankan-URL-injeksi-ID-IDOR-plan.md](plan/amankan-URL-injeksi-ID-IDOR-plan.md)**: Pengamanan route cetak dokumen dan export Excel dari IDOR.
- 🎭 **[switcher-role-user-plan.md](plan/switcher-role-user-plan.md)**: Livewire Topbar Role Switcher dropdown dan konteks sesi `active_role`.
- 📅 **[aktif-tahun-pelajaran-filter-plan.md](plan/aktif-tahun-pelajaran-filter-plan.md)**: Global Scope `ActiveTahunPelajaranScope` dan filter tahun pelajaran.
- 📝 **[aktivitas-pengguna-logging-plan.md](plan/aktivitas-pengguna-logging-plan.md)**: Universal audit log observer dan widget monitoring (status: terimplementasi).
- 🎖️ **[plan_honor_bina_prestasi.md](plan/plan_honor_bina_prestasi.md)**: Plan integrasi honor Bina Prestasi Akademik & Non-Akademik.
- 🧪 **[plan_honor_pendalaman_materi.md](plan/plan_honor_pendalaman_materi.md)**: Pendalaman materi & aturan honor.
- 🔍 **[log-viewer-opcodesio-plan.md](plan/log-viewer-opcodesio-plan.md)**: Log Viewer Observability Super Admin.
- 🚀 **[gap-analysis-dan-roadmap-fitur-enterprise.md](plan/gap-analysis-dan-roadmap-fitur-enterprise.md)**: Analisis kesenjangan arsitektur & roadmap fitur enterprise (CI/CD, APM, 2FA, rate limiting, konsolidasi notifikasi, dsb.).

---

### D. Single Sign-On (SSO) Portal (`docs/sso/`)
Spesifikasi kontrak dan integrasi dengan Portal SSO Terpusat:

- 📋 **[Formulir_Integrasi_SSO_Notifikasi_WS1-v2.md](sso/Formulir_Integrasi_SSO_Notifikasi_WS1-v2.md)**: Formulir registrasi aplikasi WS-1 ke Portal SSO.
- 🔧 **[dokumentasi-teknis-integrasi-sso-ws1.md](sso/dokumentasi-teknis-integrasi-sso-ws1.md)**: Spesifikasi arsitektur token handshake, HMAC verification, dan skema database.
- 📖 **[panduan-implementasi-client-sso.md](sso/panduan-implementasi-client-sso.md)**: Panduan implementasi client SSO di framework Laravel.
- 💻 **[reference-code/](sso/reference-code/)**: Cuplikan kode controller dan rute client SSO.
- 🧭 **[analisis-project-sso-portal.md](sso/analisis-project-sso-portal.md)** & **[analisis-kesesuaian-ws1-dengan-client-demo.md](sso/analisis-kesesuaian-ws1-dengan-client-demo.md)**: Analisis arsitektur & kesesuaian implementasi.
- 🧩 **[panduan-integrasi-aplikasi-dengan-sso.md](sso/panduan-integrasi-aplikasi-dengan-sso.md)**: *Arsip/duplikat* — acuan aktif tetap `panduan-implementasi-client-sso.md`.
- 📝 **[rencana-ui-status-linking-akun.md](sso/rencana-ui-status-linking-akun.md)**: Rencana UI status linking akun.
- 🚫 **[rencana-notifikasi-push-ws1-portal.md](sso/rencana-notifikasi-push-ws1-portal.md)**: Rencana push **DIBATALKAN** — keputusan aktif: PULL.

---

### E. Utilitas & Performa (`docs/utils/`)
- ⚡ **[cache_implementation.md](utils/cache_implementation.md)**: Dokumentasi strategi caching query, session keys, dan auto-invalidation tags.

### F. Laporan Audit & Investigasi Data (`docs/reports-investigations/`)
Arsip forensik anomali data transaksi, audit saldo finansial, dan klarifikasi investigasi sistem:

- 📋 **[README.md](reports-investigations/README.md)**: Panduan tata kelola, format standar, dan indeks laporan audit.
- 🗂️ **[Backlog tindak lanjut Pola 2–4 dan Dashboard Finance](reports-investigations/2026-10-21-backlog-tindak-lanjut-pola-2-4-dashboard-finance.md)**: Status item tertunda, klarifikasi yang diperlukan, penundaan, serta daftar pekerjaan selesai agar tidak diulang.
- 🔍 **[2026-10-13-investigasi-cash-in-event-7-kaih.md](reports-investigations/2026-10-13-investigasi-cash-in-event-7-kaih.md)**: Analisa forensik terbentuknya data Cash In otomatis pada event 7KAIH (Unit TK).
- 🧾 **[2026-10-14-laporan-penyelesaian-dan-perbaikan-cash-in-7kaih.md](reports-investigations/2026-10-14-laporan-penyelesaian-dan-perbaikan-cash-in-7kaih.md)**: Tindak lanjut, perbaikan sistem, dan pemecahan pencairan multi-bulan Event 7KAIH.
- 📚 **[2026-10-20-laporan-audit-dokumentasi.md](reports-investigations/2026-10-20-laporan-audit-dokumentasi.md)**: Audit kualitas, konsistensi, integritas tautan, dan status dokumentasi `docs/`.

### G. DevOps & Operasional (`docs/devops/`)
- 🛠️ **[supervisor-guide.md](devops/supervisor-guide.md)**: Konfigurasi, instalasi, dan pemeliharaan Supervisor (queue worker & scheduler) di server Linux.

---

## 3. Pedoman Pemeliharaan Dokumentasi

Setiap penambahan atau perubahan fitur wajib mematuhi aturan di [`AGENTS.md`](../AGENTS.md):
1. **Dokumentasi Alur**: Perubahan proses bisnis atau state machine wajib diperbarui di `docs/alur-phase/`.
2. **Dokumentasi API**: Perubahan endpoint, request payload, atau response wajib diperbarui di `docs/api/collections/openapi_ws1.yml` dan dokumen terkait di `docs/api/`.
3. **Dokumentasi Plan**: Rencana fitur baru wajib ditempatkan di `docs/plan/` dan disinkronkan statusnya dengan `docs/plan/keterkaitan-alur-phase-dan-plan.md`.

## Pedoman Teknis Agent
Aturan utama ada di [AGENTS.md](../AGENTS.md). Contoh dan ketentuan rinci memoization Eloquent serta preservasi filter Filament tersedia di [pedoman-agent-contoh-teknis.md](alur-phase/pedoman-agent-contoh-teknis.md); wajib dibaca untuk perubahan pada area terkait.
