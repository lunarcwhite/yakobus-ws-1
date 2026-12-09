# Investigasi error `Call to a member function isCanEdit() on null` pada Relation Manager Honor

- Tanggal: 9 Desember 2026, Asia/Jakarta.
- Pemicu: stacktrace produksi (`userId` 56) `Error: Call to a member function isCanEdit() on null at HonorNonEkskurRelationManager.php:650` melalui `mountAction`.
- Status: akar masalah terverifikasi lokal; kode diperbaiki; pemicu persis di produksi (recordKey kosong vs record sudah terhapus) belum terbukti dari stacktrace saja.
- Modul: Tahap Persiapan/Pelaporan honor — `HonorNonEkskurRelationManager`, `PengajuanPencairanAnggaranRelationManager`, `PengajuanAnggaranTambahanRelationManager`.

## Ringkasan Eksekutif

Error bukan berasal dari `HonorNonEkskur::isCanEdit()`. Closure `visible()` pada DeleteAction mengasumsikan `$record` selalu terikat. Saat Filament me-mount action lewat Livewire `mountAction`, Filament memeriksa `isDisabled()` → `isHidden()` → evaluasi closure `visible()` sebelum modal dibuka. Jika pada request itu record tidak terikat (context `recordKey` kosong, atau record tidak lagi ditemukan pada query tabel terfilter), closure menerima `null` dan PHP melempar `Error` alih-alih Filament menghentikan mount secara graceful. Perbaikan membuat closure evaluasi action (visible/disabled/tooltip) fail-closed terhadap record null: action sembunyi atau disabled, tanpa crash dan tanpa mutasi.

## Identifikasi Data & Entitas Terdampak

| Entitas | Keterangan |
|---|---|
| `rincian_honor` (`HonorNonEkskur`) | Record target Delete/Edit/Submit pada Relation Manager honor non-ekskur; tidak ada perubahan data. |
| `pengajuan_pencairan_anggaran` | Relation Manager sibling dengan pola closure sama. |
| `pengajuan_anggaran_tambahan` | Relation Manager sibling dengan pola closure sama. |
| Pengguna produksi | `userId` 56 pada stacktrace; identitas dan record spesifik tidak tersedia dalam laporan. |

Tidak ada query, migrasi, atau koreksi data yang dilakukan pada investigasi ini.

## Kronologi & Forensik

Stacktrace produksi menunjukkan urutan berikut:

1. Request Livewire `update` memanggil `RelationManager->mountAction()` (`HonorNonEkskurRelationManager`).
2. `InteractsWithActions::mountAction()` memeriksa `$action->isDisabled()` (`vendor/filament/actions/src/Concerns/InteractsWithActions.php:129`).
3. `isDisabled()` memanggil `isHidden()` (`CanBeDisabled.php:24`), lalu `isHiddenInGroup()` mengevaluasi closure `visible` (`CanBeHidden.php:34-43`).
4. Closure pada baris 650 — `fn($record) => $record->isCanEdit()` — dievaluasi dengan `$record` null.

Bukti lokal: mengambil action `delete` dari tabel manager lalu memanggil `isVisible()` tanpa record terikat menghasilkan error yang sama persis. Render tabel normal tidak memicu error karena Blade meng-clone action per record dan menyetel `record($record)` sebelum pemeriksaan visibilitas.

Dua jalur yang membuat record null saat mount, keduanya berakhir pada titik yang sama:

- Context `recordKey` tidak terkirim pada request `mountAction`, sehingga `resolveTableAction()` tidak mengikat record (`InteractsWithActions.php:591-594`).
- `recordKey` terkirim, tetapi record sudah terhapus atau keluar dari query terfilter di antara render dan klik (misalnya klik Delete ganda, tab lain, atau pengguna lain menghapus baris yang sama), sehingga `getFilteredTableQuery()->find($key)` mengembalikan null (`HasRecords.php:195`).

Payload request produksi tidak tersedia, sehingga jalur mana yang terjadi pada insiden userId 56 tidak dapat dibuktikan dari stacktrace saja. Keduanya diperlakukan sama oleh perbaikan: evaluasi closure tanpa record harus fail-closed, bukan crash.

## Analisis Akar Masalah (RCA)

