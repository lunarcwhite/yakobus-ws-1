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
use Filament\Support\RawJs;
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
                            ->prefix('IDR')
                            ->default(function () {
                                $parent = $this->getOwnerRecord();
                                $alreadyTaken = $parent->pengajuanAnggaranDiambil()->sum('jumlah_anggaran_yang_diambil');
                                return $parent->total_pencairan - $alreadyTaken;
                            })
                            ->live(onBlur: true)
                            ->mask(RawJs::make('$money($input)'))
                            ->stripCharacters(',')
                            ->dehydrateStateUsing(function ($state) {
                                if (blank($state)) {
                                    return null;
                                }
                                return (int) str_replace(',', '', $state);
                            })
                            ->rules([
                                fn ($record) => function (string $attribute, $value, $fail) use ($record) {
                                    $value = (int) str_replace(',', '', $value);
                                    $parent = $this->getOwnerRecord();
                                    $max = $parent->total_pencairan;
                                    
                                    $alreadyTaken = $parent->pengajuanAnggaranDiambil()
                                        ->when($record, fn($q) => $q->where('id', '!=', $record->id))
                                        ->sum('jumlah_anggaran_yang_diambil');
                                        
                                    if (($alreadyTaken + $value) > $max) {
                                        $remaining = $max - $alreadyTaken;
                                        $fail("Jumlah yang diambil melebihi sisa anggaran yang tersedia (Sisa: IDR " . number_format($remaining, 0, ',', '.') . ")");
                                    }
                                },
                            ])
                            ->step(10000)
                            ->required(),
                        TextInput::make('no_kwitansi')
                            ->label('Nomor Kwitansi'),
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
                TextColumn::make('keterangan')
                    ->limit(50),
            ])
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

                        // 2. Belum diambil semua
                        $totalTaken = $record->pengajuanAnggaranDiambil()->sum('jumlah_anggaran_yang_diambil');
                        return $totalTaken < $record->total_pencairan;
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
