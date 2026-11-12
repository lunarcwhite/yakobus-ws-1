<?php

use App\Filament\Pages\Panduan\PanduanSistem;
use App\Models\User;
use App\Services\Panduan\PageGuideRegistry;
use App\Services\Panduan\PanduanRegistry;
use App\Services\Panduan\WorkflowGuideRegistry;
use Filament\Actions\ActionGroup;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

uses(TestCase::class);

test('workflow guide coverage includes all declared tasks and registered role labels', function () {
    expect(WorkflowGuideRegistry::pages())->toHaveCount(35)
        ->and(WorkflowGuideRegistry::definitions())->toHaveCount(32)
        ->and(PageGuideRegistry::pages())->toHaveCount(41)
        ->and(WorkflowGuideRegistry::pages()[\App\Filament\Resources\PengajuanEventTambahans\Pages\ListPengajuanEventTambahans::class])->toBe('event-tambahan')
        ->and(WorkflowGuideRegistry::pages()[\App\Filament\Resources\PengajuanEventTambahans\Pages\ViewPengajuanEventTambahan::class])->toBe('event-tambahan');

    foreach (WorkflowGuideRegistry::definitions() as $key => $definition) {
        expect(array_keys($definition['role_guidance']))->toBe($definition['roles']);
        foreach ($definition['roles'] as $role) {
            expect(PanduanSistem::roleLabels())->toHaveKey($role);
        }
        $article = PanduanRegistry::getArticle($key);
        expect($article['audience'])->toBe('operasional')
            ->and($article['html'])->toContain('Tujuan halaman', 'Yang perlu disiapkan', 'Langkah kerja', 'Hasil dan tahap berikutnya', 'Kendala umum', 'Filter dan dokumen')
            ->and($article['html'])->not->toMatch('/href="[^"]+\.md(?:#[^"]*)?"/');
    }
});

test('workflow pages retain original actions and register one correctly targeted guide', function (string $pageClass, string $topicKey) {
    Http::fake();
    $user = Mockery::mock(User::class)->makePartial();
    $user->shouldReceive('hasRole')->andReturnFalse();
    $user->shouldReceive('hasAnyRole')->andReturnFalse();
    auth()->setUser($user);

    $page = new $pageClass;
    $method = new ReflectionMethod($page, 'getHeaderActions');
    $actions = [];
    foreach ($method->invoke($page) as $action) {
        array_push($actions, ...($action instanceof ActionGroup ? array_values($action->getFlatActions()) : [$action]));
    }
    $names = array_map(fn ($action) => $action->getName(), $actions);
    $originalNames = [
        'ListTanggalPelaksanaanKegiatans' => ['create_project_manajemen'],
        'ViewTanggalPelaksanaanKegiatan' => ['submit_event_kepala_unit', 'ApproveKeuangan', 'reject_event'],
        'ViewTanggalFrekuensiPelaksanaanProject' => ['submit_perencanaan', 'approve_perencanaan', 'status_indicator'],
        'ListFrekuensiLpj' => ['back'],
        'ViewLpj' => ['submit_lpj', 'approve_lpj', 'reject_lpj', 'back'],
        'ListCashIns' => ['create'],
        'EditCashIn' => ['delete'],
        'ViewCashIn' => ['edit', 'cetak', 'cetak_bkm', 'view_lpj'],
        'ListDefisits' => ['create'],
        'EditDefisit' => ['delete'],
        'ViewDefisit' => ['edit', 'cetak', 'cetak_bkk', 'view_lpj'],
        'ViewHonor' => ['lihat_event'],
        'ApprovalHonorKeuangan' => ['tarik_data_honor_ws2', 'fix_data_ws2', 'tarik_data_ekskur'],
        'EditRekapHonorPerOrang' => ['delete'],
    ];
    foreach ($originalNames[class_basename($pageClass)] ?? [] as $name) {
        expect($names)->toContain($name);
    }
    $guides = array_values(array_filter($actions, fn ($action) => str_starts_with($action->getName(), 'panduan_')));
    expect($guides)->toHaveCount(1)
        ->and($guides[0]->getName())->toBe('panduan_'.str_replace('-', '_', $topicKey))
        ->and($guides[0]->getLabel())->toBe('Panduan halaman ini')
        ->and($guides[0]->getModalContent()->render())->toContain(e(PanduanRegistry::getTopic($topicKey)['title']));
    Http::assertNothingSent();
})->with(array_map(fn ($page, $topic) => [$page, $topic], array_keys(WorkflowGuideRegistry::pages()), array_values(WorkflowGuideRegistry::pages())));

test('detail guide installation preserves original receipt and voucher URL targets', function (string $pageClass, string $modelClass, array $attributes, array $targets) {
    $page = new $pageClass;
    $actions = [];
    foreach ((new ReflectionMethod($page, 'getHeaderActions'))->invoke($page) as $action) {
        array_push($actions, ...($action instanceof ActionGroup ? array_values($action->getFlatActions()) : [$action]));
    }
    $record = (new $modelClass)->setRawAttributes($attributes);
    foreach ($targets as $name => [$route, $recordId]) {
        $action = collect($actions)->first(fn ($action) => $action->getName() === $name);
        expect($action)->not->toBeNull();
        $action->record($record);
        expect($action->getUrl())->toBe(route($route, $recordId))
            ->and($action->shouldOpenUrlInNewTab())->toBeTrue();
    }
})->with([
    'Cash In' => [\App\Filament\Resources\CashIns\Pages\ViewCashIn::class, \App\Models\CashIn::class, ['id' => 123, 'id_bukti_penerimaan' => 456], ['cetak' => ['cetak.cash-in', 123], 'cetak_bkm' => ['cetak.bukti-penerimaan', 456]]],
    'Defisit' => [\App\Filament\Resources\Defisits\Pages\ViewDefisit::class, \App\Models\Defisit::class, ['id' => 123, 'id_bukti_pengeluaran' => 789], ['cetak' => ['cetak.defisit', 123], 'cetak_bkk' => ['cetak.bukti-pengeluaran', 789]]],
]);
