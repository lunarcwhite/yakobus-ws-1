<?php

namespace App\Filament\Resources\PengajuanEventTambahans\Pages;

use App\Filament\Resources\PengajuanEventTambahans\PengajuanEventTambahanResource;
use App\Filament\Resources\ProgramKerjas\ProgramKerjaResource;
use App\Services\Event\PengajuanEventTambahanService;
use App\Enums\StatusApproval;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Resources\Pages\ListRecords;

class ListPengajuanEventTambahans extends ListRecords
{
    protected static string $resource = PengajuanEventTambahanResource::class;

    protected function authorizeAccess(): void
    {
        abort_unless(PengajuanEventTambahanResource::canAccess(), 403);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('buatEventTambahan')
                ->label('Ajukan Event Tambahan')
                ->icon('heroicon-o-plus')
                ->visible(fn () => ProgramKerjaResource::canAccess() && (auth()->user()?->hasRole(['UNIT', 'PIC']) ?? false))
                ->modalHeading('Pilih Project untuk Event Tambahan')
                ->modalDescription('Pilih project yang sudah disetujui ED. Form pengajuan akan terbuka pada halaman tersendiri.')
                ->modalSubmitActionLabel('Lanjutkan')
                ->schema([
                    Select::make('id_program_kerja')->label('Project')->required()->searchable()
                        ->options(function (): array {
                            $actor = auth()->user();
                            abort_unless($actor !== null && ProgramKerjaResource::canAccess(), 403);

                            return ProgramKerjaResource::getRecordRouteBindingEloquentQuery()
                                ->where('status_approval', StatusApproval::DIAPPROVE_PLH->value)
                                ->with('organization')->get()
                                ->filter(fn ($project) => app(PengajuanEventTambahanService::class)->canSubmit($actor, $project))
                                ->mapWithKeys(fn ($project) => [$project->id => $project->nama_program_kerja.' · '.$project->organization?->nama_organization])
                                ->all();
                        })
                        ->helperText('Hanya project sesuai hak akses Anda yang dapat dipilih. Jika kosong, pastikan project sudah disetujui ED dan Anda merupakan Unit atau PIC Project yang ditugaskan.'),
                ])
                ->action(function (array $data) {
                    $actor = auth()->user();
                    abort_unless($actor !== null && ProgramKerjaResource::canAccess(), 403);
                    $project = ProgramKerjaResource::getRecordRouteBindingEloquentQuery()->findOrFail($data['id_program_kerja']);
                    abort_unless(app(PengajuanEventTambahanService::class)->canSubmit($actor, $project), 403);
                    $this->redirect(ProgramKerjaResource::getUrl('ajukan-event-tambahan', ['record' => $project]));
                }),
            \App\Utils\Help\ContextualHelpAction::forPage(static::class),
        ];
    }
}
