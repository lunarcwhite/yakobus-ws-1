# Contoh Teknis Pedoman Agent

Dokumen pendukung [AGENTS.md](../../AGENTS.md). **Wajib dibaca** saat mengubah memoization Eloquent atau preservasi filter Filament. Ketentuan rinci tetap berlaku sebagai bagian pedoman repository. Pemindahan tidak mengubah prioritas atau kewajiban pengujian. Contoh test filter lolos lint; runtime belum terverifikasi.

## Memoization Eloquent

6. **Standar Properti Memoization/Cache pada Model Eloquent vs Kolom Fisik (Anti-Pollution Attributes)**:
   - **Bahaya Penugasan Properti Dinamis Tanpa Deklarasi**:
     - Jika sebuah properti PHP tidak dideklarasikan secara eksplisit di dalam class Model Eloquent, penugasan nilai dinamis (misal: `$record->cachedQuartal = $val` atau `$record->_workingDaysCount = 4`) akan ditangkap oleh magic method Eloquent `__set()`.
     - Method `__set()` secara otomatis memasukkan properti tersebut ke dalam array internal model `$this->attributes['properti'] = $val`.
     - Akibatnya, Eloquent menganggap properti ini sebagai kolom database riil yang telah dimodifikasi (*dirty attribute* via `$record->isDirty(...) === true`).
     - Ketika model disimpan (melalui `$record->save()`, `$record->update()`, lifecycle hook Filament `beforeSave()`, atau callback `action()` pada tombol submit Filament), Eloquent menyertakan atribut tersebut ke dalam query SQL:
       ```sql
       -- Contoh kasus 1: cachedQuartal pada edit TanggalPelaksanaanKegiatan
       UPDATE `tanggal_pelaksanaan_kegiatan` SET ..., `cachedQuartal` = ..., ... WHERE `id` = 664
       
       -- Contoh kasus 2: _workingDaysCount pada submit PengajuanPencairanAnggaran
       UPDATE `pengajuan_pencairan_anggarans` SET `status_approval` = 1, `submitted_at` = ..., `_workingDaysCount` = 4 WHERE `id` = 212
       ```
     - Database MySQL akan melempar fatal error:
       ```
       SQLSTATE[42S22]: Column not found: 1054 Unknown column 'cachedQuartal' in 'field list'
       SQLSTATE[42S22]: Column not found: 1054 Unknown column '_workingDaysCount' in 'field list'
       ```
     - Selain itu, pemanggilan `$record->toArray()` (misal pada `->fillForm(fn($record) => $record->toArray())` atau duplikasi data seperti `TanggalPelaksanaanKegiatanDesain::create($attributes)`) akan ikut membawa atribut non-kolom tersebut dan berpotensi merusak insert/update tabel lain.
   - **Aturan Wajib (SOP) untuk Properti Memoization / In-Memory Cache**:
     1. **Wajib Deklarasi Properti Eksplisit pada Model Class**:
        Setiap kali menambahkan properti in-memory cache / memoization pada model Eloquent, **WAJIB** mendeklarasikannya sebagai properti publik eksplisit di dalam class Model target:
        ```php
        // Pada TanggalPelaksanaanKegiatan.php
        class TanggalPelaksanaanKegiatan extends Model
        {
            public ?\Illuminate\Support\Collection $unfinishedPlanningActivitiesCache = null;
            public mixed $cachedQuartal = null;
            public ?bool $isPlanningSelesaiCache = null;
            public mixed $_memoizedTanggalTerdekat = null;
        }

        // Pada PengajuanPencairanAnggaran.php
        class PengajuanPencairanAnggaran extends Model
        {
            public ?int $_workingDaysCount = null;
        }

        // Pada LinimasaProgramKerja.php & LinimasaEventFrekuensi.php
        class LinimasaProgramKerja extends Model
        {
            public ?int $_daysLeft = null;
        }
        ```
        Dengan deklarasi properti publik ini, PHP langsung mengakses properti kelas tanpa memicu `__set()` Eloquent, sehingga properti **tidak akan pernah masuk ke `$attributes`**, tidak pernah berstatus *dirty*, tidak masuk ke `toArray()`, dan tidak akan pernah mencemari query `UPDATE`/`INSERT`.
     2. **Penerapan Sanitasi / Defense-in-Depth pada Helper & Table Methods**:
        Pada method atau helper yang melakukan memoization (contoh: `getQuartalForRecord()`, `getWorkingDaysCountForRecord()`, `isPlanningSelesai()`, `getTanggalTerdekat()`), selalu lakukan pembersihan defensif jika atribut tersebut sempat masuk ke `$attributes`:
        ```php
        if ($record->offsetExists('_workingDaysCount')) {
            $record->offsetUnset('_workingDaysCount');
        }
        ```
        Serta batasi penugasan nilai hanya jika properti tersebut telah dideklarasikan di class target:
        ```php
        if ($record instanceof PengajuanPencairanAnggaran || property_exists($record, '_workingDaysCount')) {
            $record->_workingDaysCount = $count;
        }
        ```
     3. **Pembersihan pada Filament Form Save Hook (`beforeSave()`) & Action Callbacks**:
        - Jika sebuah hook Filament (seperti `beforeSave()`) memanggil helper sebelum penyimpanan record, pastikan atribut virtual dibersihkan sebelum `$record->save()` dieksekusi:
          ```php
          $record->offsetUnset('cachedQuartal');
          $record->offsetUnset('isPlanningSelesaiCache');
          $record->offsetUnset('_memoizedTanggalTerdekat');
          ```
        - Jika tombol aksi tabel (seperti `Action::make('submit')`) mengevaluasi memoization pada closure `disabled()` atau `tooltip()` sebelum user menekan submit, bersihkan atribut virtual sebelum memanggil `$record->update([...])`:
          ```php
          Action::make('submit')
              ->disabled(fn($record) => $this->getWorkingDaysCountForRecord($record) < $batasHari)
              ->action(function ($record, $livewire) {
                  $record->offsetUnset('_workingDaysCount');
                  $record->update([
                      'submitted_at' => now(),
                      'status_approval' => StatusApprovalPencairanAnggaran::DIAJUKAN_KE_FINANCE,
                  ]);
                  ...
              })
          ```

   - **Checklist Kewaspadaan: Cara Mengenali & Mencegah Kasus Serupa (Early Warning System)**:
     Setiap pengembang dan AI Agent **WAJIB** mewaspadai tanda-tanda berikut saat memodifikasi model, tabel, atau helper:

     > [!CAUTION]
     > **Tanda Bahaya Utama (The Trigger Pattern)**:
     > Kapan pun Anda menulis kode yang menugaskan nilai sementara ke objek model Eloquent dengan format:
     > ```php
     > $record->cachedXxx = $val;
     > $record->_workingDaysCount = $val;
     > $record->isXxxDone = $val;
     > ```
     > **ALARM BAHAYA HARUS LANGSUNG MENYALA!** Model Eloquent Laravel **TIDAK SAMA** dengan objek PHP biasa (`stdClass`). Menugaskan properti tanpa deklarasi class akan langsung memicu magic method `__set()` yang menjadikannya *dirty column* di `$record->attributes`.

     1. **Karakteristik & Gejala Error yang Wajib Diwaspadai**:
        - Terjadi error `SQLSTATE[42S22]: Column not found: 1054 Unknown column '...' in 'field list'`.
        - Error muncul **BUKAN saat SELECT**, melainkan saat:
          - Menekan tombol **Simpan** pada form edit (`EditRecord::save()`).
          - Menekan tombol aksi tabel Filament yang memanggil `$record->update([...])` (misal: Submit, Approve, Reject).
          - Eksekusi duplikasi record via `$record->toArray()` (misal: `DesainModel::create($record->toArray())`).
        - Nama kolom yang error di SQL persis sama dengan nama variabel/properti sementara yang dibuat di helper atau closure tabel (contoh: `cachedQuartal`, `_workingDaysCount`, `_daysLeft`, `isPlanningSelesaiCache`).

     2. **Penyebab Sering Lolos di Unit Test Lokal (False Positive Trap)**:
        - Di unit test lokal, developer sering kali hanya menguji output kalkulasi helper secara terisolasi (`expect(Helper::get($record))->toBe(...)`) **tanpa menguji pemanggilan `->update()` atau `->save()` setelahnya**.
        - Akibatnya, query SQL `UPDATE` tidak pernah dieksekusi saat test berjalan di SQLite, sehingga bug fatal ini lolos ke produksi dan baru meledak ketika pengguna nyata menekan tombol simpan/submit di MySQL.

     3. **SOP 4 Langkah Cepat Pencegahan (Quick Action Checklist)**:
        Sebelum melakukan commit pada kode yang melibatkan memoization / properti sementara di `$record`:
        - [ ] **Langkah 1 (Model Class)**: Buka model Eloquent target, deklarasikan properti publik nyata di class model (contoh: `public mixed $cachedQuartal = null;`, `public ?int $_workingDaysCount = null;`).
        - [ ] **Langkah 2 (Helper / Sanitasi)**: Di method helper, tambahkan sanitasi `$record->offsetUnset('namaProperti')` jika sempat masuk ke attributes.
        - [ ] **Langkah 3 (Action Callback)**: Di callback action Filament, tambahkan `$record->offsetUnset('namaProperti')` sebelum memanggil `$record->update([...])`.
        - [ ] **Langkah 4 (Unit Test)**: Selalu sertakan test case yang memanggil `$record->update([...])` setelah helper dievaluasi untuk memastikan `expect($record->getAttributes())->not->toHaveKey('namaProperti')`.

