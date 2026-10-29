<?php

namespace App\Filament\Resources\ProgramKerjas\Pages;

use App\Filament\Resources\ProgramKerjas\ProgramKerjaResource;
use App\Jobs\OccuranceDatesProjectJob;
use App\Models\Organization;
use App\Models\Peran;
use App\Services\CreateUserForEmployee;
use App\Services\SyncToCalendar;
use App\Traits\drafting;
use App\Utils\ScheduleConflict\DraftProgramKerjaScheduleConflict;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Filament\Support\Exceptions\Halt;
use Illuminate\Support\Facades\Auth as FacadesAuth;
use Illuminate\Support\HtmlString;

class CreateProgramKerja extends CreateRecord
{
    use drafting;

    protected static string $resource = ProgramKerjaResource::class;

    protected static ?string $title = 'Buat Desain Project';

    public bool $ignoreConflicts = false;

    /**
     * Format:
     * [
     *   $draftKey => [
     *      'title' => 'Program — Kegiatan',
     *      'items' => [ conflict1, conflict2, ... ],
     *   ],
     * ]
     */
    protected array $draftConflicts = [];

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $user = FacadesAuth::user();
        if ($user && $user->organizationId()) {
            $data['id_organization'] = $user->organizationId();
        } else {
            $data['id_organization'] = Organization::where('nama_organization', 'SUPER_ADMIN')->value('id')
                ?? Organization::inRandomOrder()->value('id');
        }

        return $data;
    }

    /**
     * Pastikan action modal ini "terdaftar" agar bisa di-mount dari beforeCreate(),
     * tapi tidak perlu ditampilkan sebagai tombol.
     */
    protected function getFormActions(): array
    {
        return [
            ...parent::getFormActions(),
            $this->openConflictConfirmationAction()
                ->hidden(), // supaya tidak muncul sebagai tombol
        ];
    }

    protected function beforeCreate(): void
    {
        if ($this->ignoreConflicts) {
            return;
        }

        $state = $this->form->getRawState();

        $message = app(DraftProgramKerjaScheduleConflict::class)
            ->execute(state: $state, excludeEventId: null, bufferMinutes: 0);
 
        if ($message) {
            $this->mountAction('openConflictConfirmation');
            throw new Halt;
        }
    }
 
    public function openConflictConfirmationAction(): Action
    {
        return Action::make('openConflictConfirmation')
            ->requiresConfirmation()
            ->modalHeading('Konflik Jadwal Terdeteksi')
            ->modalWidth('2xl')
            ->modalSubmitActionLabel('Tetap Buat (Abaikan Konflik)')
            ->modalCancelActionLabel('Ubah Data')
            ->color('warning')
            ->schema(function () {
                $state = $this->form->getRawState();
                $rawConflicts = app(DraftProgramKerjaScheduleConflict::class)
                    ->executeRaw(state: $state, excludeEventId: null, bufferMinutes: 0);
                $grouped = $rawConflicts['grouped'] ?? [];
                
                $totalPages = count($grouped);
                $hasConflict = !empty($grouped);
                
                $conflictOptions = [];
                $index = 1;
                foreach ($grouped as $g) {
                    $title = $g['title'] ?? 'Event';
                    $titleClean = str_contains($title, ' — ') ? explode(' — ', $title, 2)[1] : $title;
                    $conflictOptions[$index] = "Event {$index} dari {$totalPages} ({$titleClean})";
                    $index++;
                }
 
                return [
                    \Filament\Infolists\Components\TextEntry::make('conflict_alert')
                        ->hiddenLabel()
                        ->visible($hasConflict)
                        ->state(function (\Filament\Schemas\Components\Utilities\Get $get) use ($state, $totalPages) {
                            $currentPage = (int) ($get('conflict_page') ?? 1);
                            $conflictResult = app(DraftProgramKerjaScheduleConflict::class)
                                ->executePaginated(
                                    state: $state,
                                    page: $currentPage,
                                    perPage: 1,
                                    excludeEventId: null,
                                    bufferMinutes: 0,
                                    maxItems: 20
                                );
                            
                            $htmlContent = $conflictResult['html'] ?? '';
                            return new HtmlString('
                            <div style="display: block;">
                                <style>
                                    @keyframes conflict-pulse {
                                        0%, 100% { opacity: 1; }
                                        50% { opacity: .4; }
                                    }
                                </style>
                                <div wire:loading.remove style="display: block;">
                                    ' . $htmlContent . '
                                </div>
                                <div wire:loading style="display: none; animation: conflict-pulse 1.5s infinite; border: 1px solid #e5e7eb; border-radius: 10px; padding: 12px; background: #f9fafb;">
                                    <div style="height: 20px; background: #e5e7eb; border-radius: 4px; width: 60%; margin-bottom: 10px;"></div>
                                    <div style="height: 14px; background: #e5e7eb; border-radius: 4px; width: 40%; margin-bottom: 20px;"></div>
                                    <div style="height: 40px; background: #e5e7eb; border-radius: 6px; width: 100%;"></div>
                                </div>
                            </div>
                            ');
                        }),
                    \Filament\Forms\Components\Select::make('conflict_page')
                        ->label('Pilih Event Beririsan')
                        ->options($conflictOptions)
                        ->default(1)
                        ->selectablePlaceholder(false)
                        ->live()
                        ->visible($hasConflict && $totalPages > 1),
                ];
            })
            ->action(function () {
                $this->ignoreConflicts = true;
                $this->create();
            });
    }

    protected function afterCreate(): void
    {
        $record = $this->record;
        $data = $this->data;
        $faseState = $this->form->getRawState();

        foreach ($faseState as $key => $items) {
            if (str_starts_with($key, 'aktivitas_fase_') && is_array($items)) {
                $faseId = str_replace('aktivitas_fase_', '', $key);
                $faseProgram = $record->faseProgramKerja()->updateOrCreate(['id_fase_aktifitas' => $faseId]);

                foreach ($items as $item) {
                    $faseProgram->aktivitasKunci()->create([
                        'aktivitas_kunci' => $item['aktivitas_kunci'],
                        'output_kunci' => $item['output_kunci'],
                        'id_fase_aktifitas' => $faseId,
                    ]);
                }
            }
        }

        if (! empty($data['aktor']) && is_array($data['aktor'])) {
            foreach ($data['aktor'] as $item) {
                // dd($item);
                // if (($item['is_locked2'] ?? false) && ($item['id_employee'] ?? null)) {
                //     app(CreateUserForEmployee::class)->execute($item['id_employee']);
                // }
                $pic = Peran::where('id', $item['id_peran'])->value('peran');

                if ($pic == 'PIC Project' && $item['id_employee'] ?? null) {
                    app(CreateUserForEmployee::class)->execute($item['id_employee']);
                }
            }
        }

        app(SyncToCalendar::class)->execute($record);

        if ($data['proker_pembinaan'] ?? false) {
            $record->prokerPengembanganPembinaanHR()->updateOrCreate([], ['id_program_kerja' => $record->id]);
        }

        if ($data['proker_investasi'] ?? false) {
            $record->programKerjaInvestasi()->updateOrCreate([], ['id_program_kerja' => $record->id]);
        }

        $kegiatans = $record->tanggalPelaksanaanKegiatan()->get();

        foreach ($kegiatans as $kegiatan) {
            OccuranceDatesProjectJob::dispatch($kegiatan);
        }

        Notification::make()->success()->title('Project & Jadwal Berhasil Dibuat')->send();
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('view', ['record' => $this->getRecord()]);
    }
}
