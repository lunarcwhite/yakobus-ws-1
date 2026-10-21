<?php

use App\Models\TahunPelajaran;
use App\Utils\Database\ReadQueryContext;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

it('reuses metadata and invalidates missing table and column facts after DDL', function () {
    $context = app(ReadQueryContext::class);
    expect($context->hasTable('audit_metadata'))->toBeFalse();
    Schema::create('audit_metadata', fn (Blueprint $table) => $table->id());
    expect($context->hasTable('audit_metadata'))->toBeTrue()
        ->and($context->hasColumn('audit_metadata', 'added'))->toBeFalse();
    Schema::table('audit_metadata', fn (Blueprint $table) => $table->string('added')->nullable());
    expect($context->hasColumn('audit_metadata', 'added'))->toBeTrue();
    $context->hasTable('audit_metadata');
    DB::enableQueryLog();
    DB::flushQueryLog();
    for ($i = 0; $i < 10; $i++) {
        $context->hasTable('audit_metadata');
        $context->hasColumn('audit_metadata', 'ADDED');
    }
    expect(DB::getQueryLog())->toBeEmpty();
    DB::disableQueryLog();
    Schema::dropAllTables();
    expect($context->hasTable('audit_metadata'))->toBeFalse();
});

it('reads active years afresh after writes rollbacks and request boundaries without caching session overrides', function () {
    Schema::create('tahun_pelajaran', function (Blueprint $table) {
        $table->id();
        $table->string('tahun_pelajaran', 9)->nullable();
        $table->boolean('is_active')->default(true)->nullable();
        $table->timestamps();
    });
    DB::table('tahun_pelajaran')->insert([
        ['id' => 1, 'tahun_pelajaran' => '2025/2026', 'is_active' => true],
        ['id' => 2, 'tahun_pelajaran' => '2026/2027', 'is_active' => false],
    ]);
    expect(TahunPelajaran::currentId())->toBe(1);
    DB::enableQueryLog();
    DB::flushQueryLog();
    expect(TahunPelajaran::currentId())->toBe(1);
    expect(DB::getQueryLog())->toBeEmpty();
    DB::disableQueryLog();
    session(['tahun_pelajaran_aktif' => 2]);
    expect(TahunPelajaran::currentId())->toBe(2);
    session()->forget('tahun_pelajaran_aktif');
    DB::beginTransaction();
    DB::table('tahun_pelajaran')->update(['is_active' => false]);
    DB::table('tahun_pelajaran')->where('id', 2)->update(['is_active' => true]);
    expect(TahunPelajaran::currentId())->toBe(2);
    DB::rollBack();
    expect(TahunPelajaran::currentId())->toBe(1);
    $oldRequest = app('request');
    $nextRequest = Request::create('/next-request');
    $nextRequest->setLaravelSession(app('session.store'));
    app()->instance('request', $nextRequest);
    try {
        DB::enableQueryLog();
        DB::flushQueryLog();
        expect(TahunPelajaran::currentId())->toBe(1);
        expect(DB::getQueryLog())->not->toBeEmpty();
    } finally {
        DB::disableQueryLog();
        app()->instance('request', $oldRequest);
    }
});