- `HonorNonEkskur::isCanEdit()` (`app/Models/HonorNonEkskur.php:136-150`) sendiri sudah null-safe terhadap relasi `pengajuanHonor`. Sumber error adalah closure pemanggil, bukan model.
- Closure `visible()`, `disabled()`, dan `tooltip()` pada record actions mengasumsikan `$record` selalu ada. Asumsi itu tidak dijamin Filament: closure yang sama dievaluasi ulang pada jalur mount dengan record yang dapat bernilai null.
- `disabled()` bahkan dievaluasi sebelum `visible()` pada `mountAction`. Pada dua Relation Manager sibling, closure `disabled()`/`tooltip()` Submit meneruskan `$record` ke `PencairanLpjLockService::isPencairanLocked()` / `isAnggaranTambahanLocked()` yang bertipe model konkret, sehingga record null melempar `TypeError`, bukan hanya `Error` pada akses properti.
- Dua Relation Manager sibling juga mengakses `status_approval->isCanEdit()`; `status_approval` dapat bernilai null pada record tanpa status, sehingga guard harus mencakup dua lapis (`$record?->status_approval?->...`).

## Solusi & Tindakan Perbaikan

Semua perubahan hanya pada closure evaluasi presentasi record actions; handler bisnis, query, state machine, dan otorisasi server tidak berubah.

1. `HonorNonEkskurRelationManager.php` — Edit (647), Delete (650), Submit (715):
   `fn($record) => $record?->isCanEdit() ?? false`; tooltip Submit mengembalikan `null` bila record kosong.
2. `PengajuanPencairanAnggaranRelationManager.php` — lihat_invoice (554), Edit (591), koreksiTanggalPelaksanaan (596), Delete (626), Submit visible (636), Submit disabled (637, guard `return true`), Submit tooltip (644, guard `return null`), Approve (699), Reject (727):
   pola `$record?->status_approval?->isCanEdit() ?? false`, `$record && ...` pada visible berbasis role, dan guard eksplisit pada disabled/tooltip.
3. `PengajuanAnggaranTambahanRelationManager.php` — lihat_invoice (372), Edit (385), Delete (391), Submit visible (400), Submit disabled (401), Submit tooltip (408): pola yang sama.

Fail-closed (`?? false`, disabled `true`, tooltip `null`) dipilih secara sadar: tanpa record, action tidak boleh tampil atau berjalan. Bentuk permisif seperti `?? true` dan penelanan exception kosong dilarang oleh kebijakan zero-fallback. Perbaikan terpusat pada factory tabel juga ditolak karena factory tidak boleh mengubah semantik `visible()` per action, dan akar masalah berada pada asumsi closure aplikasi terhadap `$record`.

Kanal hilir (Bagian 14): ketiga Relation Manager tidak memiliki ekspor/cetak yang membaca closure ini; perubahan hanya membuat mount dengan record hilang berhenti secara graceful alih-alih 500. Tidak ada perubahan menu/pengalaman pengguna pada jalur normal, sehingga tidak diperlukan pengumuman Apa yang Baru.

## Hasil Verifikasi & Bukti Pengujian

Test-first (RED → GREEN) pada `tests/Feature/Tables/RecordActionNullRecordTest.php`: evaluasi closure nyata melalui API publik action (`isVisible()`, `isDisabled()`, `getTooltip()`) pada tabel asli ketiga manager.

- Sebelum fix: 4 test gagal dengan error yang sama dengan produksi (`isCanEdit() on null`, akses properti pada null di lihat_invoice, status_approval null); 3 test kontrol positif lulus.
- Sesudah fix: 7 test lulus (28 assertions). Skenario: tanpa record semua action evaluasi sembunyi/disabled dan tooltip null; record draft/pending tetap visible; record honor sudah submit dan record pencairan tanpa status tetap tersembunyi.
- Baseline sebelum fix: `TableActionsPresentationTest` + `HonorBudgetOptionsTest` lulus (14 tests).
- Targeted sesudah fix: gabungan `TableActionsPresentationTest`, `HonorBudgetOptionsTest`, `PengajuanPencairanApprovalFlowTest`, `StatusApprovalPencairanAnggaranEnumTest` lulus (25 tests, 177 assertions); `PicTableReadabilityTest` lulus penuh (352 tests, 2169 assertions) karena file tersebut membangun konfigurasi tabel ketiga manager.
- Full suite sesudah fix: `php artisan test` lulus 2424 tests / 16056 assertions (2670,80 detik), tanpa failure/error.

Batas verifikasi: pengujian memakai evaluasi action tanpa Livewire mount penuh dan data in-memory, bukan halaman terautentikasi produksi. Jalur mount dengan record valid tetap ditanggung test presentasi aksi yang sudah ada; klik Delete kedua pada record yang sudah terhapus secara manual di browser produksi belum diverifikasi visual.
