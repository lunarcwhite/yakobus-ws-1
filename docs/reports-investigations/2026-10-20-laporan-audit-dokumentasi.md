# Laporan Audit Dokumentasi `docs/` — Yakobus Workspace 1

## 1. Metadata Laporan

| Parameter | Nilai |
|---|---|
| **Tanggal Audit** | 2026-10-20 |
| **Pelapor / Pemicu** | Permintaan analisis dokumentasi proyek di folder `docs/` |
| **Status Temuan** | Selesai / Terimplementasi |
| **Area Terdampak** | `docs/` — `alur-phase`, `plan`, `sso`, `api`, `reports-investigations`, `devops`, `utils` |
| **Lingkup** | 68 file Markdown, 146 tautan internal (kondisi awal), 3 koleksi OpenAPI/Bruno, 1 Postman collection |
| **Metode** | Inventarisasi manual, pembacaan dokumen, verifikasi silang ke kode `app/`, dan *link checker* otomatis |
| **Perubahan Kode Aplikasi** | Tidak ada (docs-only) |

---

## 2. Ringkasan Eksekutif

Dokumentasi `docs/` memiliki kualitas konten yang tinggi: diagram Mermaid, formula kalkulasi, state machine approval, serta referensi file kode yang konkret. Namun audit menemukan masalah sistematis pada **kebersihan tautan, kesegaran status, dan konsistensi**:

- **39 dari 146 tautan internal rusak (26,7%)** — mayoritas karena *relative path* yang salah setelah pemindahan file dan penggunaan path absolut `file:///` yang terikat ke mesin lokal.
- **26 dari 68 file tidak memiliki tautan masuk** dari indeks navigasi mana pun.
- Beberapa dokumen menyampaikan status yang **sudah tidak sesuai kode** (mis. klaim `resetTable()` pada halaman honor, status "belum ada kode" pada plan logging aktivitas yang sudah diimplementasi).
- Ditemukan **kontradiksi** (rencana notifikasi push yang sudah dibatalkan tetapi masih berargumen untuk push), **duplikasi** (dua panduan SSO ~870 baris dengan tingkat kemiripan tinggi), dan **kredensial default** yang tercantum di dokumen.
- **Temuan tambahan:** `.gitignore` hanya mem-version-kan `docs/README.md`, `docs/alur-phase/`, `docs/reports-investigations/`, dan `docs/api/`. Folder `docs/plan/`, `docs/sso/`, `docs/devops/`, dan `docs/utils/` **tidak ikut ter-commit**, meskipun ditautkan dari indeks utama.

Seluruh tautan rusak yang dapat diperbaiki telah diperbaiki, status usang telah disinkronkan, kredensial telah disamarkan, dan indeks navigasi telah dilengkapi. Verifikasi ulang menunjukkan **0 tautan rusak**.

---

## 3. Identifikasi Entitas & Objek Audit

### 3.1 Inventaris Folder

| Folder | Jumlah File | Fokus | Status Versioning |
|---|---:|---|---|
| `docs/alur-phase/` | 39 | Alur bisnis 5 fase + lintas fase (source of truth) | ✅ Tracked |
| `docs/api/` | 10 | Dokumentasi API, OpenAPI YAML, Postman/Bruno | ✅ Tracked |
| `docs/reports-investigations/` | 3 (+1 baru) | Laporan investigasi & audit | ✅ Tracked |
| `docs/plan/` | 11 | Rencana implementasi & status eksekusi | ⚠️ **Ignored** (`.gitignore`) |
| `docs/sso/` | 8 + `reference-code/` | Integrasi SSO Portal | ⚠️ **Ignored** |
| `docs/devops/` | 1 | Panduan Supervisor & operasional server | ⚠️ **Ignored** |
| `docs/utils/` | 1 | Cache & optimasi | ⚠️ **Ignored** |
| `docs/README.md` | 1 | Indeks utama | ✅ Tracked |

> **Catatan:** `.gitignore` baris 26 memakai pola `/docs/*` dengan *allowlist* `README.md`, `alur-phase/`, `reports-investigations/`, dan `api/`. Konsekuensinya, tautan dari `docs/README.md` ke `plan/`, `sso/`, `devops/`, dan `utils/` **tidak akan berfungsi pada clone baru**.

### 3.2 File Kunci yang Diperbaiki

