<?php

namespace App\Filament\Resources\PengajuanPencairanAnggarans\RelationManagers;

use App\Models\AktorPanitiaProgramKerja;
use App\Enums\StatusApprovalPencairanAnggaran;
use Illuminate\Database\Eloquent\Model;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Table;

class PengajuanAnggaranDiambilRelationManager extends RelationManager
{
    protected static string $relationship = 'pengajuanAnggaranDiambil';

    protected static ?string $title = 'Data Pengambilan Dana (Cash)';

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return $ownerRecord->jenis_pencairan_anggaran === 'Cash';
    }

    public function isReadOnly(): bool
    {
        if (auth()->user()->hasRole('KEUANGAN')) {
            return false;
        }

        return true;
    }

    public function form(Schema $form): Schema
    {
        return $form
            ->components([
                Section::make('Input Pengambilan Dana')
                    ->schema([
                        DatePicker::make('tanggal_diambil')
                            ->required()
                            ->default(now())
                            ->displayFormat('d M Y')
                            ->native(false),
                        Select::make('nama_yang_mengambil')
                            ->label('Nama Yang Mengambil')
                            ->options(function () {
                                $record = $this->getOwnerRecord();
                                // 1. Ambil semua panitia/aktor
                                $options = AktorPanitiaProgramKerja::query()
                                    ->whereHas('panitiaProgramKerja', function ($q) use ($record) {
                                        $q->where('id_tanggal_pelaksanaan_kegiatan', $record->id_tanggal_pelaksanaan_kegiatan);
                                    })
                                    ->with('employee')
                                    ->get()
                                    ->pluck('employee.nama', 'employee.nama')
                                    ->toArray();

                                // 2. Ambil nama default dari employee kegiatan
                                $defaultName = $record->tanggalPelaksanaanKegiatan?->employee?->nama;

                                // 3. Jika nama default tidak ada di dalam list panitia, masukkan secara manual
                                if ($defaultName && !isset($options[$defaultName])) {
                                    $options[$defaultName] = $defaultName;
                                }

                                return $options;
                            })
                            ->default(fn() => $this->getOwnerRecord()->tanggalPelaksanaanKegiatan?->employee?->nama)
                            ->preload()
                            ->required()
                            ->searchable(),
                        TextInput::make('jumlah_anggaran_yang_diambil')
                            ->label('Jumlah Yang Diambil')
                            ->default(function () {
                                $parent = $this->getOwnerRecord();
                                $alreadyTaken = $parent->pengajuanAnggaranDiambil()->sum('jumlah_anggaran_yang_diambil');
                                $alreadyReturned = $parent->pengembalianCashIns()->sum('jumlah_yang_dikembalikan');
                                if ($parent->id_tgl_frekuensi) {
                                    $alreadyReturned += (float) \App\Models\CashIn::withoutGlobalScopes()
                                        ->where('id_tanggal_frekuensi_pelaksanaan_project', $parent->id_tgl_frekuensi)
                                        ->where('sumber_pengembalian', \App\Utils\Budget\LpjBudgetHelper::SUMBER_PENCAIRAN)
                                        ->whereNull('id_pengajuan_pencairan_anggaran')
                                        ->sum('jumlah_yang_dikembalikan');
                                }
                                return max(0, $parent->total_pencairan - $alreadyTaken - $alreadyReturned);
                            })
                            ->live(onBlur: true)
                            ->moneyInput()
                            ->rules([
                                fn($record) => function (string $attribute, $value, $fail) use ($record) {
                                    $value = (int) str_replace(',', '', $value);
                                    $parent = $this->getOwnerRecord();
                                    // Max yang bisa diambil = total_pencairan − sudah dikembalikan (CashIn pencairan).
                                    // Cegah PIC ambil kembali cash yang sudah di-return ke kas (sisa negatif).
                                    $alreadyReturned = $parent->pengembalianCashIns()->sum('jumlah_yang_dikembalikan');
                                    if ($parent->id_tgl_frekuensi) {
                                        $alreadyReturned += (float) \App\Models\CashIn::withoutGlobalScopes()
                                            ->where('id_tanggal_frekuensi_pelaksanaan_project', $parent->id_tgl_frekuensi)
                                            ->where('sumber_pengembalian', \App\Utils\Budget\LpjBudgetHelper::SUMBER_PENCAIRAN)
                                            ->whereNull('id_pengajuan_pencairan_anggaran')
                                            ->sum('jumlah_yang_dikembalikan');
                                    }
                                    $max = $parent->total_pencairan - $alreadyReturned;

                                    $alreadyTaken = $parent->pengajuanAnggaranDiambil()
                                        ->when($record, fn($q) => $q->where('id', '!=', $record->id))
                                        ->sum('jumlah_anggaran_yang_diambil');

                                    if (($alreadyTaken + $value) > $max) {
                                        $remaining = $max - $alreadyTaken;
                                        $fail("Jumlah yang diambil melebihi sisa anggaran yang tersedia (Sisa: IDR " . number_format(max(0, $remaining), 0, ',', '.') . ")");
                                    }
                                },
                            ])
                            ->required(),
                        TextInput::make('no_kwitansi')
                            ->label('Nomor Kwitansi')
                            ->placeholder('Dibuat otomatis oleh sistem jika kosong')
                            ->nullable(),
                        Textarea::make('keterangan')
                            ->rows(3)
                            ->columnSpanFull()
                    ])->columnSpanFull()
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('no_kwitansi')
            ->columns([
                TextColumn::make('tanggal_diambil')
                    ->date('d M Y')
                    ->sortable(),
                TextColumn::make('nama_yang_mengambil')
                    ->searchable(),
                TextColumn::make('jumlah_anggaran_yang_diambil')
                    ->money('IDR', locale: 'id')
                    ->alignEnd(),
                TextColumn::make('no_kwitansi')
                    ->searchable(),
                TextColumn::make('keterangan'),
            ])
            ->tap(fn (Table $table) => \App\Filament\Tables\TableReadability::apply(
                $table,
                textColumns: ['nama_yang_mengambil', 'no_kwitansi', 'keterangan'],
            ))
            ->filters([
                //
            ])
            ->headerActions([
                CreateAction::make()
                    ->visible(function () {
                        $record = $this->getOwnerRecord();

                        // 1. Harus sudah diapprove finance
                        if ($record->status_approval !== StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE) {
                            return false;
                        }

                        // 2. Masih ada sisa = total − diambil − dikembalikan (CashIn pencairan)
                        $totalTaken = $record->pengajuanAnggaranDiambil()->sum('jumlah_anggaran_yang_diambil');
                        $totalReturned = $record->pengembalianCashIns()->sum('jumlah_yang_dikembalikan');
                        return ($totalTaken + $totalReturned) < $record->total_pencairan;
                    }),
            ])
            ->recordActions([
                Action::make('cetak')
                    ->label('Cetak')
                    ->icon('heroicon-o-printer')
                    ->color('success')
                    ->url(fn($record) => route('cetak.pengambilan-dana', $record))
                    ->openUrlInNewTab(),
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }
}
