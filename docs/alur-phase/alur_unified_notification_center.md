# Alur & Arsitektur Unified Notification Center (Pusat Notifikasi & Tindakan Topbar)

> **Dokumen Terkait:**  
> - Roadmap Enterprise: [docs/plan/gap-analysis-dan-roadmap-fitur-enterprise.md](../plan/gap-analysis-dan-roadmap-fitur-enterprise.md)  
> - Peta Relasi Dokumen: [docs/plan/keterkaitan-alur-phase-dan-plan.md](../plan/keterkaitan-alur-phase-dan-plan.md)  
> - Standar Arsitektur & Styling: [AGENTS.md](../../AGENTS.md)  
> - Service Backend: [`App\Services\Notification\NotificationHubService`](../../app/Services/Notification/NotificationHubService.php)  
> - Komponen Livewire: [`App\Livewire\Topbar\UnifiedNotificationCenter`](../../app/Livewire/Topbar/UnifiedNotificationCenter.php)  
> - Blade View & Drawer: [`unified-notification-center.blade.php`](../../resources/views/livewire/topbar/unified-notification-center.blade.php)  

---

## 1. Latar Belakang & Masalah Arsitektur Lama

Sebelum konsolidasi, header panel Filament memuat **23 komponen Livewire notifikasi terpisah** di dalam file [`topbar-notifications.blade.php`](../../resources/views/filament/components/topbar-notifications.blade.php). Kondisi tersebut memicu sejumlah inefisiensi kritis:

1. **Overhead Siklus Hidup Livewire (Server Cost)**: Setiap request halaman me-mount 23 class Livewire independen secara paralel.
2. **Query Flooding Database**: 25 s/d 40+ query SQL dieksekusi hanya untuk menghitung badge notifikasi di header, meskipun seluruh data bernilai 0.
3. **Cluttered UI**: Pengguna dengan peran ganda atau manajerial melihat deretan 5 hingga 10 ikon kecil berwarna-warni yang membingungkan.
4. **Maintenance Debt**: Terdapat 46 file terpisah (23 PHP + 23 Blade) tanpa struktur desain yang seragam.

---

## 2. Arsitektur Baru: Unified Notification Hub & Instant Client-side Drawer

Sistem baru menyatukan seluruh aliran notifikasi ke dalam **1 Komponen Livewire Tunggal** dengan antarmuka **Slide-over Drawer (panel samping kanan)** yang didukung oleh caching terpusat dan pemfilteran instan di sisi peramban (*client-side filtering* via Alpine.js):

```mermaid
graph TD
    User([Pengguna / Browser]) -->|Buka Halaman Filament| Topbar[Topbar Header]
    Topbar --> UNC[UnifiedNotificationCenter Component]
    
    subgraph "Siklus Page Load & Cache Terpusat"
        UNC -->|Ambil Data Notifikasi| NHS[NotificationHubService::getItems & getCounts]
        NHS -->|Cache 30 Detik| Cache[(Cache Key: user_notif_items_{id}_{role}_{org})]
        Cache -.->|Koleksi 50 Notifikasi Siap Pakai| UNC
    end

    subgraph "Interaksi Instan Pengguna (0ms Latency - Bebas Loading)"
        User -->|1. Klik Ikon Lonceng| Drawer[Buka Drawer Instan via Alpine.js]
        User -->|2. Klik Tab Kategori| Filter[Filter Kartu Instan via Alpine x-show]
        User -->|3. Tutup Drawer / Klik Luar / ESC| Close[Tutup Drawer Instan 0ms]
    end

    subgraph "Sinkronisasi Manual"
        User -->|Klik Tombol Refresh Header| Sync[Sinkronisasi Manual ke Database via wire:click='$refresh']
    end

    Drawer --> CTA[Tombol CTA Langsung ke Resource View / Edit]
```

Untuk event berstatus **Nonaktif**, Pusat Notifikasi hanya menampilkan kartu **Status Nonaktif Event** kepada PIC terkait atau Super Admin sesuai cakupan yang berlaku. Kartu ini berlaku selama tujuh hari berdasarkan waktu terakhir event diperbarui. Persetujuan, perbaikan, diskusi, dan pengingat operasional yang terkait langsung dengan event tersebut disembunyikan.

### Karakteristik Utama Arsitektur:
- **Zero-Latency Client-Side Interaction (Bebas Loading Server)**:
  - Buka/tutup drawer dan perpindahan tab kategori (**Semua**, **Persetujuan**, **Catatan & Diskusi**, **Perlu Perbaikan**, **Pengingat**) berlangsung **100% instan di browser via Alpine.js** dalam hitungan 0 milidetik tanpa round-trip HTTP atau animasi loading yang memperlambat.
  - Kartu notifikasi disaring secara dinamis menggunakan ekspresi Alpine `x-show="activeTab === 'all' || activeTab === item.category"`.
