<?php

use App\Services\Panduan\PanduanRegistry;
use Tests\TestCase;

uses(TestCase::class);

test('it returns registered categories', function () {
    $categories = PanduanRegistry::getCategories();

    expect($categories)->toBeArray()
        ->and($categories)->toHaveKey('all')
        ->and($categories)->toHaveKey('siklus-fase')
        ->and($categories)->toHaveKey('anggaran')
        ->and($categories)->toHaveKey('operasional')
        ->and($categories)->toHaveKey('keamanan-role');
});

test('it registers valid topics with existing physical files', function () {
    $topics = PanduanRegistry::getTopics();

    expect($topics)->not->toBeEmpty();

    foreach ($topics as $key => $topic) {
        expect($topic['key'])->toBe($key)
            ->and($topic['title'])->not->toBeEmpty()
            ->and($topic['category'])->not->toBeEmpty()
            ->and($topic['roles'])->not->toBeEmpty()
            ->and($topic['file'])->not->toBeEmpty();

        $fullPath = base_path('docs/alur-phase/' . $topic['file']);
        expect(file_exists($fullPath))->toBeTrue("Physical doc file for topic '{$key}' does not exist at: {$fullPath}");
    }
});

test('it loads and parses article correctly', function () {
    $article = PanduanRegistry::getArticle('fase-persiapan');

    expect($article)->not->toBeNull()
        ->and($article['title'])->toBe('Fase 3: Persiapan & Pencairan Anggaran')
        ->and($article['html'])->toContain('id="')
        ->and($article['toc'])->toBeArray()
        ->and($article['toc'])->not->toBeEmpty()
        ->and($article['word_count'])->toBeGreaterThan(0)
        ->and($article['reading_time'])->toContain('menit');
});

test('it searches topics by keyword category and role', function () {
    // 1. Search by keyword
    $results = PanduanRegistry::searchTopics('pencairan');
    expect($results)->toHaveKey('fase-persiapan');

    // 2. Search by category
    $anggaranResults = PanduanRegistry::searchTopics('', 'anggaran');
    expect($anggaranResults)->toHaveKey('defisit')
        ->and($anggaranResults)->toHaveKey('cash-in')
        ->and($anggaranResults)->not->toHaveKey('fase-desain');

    // 3. Search by role
    $auditResults = PanduanRegistry::searchTopics('', 'keamanan-role', 'SUPER_ADMIN');
    expect($auditResults)->toHaveKey('audit-log');
});
