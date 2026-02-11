<?php

namespace App\Filament\Resources\ProgramKerjas\Pages;

use App\Filament\Components\ProgramKerjaTabs;
use App\Filament\Components\ProjectRevisionSchema;
use App\Filament\Resources\ApprovalProgramKerjas\ApprovalProgramKerjaResource;
use App\Filament\Resources\ProgramKerjas\ProgramKerjaResource;
use App\Services\BuatCatatanRevisi;
use App\Traits\HandlesDraftAction;
use Filament\Actions\Action;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Pages\EditRecord;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Alignment;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Model;

class CatatanExecutiveProgramKerja extends EditRecord
{
    use HandlesDraftAction;

    protected static string $resource = ProgramKerjaResource::class;

    public function getTitle(): string|Htmlable
    {

        $projectName = $this->record->nama_program_kerja;

        return "Beri catatan ke {$projectName}";
    }

    public function getBreadcrumbs(): array
    {
        $breadcrumbs = parent::getBreadcrumbs();

        $lastKey = array_key_last($breadcrumbs);
        $breadcrumbs[$lastKey] = 'Beri catatan';

        return $breadcrumbs;
    }

    public function form(Schema $schema): Schema
    {

        return $schema
            ->components([
                TextEntry::make('draft_manager')
                    ->view('filament.components.draft-manager')
                    ->columnSpanFull()
                    ->visible(fn ($livewire) => $livewire instanceof EditRecord)
                    ->hiddenLabel(),
                Grid::make(2) // Membuat grid dengan 2 kolom
                    ->schema([
                        Section::make('')
                            ->schema([
                                ProgramKerjaTabs::make(user: auth()->user()),
                            ]),
                        Section::make('')
                            ->schema([
                                Group::make()
                                    ->schema(ProjectRevisionSchema::make($this->record, false)),
                            ]),

                    ])
                    ->columnSpanFull(),
            ]);
    }

    protected function getFormActions(): array
    {
        return [
            Action::make('save')
                ->label('Buat project notes')
                ->color('info')
                ->requiresConfirmation()
                ->modalHeading('Beri catatan ke project ini?')
                ->modalSubmitActionLabel('Ya')
                ->action(function () {

                    $this->save();
                }),

            $this->getCancelFormAction()
                ->label('Kembali')
                ->icon('heroicon-o-arrow-left')
                ->color('gray')
                ->outlined()
                ->url(fn (): string => route('filament.admin.resources.approval-program-kerjas.index')),
        ];
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        app(BuatCatatanRevisi::class)
            ->execute(
                record: $record,
                data: $data,
            );

        return $record;
    }

    public function getFormActionsAlignment(): string|Alignment
    {
        return Alignment::Right;
    }

    protected function getRedirectUrl(): string
    {
        return ApprovalProgramKerjaResource::getUrl('index');
    }

    protected function getSavedNotificationTitle(): ?string
    {
        return 'Project telah di beri catatan.';
    }
}