- **Caching Terpusat (Shared Cache 30 Detik)**:
  - Seluruh notifikasi dikumpulkan dan disimpan dalam cache berbasis user, active role, dan organisasi (`user_notif_items_{id}_{role}_{org}`) selama 30 detik.
  - Setelah perubahan status event tersimpan, revisi cache ikut berubah agar refresh drawer dan badge membaca status terbaru.
  - Nilai hitungan badge (`getCounts`) dihitung langsung dari koleksi cache yang sama, sehingga tidak terjadi eksekusi query SQL berulang.
- **Tombol Refresh Manual**:
  - Disediakan tombol refresh di header drawer dengan animasi spin yang halus untuk menyinkronkan data secara langsung dari server saat diperlukan.
- **Vanilla CSS Murni (Light & Dark Mode)**:
  - Seluruh tata letak kartu, badge kontras, dan animasi menggunakan Vanilla CSS ter-scope dengan CSS custom properties (`--unc-*`), tanpa dependensi utilitas framework eksternal dan bebas dari scrollbar kaku OS.
- **Isolasi Organisasi & Anti-IDOR Ketat**:
  - Seluruh query disaring melalui [`QueryUtils::applyAccessControl()`](../../app/Utils/Database/QueryUtils.php) dan verifikasi `$user->organizationIds()`.

---

## 3. Matriks 4 Kategori & Pemetaan 23 Komponen Lama

Seluruh 23 komponen lama dipetakan ke dalam 4 kategori bisnis utama:

| Kategori Baru | Komponen Lama yang Dilebur | Sumber Model Data | Target Role |
|---|---|---|---|
| **1. Persetujuan (*Approvals*)** | • `ProjectDiajukanNotification`<br>• `ProjectReportDiajukanNotification`<br>• `NotificationEventProposal`<br>• `NotificationBudgetProposal`<br>• `NotificationSubmittedPerencanaan`<br>• `NotificationPencairanAnggaran`<br>• `NotificationLpjApproval`<br>• `NotificationApprovalHonorKepalaUnit`<br>• `NotificationApprovalHonorKeuangan`<br>• `ActivityApprovalNotification`<br>• `NotificationDeactivation` | • `ProgramKerja` (StatusApproval::DIAJUKAN)<br>• `approvalProjectReport`<br>• `ApprovalProposal` (DIAJUKAN / pendingFinance)<br>• `TanggalFrekuensiPelaksanaanProject` (SUBMITTED)<br>• `PengajuanPencairanAnggaran` (DIAJUKAN_KE_FINANCE)<br>• `ApprovalLpj` (DIAJUKAN / DIAPPROVE_KU)<br>• `PengajuanHonor` (DIAJUKAN / DIAPPROVE_KU)<br>• `PenjadwalanAktivitasApproval`<br>• `TanggalPelaksanaanKegiatan` (NEED_APPROVAL) | `KEPALA_UNIT`, `KEUANGAN`, `PLH`, `SUPER_ADMIN` |
| **2. Catatan & Diskusi (*Reviews*)** | • `UnifiedReviewNotification` (Unread replies & pending revisions)<br>• `BalasanRevisiPLHNotification`<br>• `BalasanRevisiKepalaUnitNotification`<br>• `RevisiProgramKerjaNotification` | • `ReviewNote` (via `ReviewNoteService`)<br>• `BalasanRevisiProgramKerja` (status = 1)<br>• `RevisiProgramKerja` (Aktif / Catatan ED) | PIC, Reviewer, `KEPALA_UNIT`, `PLH` |
| **3. Perlu Perbaikan (*Revisions*)** | • `ProjectRejectedNotification`<br>• `ProjectReportRejectedNotification`<br>• `NotificationRejectedProposal`<br>• `NotificationRejectedPerencanaan`<br>• `NotificationRejectedPencairan`<br>• `NotificationRejectedHonor` | • `ProgramKerja` (showInRejectedNotification)<br>• `approvalProjectReport` (DIREJECT_*)<br>• `ApprovalProposal` (DIREJECT_*)<br>• `TanggalFrekuensiPelaksanaanProject` (REJECTED)<br>• `PengajuanPencairanAnggaran` (DIREJECT_FINANCE)<br>• `ApprovalLpj` (DIREJECT_*)<br>• `HonorNonEkskur` (DIREJECT_*) | `PIC`, `PIC_EVENT`, `UNIT` |
| **4. Pengingat (*Reminders*)** | • `NotificationSubmitLpj` (Batas H+30)<br>• Hasil Deaktivasi Event | • `TanggalFrekuensiPelaksanaanProject` (selesai & belum LPJ)<br>• `TanggalPelaksanaanKegiatan` (APPROVED/REJECTED dalam 7 hari) | `PIC`, `PIC_EVENT`, `YAYASAN` |

