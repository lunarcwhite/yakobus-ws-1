<?php

namespace App\Traits;

use Filament\Actions\Action;
use Filament\Notifications\Notification;

trait HandlesDraftAction
{
    protected function getDraftPrefix(): string
    {
        $resource = str($this->getResource()::getSlug())->replace('-', '_');
        $userId = auth()->id();

        return "draft_{$resource}_user_{$userId}";
    }

    protected function getDraftConfig(): array
    {
        return [
            'prefix' => $this->getDraftPrefix(),
            'expirySuffix' => '_expiry',
        ];
    }

    protected function clearDraftScript(): void
    {
        $config = $this->getDraftConfig();

        $prefix = json_encode($config['prefix']);
        $expirySuffix = json_encode($config['expirySuffix']);

        $this->js("
            (function () {
                var prefix = {$prefix};
                var expirySuffix = {$expirySuffix};

                // FULL URL termasuk query string
                var fullUrl = window.location.href || '';

                // slugify agar aman untuk key localStorage
                var urlKey = fullUrl
                    .toLowerCase()
                    .replace(/^https?:\\/\\//, '')
                    .replace(/[^a-z0-9]+/g, '_')
                    .replace(/^_+|_+$/g, '');

                var storageKey = prefix + '_' + urlKey;
                var expiryKey  = storageKey + expirySuffix;

                localStorage.removeItem(storageKey);
                localStorage.removeItem(expiryKey);

                window.dispatchEvent(new CustomEvent('clear-draft'));
            })();
        ");
    }

    protected function getClearDraftAction(): Action
    {
        $config = $this->getDraftConfig();

        $prefix = json_encode($config['prefix']);
        $expirySuffix = json_encode($config['expirySuffix']);

        $hasDraftInit = "
            (function () {
                var prefix = {$prefix};
                var expirySuffix = {$expirySuffix};

                var fullUrl = window.location.href || '';
                var urlKey = fullUrl
                    .toLowerCase()
                    .replace(/^https?:\\/\\//, '')
                    .replace(/[^a-z0-9]+/g, '_')
                    .replace(/^_+|_+$/g, '');

                var storageKey = prefix + '_' + urlKey;
                return localStorage.getItem(storageKey) !== null;
            })()
        ";

        return Action::make('clear_draft')
            ->label('Hapus Draft')
            ->icon('heroicon-o-trash')
            ->color('danger')
            ->requiresConfirmation()
            ->action(function () {
                $this->clearDraftScript();
                Notification::make()->success()->title('Draft Berhasil Dihapus')->send();
                return redirect()->to(url()->previous());
            })
            ->extraAttributes([
                'x-data' => '{ hasDraft: false }',
                'x-init' => "hasDraft = {$hasDraftInit}",
                'x-show' => 'hasDraft',
                'x-on:draft-saved.window' => "hasDraft = true",
                'x-on:draft-cleared.window' => "hasDraft = false",
                'x-on:clear-draft.window' => "hasDraft = false",
            ]);
    }

    public function getHeaderActions(): array
    {
        $actions = [];

        if (method_exists(get_parent_class($this), 'getHeaderActions')) {
            $actions = parent::getHeaderActions();
        }

        $actions[] = $this->getClearDraftAction();

        return $actions;
    }

    protected function afterCreate(): void
    {
        if (method_exists(get_parent_class($this), 'afterCreate')) {
            parent::afterCreate();
        }

        $this->clearDraftScript();
    }
}
