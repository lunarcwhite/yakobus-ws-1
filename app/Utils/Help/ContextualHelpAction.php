<?php

namespace App\Utils\Help;

use App\Services\Panduan\PageGuideRegistry;
use App\Services\Panduan\PanduanRegistry;
use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;
use InvalidArgumentException;

class ContextualHelpAction
{
    /**
     * Membuat Action untuk Header Page (List / View / Edit Page)
     */
    public static function make(string $topicKey, ?string $customLabel = null): Action
    {
        $topic = PanduanRegistry::getTopic($topicKey)
            ?? throw new InvalidArgumentException("Topik panduan tidak terdaftar: {$topicKey}");
        $label = $customLabel ?? 'Panduan '.$topic['badge'];

        return Action::make('panduan_'.str_replace('-', '_', $topicKey))
            ->label($label)
            ->icon(Heroicon::OutlinedQuestionMarkCircle)
            ->color('warning')
            ->slideOver()
            ->modalWidth('3xl')
            ->modalHeading($topic['title'])
            ->modalDescription($topic['summary'])
            ->modalContent(fn () => view('filament.components.panduan.contextual-modal', [
                'topic' => $topic,
                'topicKey' => $topicKey,
                'article' => PanduanRegistry::getArticle($topicKey),
                'guidance' => PanduanRegistry::roleGuidance($topicKey, auth()->user()),
            ]))
            ->modalSubmitAction(false)
            ->modalCancelActionLabel('Tutup Panduan');
    }

    public static function forPage(string $page): Action
    {
        return self::make(PageGuideRegistry::topicForPage($page), 'Panduan halaman ini');
    }
}
