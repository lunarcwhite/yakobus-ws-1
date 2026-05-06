<?php

namespace App\Filament\Resources\TanggalPelaksanaanKegiatans\RelationManagers;

use Filament\Actions\AssociateAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\DissociateAction;
use Filament\Actions\DissociateBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use App\Models\AnggaranProgramKerja;
use App\Models\TanggalFrekuensiPelaksanaanProject;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\RawJs;
use Illuminate\Support\Carbon;

class PengajuanPencairanAnggaranRelationManager extends RelationManager
{
    protected static string $relationship = 'pengajuanPencairanAnggaran';

    public function isReadOnly(): bool
    {
        return false;
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informasi tanggal')
                    ->schema([
                        Group::make()
                            ->schema([
                                Select::make('id_tgl_frekuensi')
                                    ->label('Tanggal pelaksanaan')
                                    ->options(
                                        function () {
                                            return TanggalFrekuensiPelaksanaanProject::where('id_tanggal_pelaksanaan_kegiatan', $this->ownerRecord->id)
                                                ->get()
                                                ->mapWithKeys(fn($item) => [$item->id => $item->nama_sub_kegiatan . " (" . Carbon::parse($item->tanggal_mulai)->format('d M Y') . ")" ?: $item->tanggal_mulai]);
                                        }
                                    )
                                    ->preload()
                                    ->required()
                                    ->default(function () {
                                        if ($this->ownerRecord->id) {
                                            return TanggalFrekuensiPelaksanaanProject::where('id_tanggal_pelaksanaan_kegiatan', $this->ownerRecord->id)->first()->id;
                                        }
                                        return null;
                                    }),
                                DatePicker::make('tanggal_dibutuhkan')
                                    ->label('Tanggal Dibutuhkan')
                                    ->displayFormat('d M Y')
                                    ->native(false)
                                    ->required(),
                                Textarea::make('keterangan_kebutuhan_anggaran')
                                    ->label('Keterangan')
                                    ->rows(3),
                            ])->columns(3),
                    ])->columnSpanFull(),

                Repeater::make('rincianItemPencairanAnggaran')
                    ->relationship()
                    ->collapsible()
                    ->itemLabel(function (array $state): ?string {
                        $anggaranId = $state['id_anggaran'] ?? null;

                        if (! $anggaranId) {
                            return 'Item Rincian Baru';
                        }

                        $apk = AnggaranProgramKerja::with('itemAnggaran')->find($anggaranId);

                        if (! $apk) {
                            return null;
                        }

                        return ($apk->itemAnggaran->nama_item_anggaran ?? 'N/A') . ($apk->keterangan ? " - {$apk->keterangan}" : "");
                    })
                    ->schema([
                        Select::make('id_anggaran')
                            ->label('Item Anggaran')
                            ->live()
                            ->options(function () {
                                return AnggaranProgramKerja::query()
                                    ->where('id_tanggal_pelaksanaan_kegiatan', $this->ownerRecord->id)
                                    ->with('itemAnggaran')
                                    ->get()
                                    ->mapWithKeys(fn($apk) => [
                                        $apk->id => ($apk->itemAnggaran->nama_item_anggaran ?? 'N/A') . ($apk->keterangan ? " - {$apk->keterangan}" : "")
                                    ]);
                            })
                            ->afterStateUpdated(function ($state, $set) {

                                $budget = AnggaranProgramKerja::find($state);
                                if ($budget) {
                                    return $set('jumlah_pengajuan', $budget->total_budget_line);
                                }

                                return false;
                            })
                            ->preload()
                            ->required(),
                        TextInput::make('keterangan')
                            ->label('Keterangan Item'),
                        TextInput::make('jumlah_pengajuan')
                            ->prefix('Rp ')
                            ->live(onBlur: true)
                            ->mask(RawJs::make('$money($input)'))
                            ->stripCharacters(',')
                            ->afterStateUpdated(function (?string $state, Set $set, Get $get) {
                                if (blank($state)) {
                                    return;
                                }

                                // 1. Ubah inputan user menjadi angka asli (hapus koma)
                                $inputValue = (int) str_replace(',', '', $state);

                                // 2. Ambil ID Anggaran yang sedang dipilih di baris (repeater) ini
                                $idAnggaran = $get('id_anggaran');

                                if ($idAnggaran) {
                                    $budget = AnggaranProgramKerja::find($idAnggaran);

                                    // 3. Cek apakah input lebih besar dari total_budget_line
                                    if ($budget && $inputValue > $budget->total_budget_line) {

                                        // 4. Paksa set state (nilai) kembali ke nilai maksimal
                                        $set('jumlah_pengajuan', $budget->total_budget_line);

                                        // 5. Tampilkan Notifikasi Toast kepada user
                                        Notification::make()
                                            ->warning()
                                            ->title('Melebihi Batas Budget')
                                            ->body('Jumlah maksimal yang dapat diajukan untuk item ini adalah Rp ' . number_format($budget->total_budget_line, 0, ',', '.'))
                                            ->send();
                                    }
                                }
                            })
                            ->dehydrateStateUsing(function ($state) {
                                if (blank($state)) {
                                    return null;
                                }
                                return (int) str_replace(',', '', $state);
                            })
                            ->step(10000),
                    ])
                    ->columns(3)
                    ->addActionLabel('Tambah Item Rincian')
                    ->columnSpanFull(),

                Section::make('Jenis Pembayaran')
                    ->schema([
                        Select::make('jenis_pencairan_anggaran')
                            ->hiddenLabel()
                            ->options([
                                'Transfer Langsung' => 'Transfer Langsung',
                                'Transfer PIC' => 'Transfer PIC',
                                'Cash' => 'Cash',
                            ])
                            ->live()
                            ->required(),
                        Group::make()
                            ->relationship('ifJenisPengajuanPencairanAnggaranIsTransfer')
                            ->schema(fn(Get $get): array => match ($get('jenis_pencairan_anggaran')) {
                                'Transfer Langsung', 'Transfer PIC' => [
                                    TextInput::make('nama_bank')
                                        ->autocapitalize('words')
                                        ->label('Nama Bank')
                                        ->required()
                                        ->live()
                                        ->extraInputAttributes(['style' => 'text-transform: uppercase;'])
                                        ->dehydrateStateUsing(fn(string $state): string => strtoupper($state)),
                                    TextInput::make('atas_nama')
                                        ->label('Atas Nama')
                                        ->required(),
                                    TextInput::make('no_rekening')
                                        ->label('No Rekening')
                                        ->numeric()
                                        ->required(),
                                ],
                                default => [],
                            })
                            ->columns(3)
                            ->columnSpanFull(),
                    ])->columnSpanFull(),
            ]);
    }

    public function infolist(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('id_tgl_frekuensi')
                    ->numeric()
                    ->placeholder('-'),
                TextEntry::make('keterangan_kebutuhan_anggaran')
                    ->placeholder('-'),
                TextEntry::make('tanggal_dibutuhkan')
                    ->date()
                    ->placeholder('-'),
                TextEntry::make('jenis_pencairan_anggaran')
                    ->badge(),
                TextEntry::make('total_pencairan')
                    ->numeric(),
                TextEntry::make('created_at')
                    ->dateTime()
                    ->placeholder('-'),
                TextEntry::make('updated_at')
                    ->dateTime()
                    ->placeholder('-'),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('jenis_pencairan_anggaran')
            ->columns([
                TextColumn::make('id_tgl_frekuensi')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('keterangan_kebutuhan_anggaran')
                    ->searchable(),
                TextColumn::make('tanggal_dibutuhkan')
                    ->date()
                    ->sortable(),
                TextColumn::make('jenis_pencairan_anggaran')
                    ->badge(),
                TextColumn::make('total_pencairan')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                //
            ])
            ->headerActions([
                CreateAction::make(),
                AssociateAction::make(),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
                DissociateAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DissociateBulkAction::make(),
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