| File | Masalah Utama |
|---|---|
| `docs/alur-phase/budget_phase.md` | 23 tautan `../app/...` (kurang satu level) |
| `docs/api/dokumen/README.md` | 5 tautan `file:///` dengan segmen path hilang |
| `docs/alur-phase/5.pelaporan/alur_laporan_honor.md` | 3 tautan `../../app/...` + klaim `resetTable()` yang usang |
| `docs/alur-phase/2.perencanaan/alur_fase_perencanaan.md` | 3 tautan sibling salah + password fallback tercantum |
| `docs/alur-phase/3.persiapan/alur_fase_persiapan.md` | 2 tautan sibling salah |
| `docs/alur-phase/alur_role_switcher.md` | Path `CetakDokumenController` salah + roadmap usang |
| `docs/README.md` | Path OpenAPI salah + banyak entri hilang |
| `docs/plan/aktivitas-pengguna-logging-plan.md` | Status "belum ada kode" padahal sudah diimplementasi |
| `docs/plan/keterkaitan-alur-phase-dan-plan.md` | Status logging aktivitas masih ROADMAP |
| `docs/sso/rencana-notifikasi-push-ws1-portal.md` | Header DIBATALKAN vs §1.2 yang berargumen push |

---

## 4. Kronologi & Forensik Dokumen

Audit dilakukan dengan urutan berikut:

1. **Inventarisasi** seluruh file `.md`, `.yml`, dan koleksi API di `docs/`.
2. **Pembacaan** dokumen alur fase, plan, SSO, API, dan laporan investigasi.
3. **Verifikasi silang** klaim dokumen terhadap kode aktual, antara lain:
   - `ApprovalHonorKeuangan::updatedActiveTab()` — tidak memanggil `resetTable()`; justru mempertahankan filter.
   - `GlobalActivityObserver` — terdaftar di `AppServiceProvider` dan memiliki test suite.
   - `RoleSwitcherDropdown::impersonateUser()` — anti-nested dan blokir `SUPER_ADMIN` sudah aktif.
   - `BaseActivityTransformer` — mencatat `impersonated_by` saat impersonasi.
   - `User::organizationId()/organizationIds()` — **belum** membaca `simulated_org_id`.
   - `ApprovalDeadlineHelper::getHolidayDates()` — sumber hari libur yang dipakai `AnggaranTambahanHelper` (bukan `HariLiburHelper` yang tidak ada).
4. **Pemindaian tautan** menggunakan *link checker* terhadap 146 tautan internal.
5. **Perbaikan** tautan, status, kredensial, dan indeks.
6. **Verifikasi ulang** hingga 0 tautan rusak.

Pola kerusakan tautan yang ditemukan:

- **Relative path kurang satu level** — file di subfolder `alur-phase/1.desain/` menautkan `event_transition.md` seolah berada di folder yang sama.
- **Relative path kurang dua level** — `budget_phase.md` memakai `../app/` padahal seharusnya `../../app/`.
- **Relative path kurang tiga level** — `alur_laporan_honor.md` memakai `../../app/` padahal seharusnya `../../../app/`.
- **Path absolut `file:///`** — tidak portabel dan rentan rusak saat struktur folder berubah.

---

## 5. Analisis Akar Masalah (RCA)

### 5.1 Tautan rusak

1. **Tidak ada validasi tautan otomatis** di CI/pre-commit, sehingga kesalahan *relative path* lolos.
2. **Pemindahan file ke subfolder fase** tidak diikuti pembaruan tautan sibling.
3. **Penggunaan path absolut `file:///...`** membuat tautan terikat ke satu mesin pengembang (telah dibersihkan pada audit ini — lihat §6.6).

### 5.2 Status usang

1. Dokumen ditulis sebagai *plan* dan tidak diperbarui setelah implementasi selesai.
2. Tidak ada penanda "terakhir diverifikasi" pada dokumen teknis.
3. `docs/plan/keterkaitan-alur-phase-dan-plan.md` sebagai dokumen koordinasi tidak selalu diperbarui bersamaan dengan penyelesaian plan.

### 5.3 Kontradiksi & duplikasi

1. Dua panduan SSO tumbuh paralel tanpa penetapan dokumen kanonis.
2. Rencana notifikasi push sudah diputuskan **PULL**, tetapi isi §1.2 masih berargumen untuk **PUSH** tanpa banner historis.
3. Tiga file walkthrough (final, parsial, template) bercampur tanpa penanda status.

### 5.4 Kredensial di dokumen

1. Password default dan email akun disalin dari seeder ke dokumen operasional.
2. Contoh payload API memuat password default yang sama.

### 5.5 Versioning dokumentasi