Catatan matriks: eskalasi proposal ke ED/Yayasan (`pendingED` / `pendingYayasan`) berada di kategori **Persetujuan**, bukan Pengingat, karena merupakan item yang menunggu keputusan PLH/Yayasan. Program Kerja `DIAJUKAN` hanya untuk Kepala Unit dan `DIAJUKAN_KE_PLH` hanya untuk PLH (keduanya untuk SUPER_ADMIN/mode gabungan).

### Approval-Only untuk PLH (Executive Director) dan KEUANGAN (Finance)

Ketika peran aktif pengguna adalah `PLH` atau `KEUANGAN` — termasuk simulasi SUPER_ADMIN dan pengguna yang hanya memiliki satu role tersebut — `NotificationHubService::getItems()` hanya mengembalikan kategori Persetujuan dan Catatan & Diskusi yang terkait langsung dengan antrean persetujuan peran tersebut:

- Kategori Perlu Perbaikan dan Pengingat (termasuk notifikasi sistem database) tidak dimuat sama sekali, sehingga badge dan jumlah pada drawer mengikuti pembatasan yang sama.
- Catatan diskusi (`ReviewNote`) hanya tampil bila dokumen notable sedang berada pada tahap persetujuan peran aktif: LPJ `DIAPPROVE_KEPALA_UNIT` / proposal `pendingFinance` untuk Finance; LPJ/proposal `pendingED` dan Program Kerja `DIAJUKAN_KE_PLH` untuk PLH. Notable di luar pemetaan tersebut fail-closed (disembunyikan). Balasan revisi PLH tetap tampil sebagai antrean review PLH.
- Undangan Kolaborasi tidak dibuatkan kartu untuk PLH karena tombol approve/reject PLH memang dinonaktifkan; untuk KEUANGAN perilaku tidak berubah.
- Mode Semua Peran (ALL) pada pengguna multi-role tidak dibatasi dan tetap menampilkan seluruh kategori sesuai role yang dimiliki.
- Tab Perlu Perbaikan dan Pengingat disembunyikan di drawer untuk konteks approval-only.

Sumber tunggal tetap `NotificationHubService`; banner dashboard Kepala Unit/Keuangan membaca koleksi yang sama, sehingga paritas Pusat Notifikasi dan banner terjaga.

---

## 4. Struktur Kode & Implementasi Teknis

### A. Service Layer (`NotificationHubService`)
Lokasi: [`app/Services/Notification/NotificationHubService.php`](../../app/Services/Notification/NotificationHubService.php)

- **Caching Ber-TTL Singkat (15 Detik)**:
  ```php
  $cacheKey = "user_notif_counts_{$user->id}_{$activeRole}_{$orgId}";
  return Cache::remember($cacheKey, 15, function () use ($user) {
      ...
  });
  ```
- **Defensive Schema Checks**: Seluruh query block diproteksi dengan `Schema::hasTable(...)` untuk menjamin keamanan saat modular testing maupun proses migrasi database.
- **DTO Koleksi Terstandarisasi**: Setiap item mengembalikan format array seragam:
  ```php
  [
      'id' => 'prop-diajukan-12',
      'category' => 'approval',
      'type_label' => 'Proposal Event',
      'title' => 'Nama Kegiatan',
      'subtitle' => 'Unit: SMA • PIC: Budi',
      'status_label' => 'Proposal Diajukan',
      'status_color' => 'warning', // warning, info, danger, gray
      'icon' => 'heroicon-o-document-text',
      'timestamp' => Carbon::now(),
      'date' => 'Hari ini 14:30',
      'url' => TanggalPelaksanaanKegiatanResource::getUrl('view', ['record' => 12]),
      'action_label' => 'Review Proposal',
  ]
  ```

### B. Livewire Component (`UnifiedNotificationCenter`)
Lokasi: [`app/Livewire/Topbar/UnifiedNotificationCenter.php`](../../app/Livewire/Topbar/UnifiedNotificationCenter.php)

- Mengelola state `$isOpen` (Slide Drawer) dan `$activeTab` (`all`, `approval`, `review`, `revision`, `reminder`).
- Terhubung dengan listener global:
  ```php
  protected $listeners = [
      'refreshNotifications' => '$refresh',
      'openNotificationCenter' => 'openDrawer',
  ];
  ```

