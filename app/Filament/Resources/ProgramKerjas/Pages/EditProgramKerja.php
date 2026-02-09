<?php

namespace App\Filament\Resources\ProgramKerjas\Pages;

use App\Filament\Resources\ProgramKerjas\ProgramKerjaResource;
use App\Models\AktivitasKunci;
use App\Services\CreateUserForEmployee;
use App\Services\SyncToCalendar;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\HtmlString;

class EditProgramKerja extends EditRecord
{
    
    protected static string $resource = ProgramKerjaResource::class;

    protected static ?string $title = 'Ubah Desain Project';

    public $ignoreConflicts = false;

    protected function mutateFormDataBeforeFill(array $data): array
    {
        // Ambil data relasi saat ini untuk mengisi form repeater dinamis
        $faseProgramKerjas = $this->record->faseProgramKerja()->with('aktivitasKunci')->get();

        foreach ($faseProgramKerjas as $faseProgram) {
            $key = 'aktivitas_fase_'.$faseProgram->id_fase_aktifitas;

            foreach ($faseProgram->aktivitasKunci as $aktivitas) {
                $data[$key][] = [
                    'id' => $aktivitas->id,
                    'aktivitas_kunci' => $aktivitas->aktivitas_kunci,
                    'output_kunci' => $aktivitas->output_kunci,
                    'id_fase_aktifitas' => $faseProgram->id_fase_aktifitas,
                ];
            }
        }

        return $data;
    }

    protected function afterFill(): void
    {
        // Inisialisasi status checkbox pembinaan
        $this->data['proker_pembinaan'] = $this->record->prokerPengembanganPembinaanHR()->exists();
    }

    public function openConflictConfirmationAction(): Action
    {
        return Action::make('openConflictConfirmation')
            ->requiresConfirmation()
            ->modalHeading('Konflik Jadwal Terdeteksi')
            ->modalDescription(fn (array $arguments) => new HtmlString($arguments['message'] ?? ''))
            ->modalSubmitActionLabel('Tetap Simpan (Abaikan Konflik)')
            ->color('warning')
            ->action(function () {
                $this->ignoreConflicts = true;
                $this->save();
            });
    }

    protected function beforeSave(): void
    {
        if ($this->ignoreConflicts) {
            return;
        }

        $activities = $this->data['tanggal_pelaksanaan_kegiatan'] ?? [];

        // Validasi input tanggal
        foreach ($activities as $item) {
            if (empty($item['tanggal_mulai_kegiatan']) || empty($item['tanggal_selesai_kegiatan'])) {
                Notification::make()->warning()->title('Tanggal mulai / selesai kegiatan belum diisi.')->send();
                $this->halt();
            }
        }

        $orgId = $this->data['id_organization'] ?? auth()->user()?->id_organization;

        // Cek konflik jadwal via utils
        $conflictMessage = $this->record?->getScheduleConflictAlert(
            global: false,
            asHtml: true
        );

        if ($conflictMessage) {
            $this->mountAction('openConflictConfirmation', ['message' => $conflictMessage]);
            $this->halt();
        }
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        $record->update($data);

        // Logic Aktor & User Creation via Trait
        $repeaterAktor = $data['aktor'] ?? $this->data['aktor'] ?? [];
        if (! empty($repeaterAktor) && is_array($repeaterAktor)) {
            foreach ($repeaterAktor as $item) {
                if (($item['is_locked2'] ?? false) && ($item['id_employee'] ?? null)) {
                    app(CreateUserForEmployee::class)->execute($item['id_employee']);
                }
            }
        }

        return $record;
    }