1. Pola `.gitignore` `/docs/*` + *allowlist* membuat folder `plan/`, `sso/`, `devops/`, dan `utils/` tidak ter-versioning.
2. Indeks utama tetap menautkan folder-folder tersebut, sehingga **clone baru akan memiliki tautan mati**.

### 5.6 Drift terminologi peran

1. Istilah `YAYASAN` dan `PENGURUS_YAYASAN` sama-sama digunakan; keduanya ada di sistem dan sama-sama di-bypass oleh `QueryUtils`, tetapi tidak selalu disebut bersamaan di dokumen panduan.

---

## 6. Solusi & Tindakan Perbaikan

### 6.1 Perbaikan Tautan (39 temuan → 0)

| File | Perbaikan | Jumlah |
|---|---|---:|
| `docs/alur-phase/budget_phase.md` | `../app/` → `../../app/` | 23 |
| `docs/api/dokumen/README.md` | `file:///...` → path relatif (`../collections/...`, `webhook_sync_api.md`, dst.) | 5 |
| `docs/alur-phase/5.pelaporan/alur_laporan_honor.md` | `../../app/` → `../../../app/` | 3 |
| `docs/alur-phase/2.perencanaan/alur_fase_perencanaan.md` | Sibling → `../event_transition.md`, `../1.desain/...`, `../5.pelaporan/...` | 3 |
| `docs/alur-phase/3.persiapan/alur_fase_persiapan.md` | Sibling → `../2.perencanaan/...`, `../event_transition.md` | 2 |
| `docs/alur-phase/1.desain/alur_fase_desain.md` | `event_transition.md` → `../event_transition.md` | 1 |
| `docs/alur-phase/3.persiapan/alur_pengajuan_anggaran_tambahan.md` | `HariLiburHelper` (tidak ada) → `ApprovalDeadlineHelper::getHolidayDates()` | 1 |
| `docs/alur-phase/alur_role_switcher.md` | `CetakDokumenController.php` → `Cetak/CetakDokumenController.php` | 1 |

### 6.2 Sinkronisasi Status & Konten

| File | Perubahan |
|---|---|
| `docs/alur-phase/5.pelaporan/alur_laporan_honor.md` | Klaim `updatedActiveTab() → resetTable()` diganti dengan perilaku aktual (filter-preserving, `flushCachedTableRecords()`), merujuk `ApprovalHonorKeuangan.php:130–146` dan AGENTS.md §12. |
| `docs/plan/aktivitas-pengguna-logging-plan.md` | Status diubah menjadi **SELESAI/TERIMPLEMENTASI** dengan bukti observer, resource, dan test suite. |
| `docs/plan/keterkaitan-alur-phase-dan-plan.md` | Dua baris status logging aktivitas diubah dari ROADMAP menjadi SELESAI. |
| `docs/alur-phase/alur_role_switcher.md` | Ditambahkan status implementasi 5 pilar: Pilar 2 selesai; Pilar 3 sebagian; Pilar 1, 4, 5 belum. Klaim integrasi `User` model dikoreksi. |
| `docs/sso/rencana-notifikasi-push-ws1-portal.md` | Banner historis ditambahkan; judul §1.2 ditandai "(Usulan Historis — Dibatalkan)". |

### 6.3 Keamanan Kredensial

| File | Perubahan |
|---|---|
| `docs/alur-phase/alur_role_pengurus_yayasan.md` | Nilai password default pada tabel profil akun disamarkan. |
| `docs/alur-phase/2.perencanaan/alur_fase_perencanaan.md` | Nilai fallback password pada referensi kode dihapus dari dokumen. |
| `docs/api/collections/ws2_ekskur_binpres.yml` | Contoh password pada payload login diganti dengan placeholder `"********"`. |
| `docs/api/collections/Yakobus Kurikulum API.yml` | Contoh password pada payload login diganti dengan placeholder `"********"`. |

> **Catatan:** Penyamaran dokumen **bukan** pengganti rotasi password di lingkungan produksi. Rekomendasi rotasi dicantumkan di §8.

### 6.4 Indeks & Navigasi

| File | Perubahan |
|---|---|
| `docs/README.md` | Path OpenAPI diperbaiki ke `docs/api/collections/openapi_ws1.yml`; ditambahkan bagian **Dokumen Lintas Fase**, entri `api/collections/README.md`, plan yang hilang, dokumen SSO, laporan 2026-10-14 & 2026-10-20, serta bagian **DevOps**; catatan versioning `.gitignore` ditambahkan. |
| `docs/reports-investigations/README.md` | Baris laporan 2026-10-20 ditambahkan; pola nama `YYYY-MM-DD-laporan-audit-*.md` didokumentasikan. |

