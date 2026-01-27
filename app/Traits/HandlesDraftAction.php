<?php

namespace App\Traits;

use Filament\Actions\Action;
use Filament\Notifications\Notification;

trait HandlesDraftAction
{
    protected function getDraftKey(): string
    {
        $resourceName = str($this->getResource()::getSlug())->replace('-', '_');
        $userId = auth()->id();
        return "{$resourceName}_draft_{$userId}";
    }

    // Tambahkan ini untuk disisipkan ke view Blade
    protected function getDraftConfig(): array
    {
        $storageKey = $this->getDraftKey();
        return [
            'storageKey' => $storageKey,
            'expiryKey' => str_replace('_draft_', '_draft_expiry_', $storageKey),
        ];
    }

    protected function clearDraftScript(): void
    {
        $config = $this->getDraftConfig();
        $this->js("
            localStorage.removeItem('{$config['storageKey']}');
            localStorage.removeItem('{$config['expiryKey']}');
            window.dispatchEvent(new CustomEvent('clear-draft'));
        ");
    }

    protected function getClearDraftAction(): Action
    {
        $config = $this->getDraftConfig();
        return Action::make('clear_draft')
            ->label('Hapus Draft')
            ->icon('heroicon-o-trash')
            ->color('danger')
            ->requiresConfirmation()
            ->action(function () {
                $this->clearDraftScript();
                Notification::make()->success()->title('Draft Berhasil Dihapus')->send();
                return redirect()->to(url()->previous());
                // return redirect()->to($this->getResource()::getUrl('create'));
            })
            ->extraAttributes([
                'x-data' => '{ hasDraft: false }',
                'x-init' => "hasDraft = localStorage.getItem('{$config['storageKey']}') !== null",
                'x-show' => 'hasDraft',
                'x-on:draft-saved.window' => "hasDraft = true",
                'x-on:draft-cleared.window' => "hasDraft = false",
                'x-on:clear-draft.window' => "hasDraft = false",
            ]);
    }

    /** ----------------------------------------------
     *  AUTO-INJECT HEADER ACTION
     * ---------------------------------------------- */
    public function getHeaderActions(): array
    {
        $actions = [];

        // Jika class utama punya method getHeaderActions() → gabungkan
        if (method_exists(get_parent_class($this), 'getHeaderActions')) {
            $actions = parent::getHeaderActions();
        }

        // Tambahkan action clear draft
        $actions[] = $this->getClearDraftAction();

        return $actions;
    }

    /** ----------------------------------------------
     *  AUTO-RUN afterCreate()
     * ---------------------------------------------- */
    protected function afterCreate(): void
    {
        // Jalankan original afterCreate() jika ada
        if (method_exists(get_parent_class($this), 'afterCreate')) {
            parent::afterCreate();
        }

        // Tambahkan behavior trait
        $this->clearDraftScript();
    }
}
