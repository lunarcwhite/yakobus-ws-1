<?php

namespace App\Filament\Resources\UpdateAnggaranProgramKerjas\Pages;

use App\Filament\Resources\ProgramKerjas\ProgramKerjaResource;
use App\Filament\Resources\TanggalPelaksanaanKegiatans\TanggalPelaksanaanKegiatanResource;
use App\Filament\Resources\UpdateAnggaranProgramKerjas\UpdateAnggaranProgramKerjaResource;
use App\Models\AnggaranProgramKerja;
use App\Models\UpdateAnggaranProgramKerja;
use App\Traits\HandlesDraftAction;
use Filament\Actions\Action;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class CreateUpdateAnggaranProgramKerja extends CreateRecord
/**
 * DISCLAIMER:
 *
 *
 * TUGAS CLASS INI UNTUK UPDATE AnggaranProgramKerja DAN BUAT DATA LAMA-NYA KE UpdateAnggaranProgramKerja
 * YANG MASUK KE TABEL UpdateAnggaranProgramKerja ADALAH DATA LAMA SEBELUM FILLED FORM DI EDIT
 * DAN SETELAH FILLED FORM DI EDIT, DATA BARU MENGEDIT DATA DARI AnggaranProgramKerja
 */
{
    use HandlesDraftAction;

    public $idProgramKerja;

    public $tanggalPelaksanaanKegiatan;

    protected static ?string $title = 'Update Anggaran Program Kerja';

    protected static ?string $breadcrumb = 'Update';

    protected static string $resource = UpdateAnggaranProgramKerjaResource::class;

    protected static bool $canCreateAnother = false;

    protected function getCreateFormAction(): Action
    {
        return parent::getCreateFormAction()
            ->label('Update')
            ->icon('heroicon-m-check-circle'); // Optional: add a nice icon
    }

    public function mount(): void
    {
        parent::mount();

        // 1. Get IDs from URL
        $this->idProgramKerja = request()->query('programKerja');
        $this->tanggalPelaksanaanKegiatan = request()->query('tanggalPelaksanaanKegiatan');

        // 2. Fetch the flat original data, including relationships to know the category
        $originalBudgets = AnggaranProgramKerja::with('itemAnggaran.kategoriItemAnggaran')
            ->where('id_program_kerja', $this->idProgramKerja)
            ->where('id_tanggal_pelaksanaan_kegiatan', $this->tanggalPelaksanaanKegiatan)
            ->get();

        if ($originalBudgets->isEmpty()) {
            // Fill just the parent IDs if there's no data yet
            $this->form->fill([
                'id_program_kerja' => $this->idProgramKerja,
                'id_tanggal_pelaksanaan_kegiatan' => $this->tanggalPelaksanaanKegiatan,
            ]);

            return;
        }

        // 3. Transform flat data into the Nested Repeater structure
        $budgetCategoryArray = [];

        // Group by Kategori ID
        $groupedByCategory = $originalBudgets->groupBy(function ($budget) {
            return $budget->itemAnggaran->kategori_item_anggaran_id ?? null;
        });

        foreach ($groupedByCategory as $idKategori => $kategoriRecords) {
            $itemsArray = [];

            // Group by Item ID within the category
            $groupedByItem = $kategoriRecords->groupBy('id_item_anggaran');

            foreach ($groupedByItem as $idItem => $itemRecords) {
                $budgetLineArray = [];

                foreach ($itemRecords as $record) {
                    // Populate the lowest level repeater (budgetLine)
                    $budgetLineArray[] = [
                        'id_anggaran_program_kerja' => $record->id, // Important: keep original ID to track updates
                        'harga_satuan' => $record->harga_satuan,
                        'keterangan' => $record->keterangan,
                        'q1_kuantitas' => $record->q1_kuantitas,
                        'id_satuan_kuantitas' => $record->id_satuan_kuantitas,
                        'q2_frekuensi' => $record->q2_frekuensi,
                        'id_satuan_frekuensi' => $record->id_satuan_frekuensi,
                        'q3_volume' => $record->q3_volume,
                        'id_satuan_volume' => $record->id_satuan_volume,
                    ];
                }

                // Populate the middle level repeater (items)
                $itemsArray[] = [
                    'id_item_anggaran' => $idItem,
                    'id_sumber_dana' => $itemRecords->first()->id_sumber_dana, // Sumber dana is at the item level in your form
                    'budgetLine' => $budgetLineArray,
                ];
            }

            // Populate the top level repeater (budgetCategory)
            $budgetCategoryArray[] = [
                'id_kategori_item_anggaran' => $idKategori,
                'items' => $itemsArray,
            ];
        }

        // 4. Fill the form!
        $this->form->fill([
            'id_program_kerja' => $this->idProgramKerja,
            'id_tanggal_pelaksanaan_kegiatan' => $this->tanggalPelaksanaanKegiatan,
            'budgetCategory' => $budgetCategoryArray,
        ]);
    }

    protected function handleRecordCreation(array $data): Model
    {
        DB::beginTransaction();

        try {
            $submittedLineIds = [];

            // 1. Kumpulkan semua ID data lama yang dikirimkan dari form
            $submittedOriginalIds = [];
            foreach ($data['budgetCategory'] ?? [] as $category) {
                foreach ($category['items'] ?? [] as $item) {
                    foreach ($item['budgetLine'] ?? [] as $line) {
                        if (!empty($line['id_anggaran_program_kerja'])) {
                            $submittedOriginalIds[] = $line['id_anggaran_program_kerja'];
                        }
                    }
                }
            }

            // 2. [OPTIMASI] Ambil data lama & status backup SEKALIGUS dari database
            // Mengubah query di dalam perulangan menjadi satu query di luar
            $existingRecords = AnggaranProgramKerja::whereIn('id', $submittedOriginalIds)->get()->keyBy('id');

            $existingBackups = UpdateAnggaranProgramKerja::whereIn('id_anggaran_program_kerja', $submittedOriginalIds)
                ->pluck('id_anggaran_program_kerja')
                ->toArray();

            // 3. PROSES DATA (Update & Create)
            foreach ($data['budgetCategory'] ?? [] as $category) {
                foreach ($category['items'] ?? [] as $item) {
                    foreach ($item['budgetLine'] ?? [] as $line) {

                        $originalId = $line['id_anggaran_program_kerja'] ?? null;

                        if ($originalId && $existingRecords->has($originalId)) {
                            $submittedLineIds[] = $originalId;
                            $oldData = $existingRecords->get($originalId);

                            // BACKUP OLD DATA (Hanya jika belum pernah di-backup)
                            if (!in_array($oldData->id, $existingBackups) && $oldData->input_phase === 'Desain') {
                                UpdateAnggaranProgramKerja::create([
                                    'id_anggaran_program_kerja' => $oldData->id,
                                    'id_program_kerja' => $oldData->id_program_kerja,
                                    'id_tanggal_pelaksanaan_kegiatan' => $oldData->id_tanggal_pelaksanaan_kegiatan,
                                    'id_item_anggaran' => $oldData->id_item_anggaran,
                                    'id_sumber_dana' => $oldData->id_sumber_dana,
                                    'keterangan' => $oldData->keterangan,
                                    'harga_satuan' => $oldData->harga_satuan,
                                    'q1_kuantitas' => $oldData->q1_kuantitas,
                                    'id_satuan_kuantitas' => $oldData->id_satuan_kuantitas,
                                    'q2_frekuensi' => $oldData->q2_frekuensi,
                                    'id_satuan_frekuensi' => $oldData->id_satuan_frekuensi,
                                    'q3_volume' => $oldData->q3_volume,
                                    'id_satuan_volume' => $oldData->id_satuan_volume,
                                ]);
                                // Masukkan ke array agar tidak ter-backup dua kali jika ada data duplikat di form
                                $existingBackups[] = $oldData->id;
                            }

                            // UPDATE REAL DATA
                            $oldData->update([
                                'id_item_anggaran' => $item['id_item_anggaran'],
                                'id_sumber_dana' => $item['id_sumber_dana'],
                                'keterangan' => $line['keterangan'] ?? null,
                                'harga_satuan' => $line['harga_satuan'] ?? null,
                                'q1_kuantitas' => $line['q1_kuantitas'] ?? null,
                                'id_satuan_kuantitas' => $line['id_satuan_kuantitas'] ?? null,
                                'q2_frekuensi' => $line['q2_frekuensi'] ?? null,
                                'id_satuan_frekuensi' => $line['id_satuan_frekuensi'] ?? null,
                                'q3_volume' => $line['q3_volume'] ?? null,
                                'id_satuan_volume' => $line['id_satuan_volume'] ?? null,
                                'input_phase' => 'Perencanaan'
                            ]);
                        } else {
                            // NEW DATA
                            $newRecord = AnggaranProgramKerja::create([
                                'id_program_kerja' => $data['id_program_kerja'],
                                'id_tanggal_pelaksanaan_kegiatan' => $data['id_tanggal_pelaksanaan_kegiatan'],
                                'id_item_anggaran' => $item['id_item_anggaran'],
                                'id_sumber_dana' => $item['id_sumber_dana'],
                                'keterangan' => $line['keterangan'] ?? null,
                                'harga_satuan' => $line['harga_satuan'] ?? null,
                                'q1_kuantitas' => $line['q1_kuantitas'] ?? null,
                                'id_satuan_kuantitas' => $line['id_satuan_kuantitas'] ?? null,
                                'q2_frekuensi' => $line['q2_frekuensi'] ?? null,
                                'id_satuan_frekuensi' => $line['id_satuan_frekuensi'] ?? null,
                                'q3_volume' => $line['q3_volume'] ?? null,
                                'id_satuan_volume' => $line['id_satuan_volume'] ?? null,
                                'input_phase' => 'Perencanaan'
                            ]);
                            $submittedLineIds[] = $newRecord->id;
                        }
                    }
                }
            }

            // 4. HANDLE DELETED DATA
            $linesToDelete = AnggaranProgramKerja::where('id_program_kerja', $data['id_program_kerja'])
                ->where('id_tanggal_pelaksanaan_kegiatan', $data['id_tanggal_pelaksanaan_kegiatan'])
                ->whereNotIn('id', $submittedLineIds)
                ->get();

            // Ambil status backup untuk data yang akan dihapus (Optimasi N+1)
            $deletedIds = $linesToDelete->pluck('id')->toArray();
            $deletedBackups = UpdateAnggaranProgramKerja::whereIn('id_anggaran_program_kerja', $deletedIds)
                ->pluck('id_anggaran_program_kerja')
                ->toArray();

            foreach ($linesToDelete as $oldData) {
                // Backup before deleting (Hanya jika belum pernah di-backup)
                if (!in_array($oldData->id, $deletedBackups)) {
                    UpdateAnggaranProgramKerja::create([
                        'id_anggaran_program_kerja' => $oldData->id,
                        'id_program_kerja' => $oldData->id_program_kerja,
                        'id_tanggal_pelaksanaan_kegiatan' => $oldData->id_tanggal_pelaksanaan_kegiatan,
                        'id_item_anggaran' => $oldData->id_item_anggaran,
                        'id_sumber_dana' => $oldData->id_sumber_dana,
                        'keterangan' => $oldData->keterangan,
                        'harga_satuan' => $oldData->harga_satuan,
                        'q1_kuantitas' => $oldData->q1_kuantitas,
                        'id_satuan_kuantitas' => $oldData->id_satuan_kuantitas,
                        'q2_frekuensi' => $oldData->q2_frekuensi,
                        'id_satuan_frekuensi' => $oldData->id_satuan_frekuensi,
                        'q3_volume' => $oldData->q3_volume,
                        'id_satuan_volume' => $oldData->id_satuan_volume,
                    ]);
                }

                // Delete the original
                $oldData->delete();
            }

            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }

        return new UpdateAnggaranProgramKerja;
    }

    // protected function handleRecordCreation(array $data): Model
    // {

    //     DB::beginTransaction();

    //     try {
    //         // We will track which IDs were submitted so we can handle deleted lines
    //         $submittedLineIds = [];

    //         foreach ($data['budgetCategory'] ?? [] as $category) {
    //             foreach ($category['items'] ?? [] as $item) {
    //                 foreach ($item['budgetLine'] ?? [] as $line) {

    //                     $originalId = $line['id_anggaran_program_kerja'] ?? null;

    //                     if ($originalId) {
    //                         $submittedLineIds[] = $originalId;

    //                         // 1. Get the OLD data from the database
    //                         $oldData = AnggaranProgramKerja::find($originalId);

    //                         if ($oldData && $oldData->input_phase === 'Desain') {
    //                             // 2. BACKUP OLD DATA: Insert into UpdateAnggaranProgramKerja
    //                             if (! UpdateAnggaranProgramKerja::where('id_anggaran_program_kerja', $oldData->id)->exists()) {
    //                                 UpdateAnggaranProgramKerja::create([
    //                                     'id_anggaran_program_kerja' => $oldData->id,
    //                                     'id_program_kerja' => $oldData->id_program_kerja,
    //                                     'id_tanggal_pelaksanaan_kegiatan' => $oldData->id_tanggal_pelaksanaan_kegiatan,
    //                                     'id_item_anggaran' => $oldData->id_item_anggaran,
    //                                     'id_sumber_dana' => $oldData->id_sumber_dana,
    //                                     'keterangan' => $oldData->keterangan,
    //                                     'harga_satuan' => $oldData->harga_satuan,
    //                                     'q1_kuantitas' => $oldData->q1_kuantitas,
    //                                     'id_satuan_kuantitas' => $oldData->id_satuan_kuantitas,
    //                                     'q2_frekuensi' => $oldData->q2_frekuensi,
    //                                     'id_satuan_frekuensi' => $oldData->id_satuan_frekuensi,
    //                                     'q3_volume' => $oldData->q3_volume,
    //                                     'id_satuan_volume' => $oldData->id_satuan_volume,
    //                                 ]);
    //                             }

    //                             // 3. UPDATE REAL DATA: Overwrite AnggaranProgramKerja with form data
    //                             $oldData->update([
    //                                 'id_item_anggaran' => $item['id_item_anggaran'],
    //                                 'id_sumber_dana' => $item['id_sumber_dana'],
    //                                 'keterangan' => $line['keterangan'] ?? null,
    //                                 'harga_satuan' => $line['harga_satuan'] ?? null,
    //                                 'q1_kuantitas' => $line['q1_kuantitas'] ?? null,
    //                                 'id_satuan_kuantitas' => $line['id_satuan_kuantitas'] ?? null,
    //                                 'q2_frekuensi' => $line['q2_frekuensi'] ?? null,
    //                                 'id_satuan_frekuensi' => $line['id_satuan_frekuensi'] ?? null,
    //                                 'q3_volume' => $line['q3_volume'] ?? null,
    //                                 'id_satuan_volume' => $line['id_satuan_volume'] ?? null,
    //                                 'input_phase' => 'Perencanaan'
    //                             ]);
    //                         }
    //                     } else {
    //                         // 4. NEW DATA: User clicked "Tambah budget line", so there is no old data to backup.
    //                         $newRecord = AnggaranProgramKerja::create([
    //                             'id_program_kerja' => $data['id_program_kerja'],
    //                             'id_tanggal_pelaksanaan_kegiatan' => $data['id_tanggal_pelaksanaan_kegiatan'],
    //                             'id_item_anggaran' => $item['id_item_anggaran'],
    //                             'id_sumber_dana' => $item['id_sumber_dana'],
    //                             'keterangan' => $line['keterangan'] ?? null,
    //                             'harga_satuan' => $line['harga_satuan'] ?? null,
    //                             'q1_kuantitas' => $line['q1_kuantitas'] ?? null,
    //                             'id_satuan_kuantitas' => $line['id_satuan_kuantitas'] ?? null,
    //                             'q2_frekuensi' => $line['q2_frekuensi'] ?? null,
    //                             'id_satuan_frekuensi' => $line['id_satuan_frekuensi'] ?? null,
    //                             'q3_volume' => $line['q3_volume'] ?? null,
    //                             'id_satuan_volume' => $line['id_satuan_volume'] ?? null,
    //                             'input_phase' => 'Perencanaan'
    //                         ]);

    //                         $submittedLineIds[] = $newRecord->id;
    //                     }
    //                 }
    //             }
    //         }

    //         // 5. HANDLE DELETED DATA: If the user removed a row in the UI, we should back it up then delete it.
    //         $linesToDelete = AnggaranProgramKerja::where('id_program_kerja', $data['id_program_kerja'])
    //             ->where('id_tanggal_pelaksanaan_kegiatan', $data['id_tanggal_pelaksanaan_kegiatan'])
    //             ->whereNotIn('id', $submittedLineIds)
    //             ->get();

    //         foreach ($linesToDelete as $oldData) {

    //             $backupExist = UpdateAnggaranProgramKerja::where('id_anggaran_program_kerja', $oldData->id)->exists();

    //             if (! $backupExist) {

    //                 // Backup before deleting
    //                 UpdateAnggaranProgramKerja::create([
    //                     'id_anggaran_program_kerja' => $oldData->id,
    //                     'id_program_kerja' => $oldData->id_program_kerja,
    //                     'id_tanggal_pelaksanaan_kegiatan' => $oldData->id_tanggal_pelaksanaan_kegiatan,
    //                     'id_item_anggaran' => $oldData->id_item_anggaran,
    //                     'id_sumber_dana' => $oldData->id_sumber_dana,
    //                     'keterangan' => $oldData->keterangan,
    //                     'harga_satuan' => $oldData->harga_satuan,
    //                     'q1_kuantitas' => $oldData->q1_kuantitas,
    //                     'id_satuan_kuantitas' => $oldData->id_satuan_kuantitas,
    //                     'q2_frekuensi' => $oldData->q2_frekuensi,
    //                     'id_satuan_frekuensi' => $oldData->id_satuan_frekuensi,
    //                     'q3_volume' => $oldData->q3_volume,
    //                     'id_satuan_volume' => $oldData->id_satuan_volume,
    //                 ]);
    //             }

    //             // Delete the original
    //             $oldData->delete();
    //         }

    //         DB::commit();
    //     } catch (\Exception $e) {
    //         DB::rollBack();
    //         throw $e;
    //     }

    //     // Return a dummy instance so Filament knows the creation process finished without errors
    //     return new UpdateAnggaranProgramKerja;
    // }

    public function getBreadcrumbs(): array
    {
        // Ambil ID dari URL jika property belum terisi (saat page pertama kali load)
        $programKerjaId = request()->query('programKerja') ?? $this->idProgramKerja;

        if ($programKerjaId) {
            return [
                ProgramKerjaResource::getUrl('view', ['record' => $programKerjaId]) => 'Detail Project',
                '#' => 'Edit Budget Event',
            ];
        }

        return []; // Return kosong jika tidak ada ID, agar tidak error
    }

    protected function getRedirectUrl(): string
    {
        return TanggalPelaksanaanKegiatanResource::getUrl('view', ['record' => $this->tanggalPelaksanaanKegiatan]);
    }
}