---

## 12. Standar Preservasi Filter Tabel Filament (Anti-Filter Reset Policy)

Untuk mencegah hilangnya filter tabel yang sedang aktif digunakan pengguna (seperti filter Bulan, Unit, Tipe/Sumber, Status Transport, dsb.) saat berpindah tab status atau saat sistem selesai menarik/menyegarkan data di latar belakang, seluruh halaman tabel Filament kustom **WAJIB** mematuhi aturan berikut:

### A. Bahaya Pemanggilan `resetTable()` Bawaan Filament
Trait bawaan Filament `Filament\Tables\Concerns\InteractsWithTable` mendefinisikan method `resetTable()` sebagai berikut:
```php
public function resetTable(): void
{
    $this->bootedInteractsWithTable();

    $this->resetTableFiltersForm(); // <-- DESTRUKTIF: Mereset seluruh formulir filter pengguna ke default/kosong

    $this->resetPage();

    $this->flushCachedTableRecords();
}
```
> [!CAUTION]
> **DILARANG KERAS** memanggil `$this->resetTable()` jika tujuan Anda hanya menyegarkan baris data tabel (*refresh table*) atau berpindah tab tampilan! Pemanggilan `resetTable()` akan menghapus seluruh isian filter pencarian dan dropdown pengguna di properti `$this->tableFilters`.

