<?php

namespace App\Utils\Help;

use App\Services\Panduan\PanduanRegistry;
use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;

class ContextualHelpAction
{
    /**
     * Membuat Action untuk Header Page (List / View / Edit Page)
     */
    public static function make(string $topicKey, ?string $customLabel = null): Action
    {
        $topic = PanduanRegistry::getTopic($topicKey);
        $label = $customLabel ?? ($topic ? 'Panduan ' . ($topic['badge'] ?? 'Alur') : 'Panduan Alur');

        return Action::make('panduan_' . str_replace('-', '_', $topicKey))
            ->label($label)
            ->icon(Heroicon::OutlinedQuestionMarkCircle)
            ->color('warning')
            ->slideOver()
            ->modalWidth('3xl')
            ->modalHeading($topic['title'] ?? 'Panduan Sistem')
            ->modalDescription($topic['summary'] ?? 'Ringkasan aturan dan alur kerja sistem.')
            ->modalContent(view('filament.components.panduan.contextual-modal', [
                'topic' => $topic,
                'topicKey' => $topicKey,
            ]))
            ->modalSubmitAction(false)
            ->modalCancelActionLabel('Tutup Panduan');
    }
}
