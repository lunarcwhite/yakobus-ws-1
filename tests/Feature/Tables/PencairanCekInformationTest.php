<?php

use App\Filament\Resources\PengajuanPencairanAnggarans\Tables\PengajuanPencairanAnggaransTable;
use App\Filament\Resources\PengajuanPencairanAnggarans\Schemas\PengajuanPencairanAnggaranInfolist;
use App\Models\GroupCek;
use App\Models\PengajuanPencairanAnggaran;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema as DatabaseSchema;
use Tests\Fixtures\ReadableTableComponent;

beforeEach(function () {
    (require database_path('migrations/2026_05_12_111218_create_group_ceks_table.php'))->up();
    (require database_path('migrations/2026_05_07_154740_create_catatan_pengajuan_pencairan_anggarans_table.php'))->up();
    $this->component = new class extends ReadableTableComponent {
        public string $activeTab = 'Approved';
        public function useTable(Table $table): void { $this->table = $table; }
    };
    $this->table = PengajuanPencairanAnggaransTable::configure(Table::make($this->component));
    $this->component->useTable($this->table);
});

it('shows the linked cheque or an explicit unassigned state in payment information', function () {
    $column = $this->table->getColumn('ifJenisPengajuanPencairanAnggaranIsTransfer.nama_bank');
    $record = new PengajuanPencairanAnggaran(['jenis_pencairan_anggaran' => 'Cash', 'id_group_cek' => 1]);
    $record->id = 1;
    $record->setRelation('groupCek', new GroupCek(['no_cek' => 'CK-2026-117', 'tanggal' => '2026-11-17']));
    $record->setRelation('ifJenisPengajuanPencairanAnggaranIsTransfer', null);
    $column->record($record);
    expect($column->getState())->toBe('CK-2026-117')
        ->and($column->getDescriptionBelow())->toBeNull();
    $record->id_group_cek = null;
    $record->id = 2;
    $record->setRelation('groupCek', null);
    expect($column->getState())->toBe('Belum terhubung ke cek');
    $transfer = new PengajuanPencairanAnggaran(['jenis_pencairan_anggaran' => 'Transfer PIC']);
    $transfer->id = 3;
    $transfer->setRelation('ifJenisPengajuanPencairanAnggaranIsTransfer', new \App\Models\IfJenisPengajuanPencairanAnggaranIsTransfer([
        'nama_bank' => 'BCA', 'no_rekening' => '123456', 'atas_nama' => 'Nama Penerima',
    ]));
    $column->record($transfer);
    expect($column->getState())->toBe('BCA')
        ->and((string) $column->getDescriptionBelow())->toContain('123456', 'Nama Penerima');
});

it('shows cheque number and date only for cash details', function () {
    $record = new PengajuanPencairanAnggaran(['jenis_pencairan_anggaran' => 'Cash', 'id_group_cek' => 1]);
    $record->setRelation('rincianItemPencairanAnggaran', collect());
    $record->setRelation('catatanPengajuanPencairanAnggaran', collect());
    $record->setRelation('ifJenisPengajuanPencairanAnggaranIsTransfer', null);
    $record->setRelation('groupCek', new GroupCek(['no_cek' => 'CK-117', 'tanggal' => '2026-11-17']));
    $schema = PengajuanPencairanAnggaranInfolist::configure(Schema::make($this->component)->record($record));
    $entries = collect($schema->getFlatComponents(withHidden: true));
    $number = $entries->first(fn ($entry) => $entry instanceof \Filament\Infolists\Components\TextEntry && $entry->getName() === 'groupCek.no_cek');
    $date = $entries->first(fn ($entry) => $entry instanceof \Filament\Infolists\Components\TextEntry && $entry->getName() === 'groupCek.tanggal');
    expect($number->getState())->toBe('CK-117')
        ->and($date->formatState($date->getState()))->toBe('17 Nov 2026');
    $fieldset = $number->getContainer()->getParentComponent();
    expect($fieldset->isVisible())->toBeTrue();
    $record->jenis_pencairan_anggaran = 'Transfer PIC';
    expect($fieldset->isVisible())->toBeFalse();
});

it('filters approved cash and both transfer types without applying the hidden filter on other tabs', function () {
    // Minimal physical enum column from 2025_11_17_025919; no model observers/scopes needed.
    DatabaseSchema::create('pengajuan_pencairan_anggarans', function (Blueprint $table) {
        $table->id();
        $table->enum('jenis_pencairan_anggaran', ['Transfer Langsung', 'Transfer PIC', 'Cash'])->default('Transfer Langsung');
    });
    foreach (['Cash', 'Transfer Langsung', 'Transfer PIC'] as $type) {
        DB::table('pengajuan_pencairan_anggarans')->insert(['jenis_pencairan_anggaran' => $type]);
    }
    $filter = $this->table->getFilter('jenis_pencairan_anggaran');
    expect($filter->isVisible())->toBeTrue()
        ->and($filter->apply(PengajuanPencairanAnggaran::withoutGlobalScopes(), ['value' => 'Cash'])->pluck('jenis_pencairan_anggaran')->all())->toBe(['Cash'])
        ->and($filter->apply(PengajuanPencairanAnggaran::withoutGlobalScopes(), ['value' => 'Transfer'])->pluck('jenis_pencairan_anggaran')->all())->toBe(['Transfer Langsung', 'Transfer PIC'])
        ->and($filter->apply(PengajuanPencairanAnggaran::withoutGlobalScopes(), ['value' => null])->count())->toBe(3);
    $this->component->activeTab = 'Cash';
    expect($filter->isVisible())->toBeFalse()
        ->and($filter->apply(PengajuanPencairanAnggaran::withoutGlobalScopes(), ['value' => 'Transfer'])->count())->toBe(3);
    $this->component->activeTab = 'Approved';
    expect($filter->isVisible())->toBeTrue();
});