### 6.5 Penandaan Arsip/Draft

| File | Perubahan |
|---|---|
| `docs/sso/panduan-integrasi-aplikasi-dengan-sso.md` | Banner **ARSIP/DUPLIKAT** menunjuk `panduan-implementasi-client-sso.md` sebagai acuan aktif. |
| `docs/alur-phase/Walkthrough_Record_2026-09-09_Step1-4.md` | Banner **DRAFT PARSIAL**; URL nyasar di tabel dihapus. |
| `docs/alur-phase/ori_Walkthrough_Record_2026-09-09.md` | Banner **TEMPLATE ASLI** (arsip). |
| `docs/alur-phase/Walkthrough_Record_2026-09-09.md` | Ditambahkan tautan ke dua draf terkait. |

### 6.6 Portabilitas Path Lokal (Follow-up 2026-10-20)

Seluruh **163 path absolut lokal** (berisi drive dan folder workspace di mesin pengembang) di **18 file** dikonversi menjadi tautan relatif portabel:

| Kelompok File | File | Tautan |
|---|---:|---:|
| `AGENTS.md` | 1 | 13 |
| `docs/alur-phase/` | 9 | 102 |
| `docs/plan/` | 4 | 26 |
| `docs/api/` | 2 | 10 |
| `docs/reports-investigations/` | 1 | 10 |
| `docs/devops/` | 1 | 2 |
| **Total** | **18** | **163** |

- Konversi otomatis: 162 tautan; 1 tautan `CetakDokumenController` di `AGENTS.md` diperbaiki manual ke path yang benar sekaligus dibuat relatif.
- Nama file berspasi tetap valid menggunakan encoding `%20` (mis. `Yakobus%20Kurikulum%20API.yml`).
- Verifikasi: pencarian pola path absolut drive lokal pada seluruh file teks menghasilkan **0 kecocokan**.

---

## 7. Hasil Verifikasi & Bukti Pengujian

### 7.1 Link Checker

| Tahap | File | Tautan | Rusak |
|---|---:|---:|---:|
| Sebelum perbaikan | 68 | 146 | **39** |
| Setelah perbaikan tautan & status | 69 | 186 | **0** |
| Setelah konversi path absolut → relatif | 69 | 336 | **0** |
| Verifikasi seluruh Markdown (termasuk `AGENTS.md` & folder lokal) | 71 | 349 | **0** |

File tanpa tautan masuk turun dari **26** menjadi **1** (`docs/README.md` itu sendiri, yang wajar sebagai akar indeks).

### 7.2 Verifikasi Kode

- `ApprovalHonorKeuangan::updatedActiveTab()` (baris 130–146) — mempertahankan `tableFilters`, tidak memanggil `resetTable()`.
- `AppServiceProvider` baris 97 — `GlobalActivityObserver::register()`.
- `tests/Feature/AktivitasPengguna/` (4 file) dan `tests/Unit/AktivitasPengguna/` (1 file) — tersedia.
- `RoleSwitcherDropdown::impersonateUser()` — anti-nested (`session()->has('impersonator_id')`) dan blokir target `SUPER_ADMIN`.
- `BaseActivityTransformer` baris 111 — `impersonated_by` dari sesi.
- `User::organizationId()/organizationIds()` — tidak membaca `simulated_org_id` (Pilar 1 belum).
- Tidak ada lagi path absolut lokal; pencarian pola path drive lokal pada seluruh file teks → **0 kecocokan**.

### 7.3 Catatan Pengujian

Perubahan ini **murni dokumentasi** dan tidak menyentuh kode di `app/`. Karena itu, test suite PHP tidak dijalankan. Perubahan aplikasi yang belum di-commit di branch `dev` tidak disentuh.

---

## 8. Rekomendasi Lanjutan

### P1 — Segera

1. **Putuskan kebijakan versioning** untuk `docs/plan/`, `docs/sso/`, `docs/devops/`, dan `docs/utils/`. Saat ini folder tersebut tidak ikut ter-commit, sehingga tautan dari indeks utama akan mati pada clone baru. Opsi: `git add -f` folder tersebut, atau ubah `.gitignore` menjadi allowlist yang lebih longgar.
2. **Rotasi password default** akun operasional (`pengurus_yayasan`, `purchasing`, akun hasil `CreateUserForEmployee`) di lingkungan produksi — penyamaran dokumen tidak menghapus risiko.
3. **Tambahkan link checker ke CI/pre-commit** agar tautan rusak tidak menumpuk kembali, dan **larang path absolut `file:///`** (wajib path relatif).