    protected function afterSave(): void
    {
        $record = $this->record;
        $data = $this->data;
        $faseState = $this->form->getRawState();
        $processedAktivitasIds = [];

        DB::transaction(function () {
            $record = $this->record;
            $data = $this->data;
            $faseState = $this->form->getRawState();
            $processedAktivitasIds = [];

            // 1. Sinkronisasi Fase dan Aktivitas Kunci
            foreach ($faseState as $key => $items) {
                if (str_starts_with($key, 'aktivitas_fase_') && is_array($items)) {
                    $faseId = str_replace('aktivitas_fase_', '', $key);
                    $faseProgram = $record->faseProgramKerja()
                        ->firstOrCreate(['id_fase_aktifitas' => $faseId]);

                    foreach ($items as $item) {
                        if (! empty($item['id'])) {
                            $activity = $faseProgram->aktivitasKunci()->updateOrCreate(
                                ['id' => $item['id']],
                                [
                                    'aktivitas_kunci' => $item['aktivitas_kunci'],
                                    'output_kunci' => $item['output_kunci'],
                                    'id_fase_aktifitas' => $faseId,
                                ]
                            );
                        } else {
                            $activity = $faseProgram->aktivitasKunci()->create([
                                // jangan kirim 'id' => null
                                'aktivitas_kunci' => $item['aktivitas_kunci'],
                                'output_kunci' => $item['output_kunci'],
                                'id_fase_aktifitas' => $faseId,
                            ]);
                        }

                        $processedAktivitasIds[] = $activity->id;
                    }
                }
            }

            // Hapus Aktivitas yang dibuang dari form
            AktivitasKunci::whereHas('faseProgramKerja', fn ($q) => $q->where('id_program_kerja', $record->id))
                ->whereNotIn('id', $processedAktivitasIds)
                ->delete();

            // Bersihkan Fase yang sudah tidak punya aktivitas
            $record->faseProgramKerja->each(function ($fase) {
                if ($fase->aktivitasKunci()->count() === 0) {
                    $fase->delete();
                }
            });
        });
        // Sinkronisasi Kalender & Approval via services
        /**
         * NOTE: JIKA GAGAL SYNC NANTI DI THROW KAN DAN KASIH NOTIFIKASI KALAU SYNC NYA GAGAL
         */
        app(SyncToCalendar::class)->execute($record);


        // Update Status Pembinaan HR
        if ($data['proker_pembinaan'] ?? false) {
            $record->prokerPengembanganPembinaanHR()->updateOrCreate([], ['id_program_kerja' => $record->id]);
        } else {
            $record->prokerPengembanganPembinaanHR()?->delete();
        }
    }

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            DeleteAction::make()
                ->action(function ($record, DeleteAction $action) {
                    try {
                        $record->delete();
                        $action->success();
                    } catch (QueryException $exception) {
                        if ($exception->getCode() === '23000') {
                            Notification::make()->danger()->title('Gagal Menghapus')->body('Data terkait masih ada.')->persistent()->send();

                            return;
                        }
                        throw $exception;
                    }
                }),
        ];
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('view', ['record' => $this->getRecord()]);
    }
}


// use Illuminate\Support\Facades\DB;


// 1. Sinkronisasi Fase dan Aktivitas Kunci
// foreach ($faseState as $key => $items) {
//     if (str_starts_with($key, 'aktivitas_fase_') && is_array($items)) {
//         $faseId = str_replace('aktivitas_fase_', '', $key);
//         $faseProgram = $record->faseProgramKerja()->firstOrCreate(['id_fase_aktifitas' => $faseId]);

//         foreach ($items as $item) {
//             if (!empty($item['id'])) {
//                 $updatedActivity = $faseProgram->aktivitasKunci()->updateOrCreate(
//                     ['id' => $item['id'] ?? null],
//                     [
//                         'aktivitas_kunci' => $item['aktivitas_kunci'],
//                         'output_kunci' => $item['output_kunci'],
//                         'id_fase_aktifitas' => $faseId,
//                     ]
//                 );
//                 $processedAktivitasIds[] = $updatedActivity->id;
//             } else {
//                 $createdActivity = $faseProgram->aktivitasKunci()->create([
//                     // jangan kirim 'id' => null
//                     'aktivitas_kunci' => $item['aktivitas_kunci'],
//                     'output_kunci' => $item['output_kunci'],
//                     'id_fase_aktifitas' => $faseId,
//                 ]);

//                 $processedAktivitasIds[] = $createdActivity->id; // ✅ penting
//             }
//         }
//     }
// }

// // Hapus Aktivitas yang dibuang dari form
// AktivitasKunci::whereHas('faseProgramKerja', fn($q) => $q->where('id_program_kerja', $record->id))
//     ->whereNotIn('id', $processedAktivitasIds)
//     ->delete();

// // Bersihkan Fase yang sudah tidak punya aktivitas
// $record->faseProgramKerja->each(fn($fase) => $fase->aktivitasKunci()->count() === 0 ? $fase->delete() : null);
