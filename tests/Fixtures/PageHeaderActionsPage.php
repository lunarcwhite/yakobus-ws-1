<?php

namespace Tests\Fixtures;

use App\Filament\Actions\PageHeaderActionGroup;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Pages\Page;
use Illuminate\Contracts\View\View;

class PageHeaderActionsPage extends Page
{
    public bool $allowCopy = true;

    public ?string $copiedSource = null;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('guide')->label('Panduan halaman ini'),
            Action::make('view')->label('Lihat event')->url('/event/42'),
            Action::make('status')->label('Status Perencanaan: Belum Diajukan')->disabled(),
            PageHeaderActionGroup::make('Perencanaan', [
                Action::make('copy')->label('Salin Rencana dari Pelaksanaan Sebelumnya')
                    ->visible(fn (): bool => $this->allowCopy)
                    ->requiresConfirmation()
                    ->schema([TextInput::make('source')->required()])
                    ->action(function (array $data): void {
                        $this->copiedSource = $data['source'];
                    }),
            ]),
            Action::make('submit')->label('Submit Perencanaan')->color('success'),
        ];
    }

    public function render(): View
    {
        return view()->file(__DIR__.'/views/page-header-actions.blade.php');
    }
}
