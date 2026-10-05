<?php

namespace App\Utils\Help;

use App\Services\Panduan\PanduanRegistry;
use Filament\Actions\Action as PageAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Actions\Action as TableAction;

class ContextualHelpAction
{
    /**
     * Membuat Action untuk Page Header (List / View / Edit Page)
     */
    public static function make(string $topicKey, ?string $customLabel = null): PageAction
    {
        $topic = PanduanRegistry::getTopic($topicKey);
        $label = $customLabel ?? ($topic ? 'Panduan ' . ($topic['badge'] ?? 'Alur') : 'Panduan Alur');

        return PageAction::make('panduan_' . str_replace('-', '_', $topicKey))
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

    /**
     * Membuat Action untuk Filament Table Header Action
     */
    public static function forTable(string $topicKey, ?string $customLabel = null): TableAction
    {
        $topic = PanduanRegistry::getTopic($topicKey);
        $label = $customLabel ?? ($topic ? 'Panduan ' . ($topic['badge'] ?? 'Alur') : 'Panduan Alur');

        return TableAction::make('panduan_' . str_replace('-', '_', $topicKey))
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
