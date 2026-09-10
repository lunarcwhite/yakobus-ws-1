<?php

use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

uses(TestCase::class);

test('attachment-preview renders safely with no parameters passed', function () {
    $rendered = view('filament.components.attachment-preview')->render();

    expect($rendered)
        ->toContain('Tidak Ada Lampiran')
        ->toContain('Belum ada file lampiran yang diunggah');
});

test('attachment-preview renders safely when url is null', function () {
    $rendered = view('filament.components.attachment-preview', [
        'url' => null,
        'title' => 'Invoice Pembayaran',
    ])->render();

    expect($rendered)
        ->toContain('Tidak Ada Lampiran');
});

test('attachment-preview renders safely when url is empty string', function () {
    $rendered = view('filament.components.attachment-preview', [
        'url' => '',
        'title' => 'Invoice Pembayaran',
    ])->render();

    expect($rendered)
        ->toContain('Tidak Ada Lampiran');
});

test('attachment-preview renders safely when attachment is null', function () {
    $rendered = view('filament.components.attachment-preview', [
        'attachment' => null,
    ])->render();

    expect($rendered)
        ->toContain('Tidak Ada Lampiran');
});

test('attachment-preview renders pdf correctly when attachment path is provided', function () {
    Storage::fake('public');

    $rendered = view('filament.components.attachment-preview', [
        'attachment' => 'documents/test-file.pdf',
        'title' => 'Dokumen PDF',
    ])->render();

    expect($rendered)
        ->toContain('iframe')
        ->toContain('test-file.pdf')
        ->toContain('Dokumen PDF');
});

test('attachment-preview renders image correctly when url is provided', function () {
    $rendered = view('filament.components.attachment-preview', [
        'url' => 'https://example.com/uploads/photo.png',
        'title' => 'Bukti Transfer',
    ])->render();

    expect($rendered)
        ->toContain('<img')
        ->toContain('https://example.com/uploads/photo.png')
        ->toContain('Bukti Transfer');
});

test('attachment-preview renders correctly when state is provided from Filament ViewEntry', function () {
    Storage::fake('public');

    $rendered = view('filament.components.attachment-preview', [
        'state' => 'receipts/test.png',
    ])->render();

    expect($rendered)
        ->toContain('<img')
        ->toContain('receipts/test.png');
});

test('attachment-preview renders correctly when state is an array', function () {
    Storage::fake('public');

    $rendered = view('filament.components.attachment-preview', [
        'state' => ['receipts/test.png'],
    ])->render();

    expect($rendered)
        ->toContain('<img')
        ->toContain('receipts/test.png');
});

test('attachment-preview renders non-previewable file type fallback', function () {
    $rendered = view('filament.components.attachment-preview', [
        'url' => 'https://example.com/files/archive.zip',
    ])->render();

    expect($rendered)
        ->toContain('Lampiran Berbentuk File .ZIP')
        ->toContain('File ini tidak dapat ditampilkan langsung di preview browser');
});

test('wrapper blade components render safely without throwing undefined variable', function () {
    expect(fn () => view('filament.components.pdf-preview')->render())->not->toThrow(Throwable::class);
    expect(fn () => view('filament.components.invoice-preview')->render())->not->toThrow(Throwable::class);
    expect(fn () => view('filament.components.invoice-preview-infolist')->render())->not->toThrow(Throwable::class);

    expect(fn () => view('filament.components.pdf-preview', ['url' => null])->render())->not->toThrow(Throwable::class);
    expect(fn () => view('filament.components.invoice-preview', ['url' => null])->render())->not->toThrow(Throwable::class);
    expect(fn () => view('filament.components.invoice-preview-infolist', ['url' => null])->render())->not->toThrow(Throwable::class);
});
