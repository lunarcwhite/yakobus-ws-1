<?php

namespace App\Filament\Resources\ProgramKerjas\Pages;

use App\Filament\Actions\EventTambahanAction;
use App\Filament\Resources\PengajuanEventTambahans\PengajuanEventTambahanResource;
use App\Filament\Resources\ProgramKerjas\ProgramKerjaResource;
use App\Services\Event\PengajuanEventTambahanService;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\DB;

class AjukanEventTambahan extends Page
{
    use InteractsWithRecord;

    protected static string $resource = ProgramKerjaResource::class;

    protected static ?string $title = 'Ajukan Event Tambahan';

    protected string $view = 'filament.resources.program-kerjas.pages.ajukan-event-tambahan';

    public ?array $data = [];

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);
        $this->authorizeSubmission();
        $this->form->fill();
    }

    protected function authorizeSubmission(): void
    {
        $actor = auth()->user();
        abort_unless($actor !== null && app(PengajuanEventTambahanService::class)->canSubmit($actor, $this->getRecord()), 403);
    }

    public function getSubheading(): ?string
    {
        return 'Project: '.$this->getRecord()->nama_program_kerja.' · Unit: '.$this->getRecord()->organization?->nama_organization.' · Pengaju: '.auth()->user()?->name;
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components(EventTambahanAction::fields())->statePath('data');
    }

    public function save(bool $submit = false): void
    {
        $this->authorizeSubmission();
        $this->resetErrorBag();
        try {
            $data = \App\Filament\Components\Schema\EventTambahanBudgetFormData::toInput($this->form->getState());
            $saved = DB::transaction(function () use ($data, $submit) {
                $service = app(PengajuanEventTambahanService::class);
                $actor = auth()->user();
                abort_unless($actor !== null, 403);
                $saved = $service->saveDraft($actor, $this->getRecord()->getKey(), $data);
                if ($submit) {
                    $service->submit($actor, $saved->id);
                }

                return $saved;
            });
        } catch (\Illuminate\Validation\ValidationException $exception) {
            $errors = [];
            foreach ($exception->errors() as $key => $messages) {
                $errors[str_starts_with($key, 'data.') ? $key : 'data.'.$key] = $messages;
            }
            Notification::make()->danger()->title('Pengajuan belum tersimpan')
                ->body(implode(' ', array_unique(\Illuminate\Support\Arr::flatten($errors))))
                ->persistent()->send();

            throw \Illuminate\Validation\ValidationException::withMessages($errors);
        }
        Notification::make()->success()->title('Pengajuan event tambahan tersimpan')->send();
        $this->redirect(PengajuanEventTambahanResource::getUrl('view', ['record' => $saved]));
    }

    public function saveDraftAction(): Action
    {
        return Action::make('saveDraft')->label('Simpan Draf')->color('warning')->action(fn () => $this->save());
    }

    public function submitRequestAction(): Action
    {
        return Action::make('submitRequest')->label('Ajukan ke Kepala Unit')->color('success')->action(fn () => $this->save(true));
    }

    public function getFormActions(): array
    {
        return [
            $this->saveDraftAction(),
            $this->submitRequestAction(),
            Action::make('back')->label('Kembali')->color('gray')->url(ProgramKerjaResource::getUrl('view', ['record' => $this->getRecord()])),
        ];
    }
}
