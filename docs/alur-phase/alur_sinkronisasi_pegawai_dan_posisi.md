# Alur Sinkronisasi Data Pegawai & Penugasan Posisi (WS-4 -> WS-1)

Dokumen ini mendefinisikan arsitektur, strategi pencocokan (*matching*), struktur basis data relasional, serta siklus hidup pembaruan (*Smart Upsert & Prune*) untuk data **Pegawai (`employee`)** dan **Daftar Jabatan/Penugasan (`employee_positions`)** dari **Workspace 4 (HR / Kepegawaian)** ke **Workspace 1 (WS-1)**.

---

## 1. Konteks Bisnis & Latar Belakang

Sistem WS-1 membutuhkan informasi data pegawai yang akurat dan terkini untuk mendukung berbagai proses operasional:
1. **Penyusunan Panitia & SDM Kegiatan**: Identifikasi peran dan ketersediaan pegawai.
2. **Pengajuan & Rekapitulasi Honor**: Pelatih ekstrakurikuler, pembina bina prestasi, juri, dan narasumber.
3. **Alur Approval Dokumen (Proker & LPJ)**: Menentukan hierarki penugasan struktural (Wakasek, Kepala Unit, Koordinator).
4. **Hak Akses & Multi-Unit Tenant**: Pegawai yang ditugaskan di lebih dari satu unit (contoh: SMP dan SMA sekaligus).

Pada sistem WS-4 (HR), terdapat dua tingkatan data:
* **Entitas Induk Pegawai**: Data demografis, NIK/Kode Pegawai, email, nomor HP, status aktif, status ikatan kerja, dan unit utama.
* **Array Posisi/Penugasan (`positions`)**: Daftar seluruh jabatan/tugas yang dipegang pegawai, mencakup jabatan struktural, tugas tambahan, pelatih ekskul, bina prestasi, dan piket.

---

## 2. Diagram Alur Sinkronisasi (Mermaid)

```mermaid
flowchart TD
    A[Trigger Webhook WS-4 / Manual Sync] --> B[Fetch Data Pegawai dari WS-4 API]
    B --> C{Loop Setiap Pegawai}
    
    C --> D[Multi-Tier Employee Matcher]
    D -->|Tier 1: id_employee_ws4| E[Record Ditemukan]
    D -->|Tier 2: employee_id / NIK| E
    D -->|Tier 3: email| E
    D -->|Tier 4: nama + unit| E
    D -->|Tidak Ditemukan| F[Create Record Baru]

    E --> G[Update Data Pegawai: is_active, employment_status, dsb.]
    F --> G

    G --> H[Sync Pivot Multi-Unit: branch_assignments -> employee_organization]
    
    H --> I{Apakah Pegawai Memiliki Array positions?}
    I -->|Tidak| M[Next Pegawai]
    I -->|Ya| J[Loop Setiap Posisi Penugasan]

    J --> K[Upsert Record ke tabel employee_positions]
    K --> L[Prune: Hapus Posisi Lama yang Dihapus di HR]
    L --> M

    M --> N{Masih Ada Pegawai?}
    N -->|Ya| C
    N -->|Tidak| O[Selesai & Log Output]
```

---

## 3. Strategi Pencocokan Multi-Tier (Multi-Tier Matcher)

Untuk mencegah duplikasi data dan memastikan data *existing* di produksi tetap utuh tanpa merusak relasi `id` lokal, service `SyncEmployeeFromApi` menggunakan strategi pencocokan berjenjang:

| Prioritas (Tier) | Kriteria Pencocokan | Deskripsi |
|---|---|---|
| **Tier 1** | `id_employee_ws4` | Pencocokan utama menggunakan Primary Key unik dari sistem WS-4. |
| **Tier 2** | `employee_id` (NIK/Kode) | Pencocokan nomor induk/kode unik pegawai. Jika `employee_code` bernilai `null` (contoh: pelatih luar/PKS), fallback menggunakan ID unik string `(string) $employeeData['id']`. |
| **Tier 3** | `email` | Pencocokan berdasarkan alamat email unik pegawai (jika terdaftar). |
| **Tier 4** | `nama` + `unit` | Pencocokan berbasis nama lengkap dan unit sekolah (TK, SD, SMP, SMA, YAYASAN). |

---

## 4. Struktur Database & Skema Relasional

