<?php

use App\Filament\Pages\Panduan\PanduanSistem;
use App\Models\User;
use App\Services\Panduan\PageGuideRegistry;
use App\Services\Panduan\PanduanRegistry;
use App\Utils\Help\ContextualHelpAction;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

uses(TestCase::class);

test('every pilot page registers its specific guide action and readable operational article', function () {
    $pilotPages = array_diff_key(PageGuideRegistry::pages(), \App\Services\Panduan\WorkflowGuideRegistry::pages());
    expect($pilotPages)->toHaveCount(6);

    foreach ($pilotPages as $pageClass => $topic) {
        $page = new $pageClass;
        $method = new ReflectionMethod($page, 'getHeaderActions');
        $actions = [];
        foreach ($method->invoke($page) as $action) {
            array_push($actions, ...($action instanceof \Filament\Actions\ActionGroup ? array_values($action->getFlatActions()) : [$action]));
        }
        $guideActions = array_values(array_filter($actions, fn ($action) => $action->getName() === 'panduan_'.str_replace('-', '_', $topic)));
        expect($guideActions)->toHaveCount(1);
        $action = $guideActions[0];
        expect($action->getLabel())->toBe('Panduan halaman ini');
        $html = $action->getModalContent()->render();
        expect($html)->toContain('Tujuan halaman', 'Yang perlu disiapkan', 'Langkah kerja', 'Kendala umum', 'Filter dan dokumen')
            ->and($html)->toContain(e(PanduanSistem::getUrl(['topic' => $topic], panel: 'admin')));
        $article = PanduanRegistry::getArticle($topic);
        expect($article['audience'])->toBe('operasional');
        // All source Markdown links in the pilot point to registered, navigable topics.
        expect($article['html'])->not->toMatch('/href="[^\"]+\.md(?:#[^\"]*)?"/');
    }
});

test('missing page mappings and unknown topics cannot pretend to have a guide', function () {
    expect(fn () => PageGuideRegistry::topicForPage(PanduanSistem::class))->toThrow(InvalidArgumentException::class)
        ->and(fn () => ContextualHelpAction::make('tidak-ada'))->toThrow(InvalidArgumentException::class);
});

test('missing physical guide documents fail explicitly', function () {
    File::shouldReceive('exists')->once()->andReturnFalse();
    expect(fn () => PanduanRegistry::getArticle('pencairan-event'))->toThrow(RuntimeException::class, 'Dokumen panduan tidak ditemukan');
});

test('TOC anchors preserve formatted headings and parentheses while handling duplicates and code', function () {
    $markdown = "## **Progres** (Persiapan)\n\n## **Progres** (Persiapan)\n\n```md\n## Bukan heading\n```\n\n### Bukti & rekening\n";
    $toc = PanduanRegistry::extractToc($markdown);
    $html = PanduanRegistry::renderMarkdown($markdown);
    expect($toc)->toHaveCount(3)
        ->and($toc[0]['title'])->toBe('Progres (Persiapan)')
        ->and($toc[0]['slug'])->not->toBe($toc[1]['slug']);
    foreach ($toc as $heading) {
        expect($html)->toContain('id="'.$heading['slug'].'"');
    }
});

test('Markdown rejects raw HTML and unsafe URLs while preserving external and topic links', function () {
    $html = PanduanRegistry::renderMarkdown('<script>alert(1)</script>'."\n\n[unsafe](javascript:alert(1))\n\n[external](https://example.com/alur_cash_in.md)\n\n[local](5.pelaporan/alur_cash_in.md)");
    expect($html)->not->toContain('<script>', 'href="javascript:')
        ->and($html)->toContain('href="https://example.com/alur_cash_in.md"')
        ->and($html)->toContain(e(PanduanSistem::getUrl(['topic' => 'cash-in'], panel: 'admin')));
});

test('search finds field instructions inside operational content', function () {
    expect(PanduanRegistry::searchTopics('nomor kwitansi', 'panduan-halaman'))->toHaveKey('pencairan-cash');
});

test('guide relevance follows context aware role checks and never invents a role', function () {
    $user = Mockery::mock(User::class)->makePartial();
    $user->shouldReceive('hasRole')->andReturnUsing(fn ($role) => in_array($role, ['KEUANGAN', 'PIC_EVENT'], true));
    expect(PanduanRegistry::roleGuidance('pencairan-pengajuan', $user))->toHaveKeys(['KEUANGAN', 'PIC_EVENT'])
        ->not->toHaveKey('SUPER_ADMIN')
        ->and(PanduanRegistry::roleGuidance('pencairan-pengajuan', null))->toBe([]);
});