### B. Skenario yang Sering Menjadi Korban Bug
1. **Perpindahan Tab Status (`updatedActiveTab()`)**:
   Pengguna sedang memfilter data (misal: Unit SMA dan Bulan September), lalu mengklik tab *Approved* atau *Belum Ter-Rekap*. Jika `updatedActiveTab()` memanggil `resetTable()`, seluruh filter yang dipilih pengguna mendadak terhapus.
2. **Pasca-Sinkronisasi & Background Job (`checkSyncStatus()`)**:
   Ketika background job penarikan data (seperti WS-2 fix-data/sync) selesai dan polling Livewire (`wire:poll`) mengevaluasi `checkSyncStatus()`, memanggil `resetTable()` akan menghapus filter tepat di hadapan pengguna yang sedang menunggu data dimuat.
3. **Pasca-Impor Data / Bulk Action**:
   Setelah eksekusi penarikan atau perubahan data massal, data tabel perlu di-*refresh* tanpa mengorbankan filter yang sedang aktif.

### C. Pola Baku: Filter-Safe Table Refresh & Dynamic Tab Switching

Untuk menjamin data tabel ter-load dengan benar sekaligus menjaga filter pengguna tetap utuh, terapkan tiga pilar arsitektur berikut:

1. **Wajib Menggunakan Closure pada `$table->query(...)` untuk Tab Dinamis**:
   - **DILARANG** mengoper objek Eloquent Builder statis langsung ke `$table->query($query)` jika kondisi query bergantung pada properti Livewire dinamis seperti `$this->activeTab`.
   - **Penyebab**: Pada siklus hidup Livewire, metode `table()` dievaluasi saat *booting* sebelum Livewire memperbarui nilai properti publik `$activeTab`. Jika menggunakan objek Builder statis, query akan terkunci secara permanen pada nilai tab sebelumnya.
   - **WAJIB**: Bungkus pembentukan query di dalam Closure agar selalu dievaluasi dinamis setiap kali Filament mengambil record:
   - Nilai tab wajib berasal dari daftar yang diizinkan. Tolak nilai kosong/tidak dikenal secara eksplisit sebelum query dieksekusi; jangan menghapus filter status atau memilih tab pengganti diam-diam. Guard ini harus tetap berlaku saat properti publik Livewire dimodifikasi langsung, bukan hanya saat `selectTab()` dipanggil.
     ```php
     public function table(Table $table): Table
     {
         return $table
             ->query(function () {
                 $query = PengajuanHonor::query()->with(['honorable']);

                 match ($this->activeTab) {
                     'Pending' => $query->where('status_approval', StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT),
                     'Approved' => $query->where('status_approval', StatusApprovalProposal::DIAPPROVE_FINANCE)->whereNotNull('rekap_honor_per_orang_id'),
                     'Belum Ter-Rekap' => $query->where('status_approval', StatusApprovalProposal::DIAPPROVE_FINANCE)->whereNull('rekap_honor_per_orang_id'),
                     'Rejected' => $query->where('status_approval', StatusApprovalProposal::DIREJECT_FINANCE),
                     default => throw new \InvalidArgumentException('Tab status tidak dikenal.'),
                 };

                 return $query;
             })
             ->striped()
             ...;
     }
     ```