### A. Tabel `employee` (Induk)
Menyimpan identitas pegawai dan status kepegawaian umum:
* `id`: Primary Key lokal (auto-increment) untuk relasi internal WS-1.
* `id_employee_ws4`: ID integer unik dari WS-4 (`unsignedBigInteger`, indexed, nullable).
* `employee_id`: String NIK / kode pegawai (atau string fallback ID).
* `nama`: Nama lengkap pegawai.
* `job_position`: Jabatan utama (dipetakan dari `main_job_position` WS-4).
* `job_level`: Level jabatan utama (dipetakan dari `main_job_level` WS-4).
* `unit`: Unit organisasi utama (dipetakan dari `main_branch` WS-4).
* `is_active`: Status keaktifan pegawai (`boolean`, default `true`).
* `employment_status`: Status ikatan kerja (`string`, nullable: `PKWTT`, `PKWT`, `PKS`, `Magang`, `Outsourcing`).

### B. Tabel `employee_positions` (Normalisasi Penugasan Posisi)
Menyimpan seluruh riwayat jabatan struktural, tugas tambahan, pelatih ekskul, dan piket:
* `id`: Primary Key lokal.
* `id_employee`: Foreign Key ke `employee.id` (`onDelete('cascade')`).
* `ws4_position_id`: ID posisi unik dari WS-4 (indexed).
* `job_name`: Nama jabatan (contoh: `GURU`, `SATPAM`, `KOORDINATOR SECURITY`).
* `job_type`: Kategori tipe penugasan (indexed: `Struktural`, `Ekstrakurikuler`, `Bina Prestasi Akademik`, `Bina Prestasi Non-Akademik`, `Tugas Tambahan`, `Piket`, `Non Guru`).
* `job_level_name`: Level jabatan penugasan (contoh: `WAKASEK`, `KOORDINATOR`, `KARYAWAN BIASA`).
* `branch_name`: Unit penugasan posisi (contoh: `SMP`, `SMA`, `YAYASAN`).
* `is_additional`: Penanda tugas tambahan (`boolean`, indexed).
* `assignment_percentage`: Persentase beban kerja (`integer`, default `100`).
* `mpp_status`: Status persetujuan MPP (`Sudah Approve`, `Belum Approve`).
* `status`: Status keaktifan posisi (`Aktif`).
* `effective_start` & `effective_end`: Masa berlaku SK/Penugasan.

### C. Tabel Pivot `employee_organization` (Multi-Unit)
Menghubungkan pegawai dengan banyak unit organisasi (`$employee->organizations()`):
* Dipetakan otomatis dari array `branch_assignments` pada payload WS-4.

---

## 5. Mekanisme Smart Upsert & Prune pada Posisi

Setiap kali sinkronisasi dijalankan:
1. **Upsert Posisi**:
   ```php
   EmployeePosition::updateOrCreate(
       [
           'id_employee'     => $employee->id,
           'ws4_position_id' => $pos['id'],
       ],
       [ ...attribute payload... ]
   );
   ```
2. **Prune (Pembersihan)**:
   Sistem mengumpulkan seluruh `ws4_position_id` yang aktif pada payload. Entri lama di database milik pegawai bersangkutan yang tidak lagi tercantum di HR akan dihapus secara otomatis:
   ```php
   $employee->positions()->whereNotIn('ws4_position_id', $syncedWs4PosIds)->delete();
   ```

---

## 6. Antarmuka Filament Admin Panel

1. **Daftar Pegawai (`EmployeesTable`)**:
   * Badge status ikatan kerja (`PKWTT`: Success, `PKWT`: Info, `PKS`: Warning).
   * Icon status aktif (`is_active`).
   * Filter cepat berdasarkan `is_active` (`TernaryFilter`) dan `employment_status` (`SelectFilter`).
2. **Relation Manager Jabatan (`PositionsRelationManager`)**:
   * Sub-tabel interaktif **"Daftar Jabatan & Penugasan (WS-4)"** pada halaman Pegawai.
   * Visualisasi badge tipe penugasan (`Struktural`: Merah/Danger, `Ekskul`: Kuning/Warning, `Binpres`: Hijau/Success, `Tugas Tambahan`: Biru/Info).
   * Menampilkan beban kerja (`%`), status MPP, dan filter berdasarkan unit penugasan.