### P2 — Jangka Menengah

4. **Satukan panduan SSO** menjadi satu dokumen kanonis; arsipkan/hapus duplikat.
5. **Buat folder `docs/arsip/`** untuk snapshot historis (`*-flow-analysis.md`, walkthrough lama, rencana yang dibatalkan).
6. **Seragamkan terminologi peran** `YAYASAN` vs `PENGURUS_YAYASAN` di seluruh dokumen dan `AGENTS.md` §8.
7. **Tambahkan header "Terakhir diverifikasi"** pada dokumen teknis yang rawan usang.
8. **Tambahkan test/guard** yang memverifikasi seluruh file `PanduanRegistry` ada dan dapat dirender.

### P3 — Jangka Panjang

9. **Lint Markdown** (markdownlint) dan **generate indeks otomatis** dari front-matter.
10. **Pisahkan dokumentasi aktif vs arsip** secara eksplisit di struktur folder.
11. **Audit PII** pada koleksi Postman/OpenAPI — `HR Yakobus.postman_collection.json` memuat contoh data pegawai riil (NIK, NPWP, telepon, alamat) yang sebaiknya dianonimkan.

---

## 9. Lampiran

### A. Ringkasan Temuan Awal

- 68 file Markdown (~12.900 baris), 146 tautan internal.
- 39 tautan rusak; 26 file tanpa tautan masuk.
- 2 panduan SSO ~870 baris dengan tumpang tindih tinggi.
- 3 file walkthrough saling tumpang tindih.
- Kredensial default tercantum di dokumen dan contoh API.
- 163 path absolut lokal (drive + folder workspace) pada 18 file, termasuk `AGENTS.md`.
- Folder `plan/`, `sso/`, `devops/`, `utils/` tidak ter-versioning.

### B. File yang Diubah pada Audit Ini

**Dokumen root & tracked:** `AGENTS.md`, `docs/README.md`, `docs/alur-phase/1.desain/alur_fase_desain.md`, `docs/alur-phase/2.perencanaan/alur_fase_perencanaan.md`, `docs/alur-phase/3.persiapan/alur_fase_persiapan.md`, `docs/alur-phase/3.persiapan/alur_pengajuan_anggaran_tambahan.md`, `docs/alur-phase/5.pelaporan/alur_laporan_honor.md`, `docs/alur-phase/alur_filter_terpusat.md`, `docs/alur-phase/alur_proker_markers.md`, `docs/alur-phase/alur_role_manajemen.md`, `docs/alur-phase/alur_role_pengurus_yayasan.md`, `docs/alur-phase/alur_role_purchasing.md`, `docs/alur-phase/alur_role_switcher.md`, `docs/alur-phase/alur_unified_notification_center.md`, `docs/alur-phase/alur_webhook_sync_data.md`, `docs/alur-phase/budget_phase.md`, `docs/alur-phase/Walkthrough_Record_2026-09-09.md`, `docs/alur-phase/Walkthrough_Record_2026-09-09_Step1-4.md`, `docs/alur-phase/ori_Walkthrough_Record_2026-09-09.md`, `docs/api/collections/README.md`, `docs/api/collections/ws2_ekskur_binpres.yml`, `docs/api/collections/Yakobus Kurikulum API.yml`, `docs/api/dokumen/README.md`, `docs/api/dokumen/webhook_sync_api.md`, `docs/reports-investigations/README.md`, `docs/reports-investigations/2026-10-14-laporan-penyelesaian-dan-perbaikan-cash-in-7kaih.md`.

**Dokumentasi lokal (ignored):** `docs/devops/supervisor-guide.md`, `docs/plan/aktivitas-pengguna-logging-plan.md`, `docs/plan/gap-analysis-dan-roadmap-fitur-enterprise.md`, `docs/plan/keterkaitan-alur-phase-dan-plan.md`, `docs/plan/log-viewer-opcodesio-plan.md`, `docs/plan/switcher-role-user-plan.md`, `docs/sso/panduan-integrasi-aplikasi-dengan-sso.md`, `docs/sso/rencana-notifikasi-push-ws1-portal.md`.

**File baru:** `docs/reports-investigations/2026-10-20-laporan-audit-dokumentasi.md`.