2. **Pola Standar Perpindahan Tab (`updatedActiveTab` & `selectTab`)**:
   Saat berpindah tab, re-boot tabel agar seluruh konfigurasi aksi/kolom terbarui, namun **simpan dan pulihkan kembali filter pengguna**:
   ```php
   public function updatedActiveTab(): void
   {
       $activeFilters = $this->tableFilters ?? [];

       if (isset($this->table)) {
           // 1. Re-boot struktur tabel untuk tab baru
           $this->bootedInteractsWithTable();

           // 2. Pulihkan filter aktif agar tidak terhapus
           if (!empty($activeFilters)) {
               $this->tableFilters = $activeFilters;
               $this->getTableFiltersForm()->fill($activeFilters);
           }

           // 3. Bersihkan seleksi centang, kembalikan ke halaman 1, dan flush cache baris
           $this->deselectAllTableRecords();
           $this->resetPage();
           $this->flushCachedTableRecords();
       }
   }

   public function selectTab(string $tab): void
   {
       $this->activeTab = $tab;
       $this->updatedActiveTab();
   }
   ```

3. **Pencegahan DOM Morphing Artifacts di Blade (`wire:key`)**:
   Pada file Blade, selalu gunakan `wire:click="selectTab('{{ $tabKey }}')"` dan bungkus tabel dengan `wire:key` yang terikat ke `$activeTab`:
   ```blade
   <x-filament::tabs class="mb-4">
       @foreach ($this->getTabs() as $tabKey => $tab)
       <x-filament::tabs.item
           :active="$activeTab === $tabKey"
           wire:click="selectTab('{{ $tabKey }}')"
           :icon="$tab->getIcon()"
           :badge="$tab->getBadge()">
           {{ $tabKey }}
       </x-filament::tabs.item>
       @endforeach
   </x-filament::tabs>

   {{-- Render Tabel dengan key terisolasi per tab --}}
   <div wire:key="approval-honor-table-{{ $activeTab }}">
       {{ $this->table }}
   </div>
   ```
   *Manfaat:* Livewire 3 akan me-mount tabel secara bersih saat berpindah tab tanpa terjebak artefak diffing DOM (seperti baris lama yang tertinggal atau status collapse grouping yang rusak).

4. **Pola Standar Pasca-Sinkronisasi / Impor Data (`checkSyncStatus` / `importData`)**:
   Ketika data baru selesai diproses di latar belakang, muat ulang data database dengan filter pengguna yang tetap utuh:
   ```php
   if (isset($this->table)) {
       $this->deselectAllTableRecords();
       $this->flushCachedTableRecords();
   }
   ```

### D. Wajib Guard `isset($this->table)`
Properti `$table` pada trait `InteractsWithTable` dideklarasikan sebagai *typed property* (`protected Table $table`).
- Jika method tabel seperti `deselectAllTableRecords()`, `resetPage()`, atau `flushCachedTableRecords()` dipanggil sebelum Livewire mem-boot tabel (misalnya saat pengujian unit test yang hanya menginisialisasi `$page = new ApprovalHonorKeuangan()`), PHP akan melempar fatal error:
  `Typed property ...::$table must not be accessed before initialization`.