### C. Blade View & Drawer Styling
Lokasi: [`resources/views/livewire/topbar/unified-notification-center.blade.php`](../../resources/views/livewire/topbar/unified-notification-center.blade.php)

- Menggunakan Alpine.js untuk transisi geser horizontal (`transform: translateX(100%)` ke `translateX(0)`).
- Mendukung Dark Mode Filament via selector `.dark .unc-wrapper`.

---

## 5. Dampak Penghematan & Benchmark Kinerja

| Parameter Metrik | Sebelum Konsolidasi | Sesudah Konsolidasi | Efisiensi |
|---|:---:|:---:|:---:|
| **Komponen Livewire di Topbar** | 23 komponen | **1 komponen** | **-95.6%** |
| **Query SQL saat First Load** | 25 – 40 query | **1 query count / 0 (cache hit)** | **-96%** |
| **Ukuran DOM Header** | ~80 KB | **~6 KB** | **-92.5%** |
| **Tampilan Visual Header** | Puluhan icon kecil acak | **1 Lonceng Bersih & Elegan** | Bersih & Terpadu |

---

## 6. Panduan Pengembang: Menambahkan Tipe Notifikasi Baru

Untuk menambahkan notifikasi baru di masa depan:
1. Buka file [`NotificationHubService.php`](../../app/Services/Notification/NotificationHubService.php).
2. Tentukan kategori yang sesuai:
   - Butuh persetujuan $\rightarrow$ tambahkan di method `getApprovalItems(User $user)`.
   - Diskusi / catatan $\rightarrow$ tambahkan di method `getReviewItems(User $user)`.
   - Dokumen ditolak / perlu revisi $\rightarrow$ tambahkan di method `getRevisionItems(User $user)`.
   - Pengingat batas waktu / SLA $\rightarrow$ tambahkan di method `getReminderItems(User $user)`.
3. Gunakan method `$items->push([...])` dengan struktur standar (sertakan `id`, `category`, `type_label`, `title`, `url`, `action_label`).
4. **Tidak perlu membuat file Livewire baru atau Blade view baru**, notifikasi otomatis muncul di dalam Slide Drawer.

## Event Tambahan (2026-11-16)

Kategori Persetujuan mencakup Event Tambahan melalui EventTambahanApprovalQueue: Kepala Unit untuk pengajuan unitnya yang MENUNGGU_KEPALA_UNIT, ED/PLH untuk MENUNGGU_ED. Kartu Tinjau Event Tambahan menuju detail resource dengan ACL yang sama. Antrean juga digunakan badge resource dan pop-up dashboard Kepala Unit. Arsip/project tidak layak dikecualikan. Perubahan status service membatalkan cache antrean melalui revision setelah commit. Lihat [alur Event Tambahan](alur_event_tambahan.md).

Event Tambahan berstatus ditolak juga masuk kategori Perlu Perbaikan bagi akun pengaju berizin UNIT/PIC. Kartu menampilkan alasan penolakan terbaru dan tautan Perbaiki Pengajuan. Sumber alasan sama dengan detail pengajuan, berasal dari riwayat keputusan; kartu hilang setelah pengajuan ulang dan tidak dibagikan ke akun/unit lain.

## Konsolidasi Popup Banner Dashboard (2026-11-28)

Popup banner persetujuan di Dashboard ([`KepalaUnitNotificationBanner`](../../app/Livewire/KepalaUnit/KepalaUnitNotificationBanner.php) untuk peran `KEPALA_UNIT` dan [`KeuanganNotificationBanner`](../../app/Livewire/Keuangan/KeuanganNotificationBanner.php) untuk peran `KEUANGAN`) kini mengambil data langsung dari [`NotificationHubService::getBannerApprovalItems()`](../../app/Services/Notification/NotificationHubService.php) yang membaca koleksi ter-cache `getItems($user, 'approval')`:
- Seluruh pengecualian event nonaktif (`StatusActiveEvent::NON_ACTIVE`), kontrol akses unit (`QueryUtils::getAllowedOrganizationIds()` & `QueryUtils::applyAccessControl()`), serta daftar tipe persetujuan (termasuk Laporan Project, Anggaran Tambahan, LPJ Keuangan, dan Undangan Kolaborasi) konsisten 100% dengan Pusat Notifikasi.
- Sementara itu, [`MonitoringEventBanner`](../../app/Livewire/Monitoring/MonitoringEventBanner.php) tetap berdiri sendiri karena menampilkan daftar pemantauan 3 event berjalan terdekat untuk `PIC`/`PIC_EVENT`, bukan item persetujuan/notifikasi.