- **WAJIB**: Selalu bungkus manipulasi tabel dengan pengecekan `if (isset($this->table))` agar aman dieksekusi di seluruh siklus hidup Livewire maupun Unit Test.

### E. Opsi Persistensi Filter ke Sesi Browser (`persistFiltersInSession`)
Jika suatu tabel mengharuskan filter pengguna tetap tersimpan bahkan ketika pengguna me-refresh browser (F5) atau bernavigasi ke menu lain lalu kembali:
```php
return $table
    ->persistFiltersInSession()
    ->filters([ ... ]);
```

### F. Aturan Wajib Pengujian (Preservasi Filter dengan Tabel Aktif)
Setiap halaman yang mengelola tab atau background sync **WAJIB** menguji preservasi filter pada tabel yang sudah diinisialisasi. Gunakan `Livewire::test(...)` untuk pengujian lifecycle/render, atau boot tabel secara eksplisit untuk pengujian terarah. Test dengan `new Halaman()` tanpa boot tabel hanya menguji guard dan **tidak cukup** membuktikan preservasi filter.

Contoh pengujian terarah untuk `ApprovalHonorKeuangan` di bawah membutuhkan fixture database, pengguna dengan role `KEUANGAN` yang sudah login, dan cache test terisolasi pada setup test. Referensi setup: [`Ws2HonorFixDataServiceTest.php`](../../tests/Unit/Honor/Ws2HonorFixDataServiceTest.php). Import kelas yang dipakai pada tingkat file:
```php
use App\Enums\StatusApprovalProposal;
use App\Filament\Pages\Honor\ApprovalHonorKeuangan;

test('filter tetap aktif saat tab berubah dan sinkronisasi selesai pada tabel aktif', function () {
    $user = auth()->user();
    expect($user)->not->toBeNull();
    expect($user->hasRole('KEUANGAN'))->toBeTrue();

    $page = new ApprovalHonorKeuangan();
    $page->bootedInteractsWithTable();
    expect($page->getTable())->toBeInstanceOf(\Filament\Tables\Table::class);

    $filters = [
        'bulan' => ['value' => '8'],
        'unit' => ['value' => 'SMA'],
    ];
    $page->tableFilters = $filters;

    expect($page->activeTab)->toBe('Pending');
    expect($page->getTable()->getQuery()->getBindings())
        ->toContain(StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT->value);

    $page->selectTab('Approved');
    expect($page->activeTab)->toBe('Approved');
    expect($page->getTable()->getQuery()->getBindings())
        ->toContain(StatusApprovalProposal::DIAPPROVE_FINANCE->value);
    expect($page->tableFilters)->toBe($filters);

    $cacheKey = "ws2_sync_status_{$user->id}";
    cache()->put($cacheKey, [
        'status' => 'completed',
        'type' => 'fix_data',
        'total' => 5,
    ], 600);

    try {
        $page->isSyncing = true;
        $page->checkSyncStatus();

        expect($page->isSyncing)->toBeFalse();
        expect(cache()->has($cacheKey))->toBeFalse();
        expect($page->tableFilters)->toBe($filters);
    } finally {
        cache()->forget($cacheKey);
    }
});
```

- Untuk membuktikan hasil query terfilter, sertakan fixture record yang cocok dan tidak cocok, lalu periksa record yang tampil melalui test Livewire/Filament; pemeriksaan `tableFilters` dan binding query di atas belum membuktikan hasil render atau isi data.
- Jika halaman memiliki background sync, panggil handler penyelesaiannya dengan status cache/job terminal yang nyata dalam fixture. Test pergantian tab saja tidak boleh diberi label mencakup sync.
- Test tabel aktif wajib mendeteksi penghapusan filter saat refresh. Test guard sebelum boot boleh tetap ada sebagai test tambahan.
- Sertakan test tab tidak valid (kosong dan nilai tak dikenal) dengan memodifikasi `activeTab` secara langsung lalu mengevaluasi query tabel. Pastikan terjadi penolakan eksplisit sebelum record diambil, bukan query tanpa filter status; semua tab sah tetap harus menghasilkan filter status yang benar.

---

