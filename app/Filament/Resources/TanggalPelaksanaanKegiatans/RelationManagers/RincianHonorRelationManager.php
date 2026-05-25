<?php

namespace App\Filament\Resources\TanggalPelaksanaanKegiatans\RelationManagers;

use App\Models\Employee;
use App\Models\KategoriItemAnggaran;
use App\Models\TanggalPelaksanaanKegiatan;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Grouping\Group;
use Filament\Tables\Table;

class RincianHonorRelationManager extends RelationManager
{
    protected static string $relationship = 'rincianHonor';

    protected static ?string $title = 'Rincian Honor';

    protected ?int $kategoriHonorId = null;

    protected function kategoriHonor(): ?int
    {
        if ($this->kategoriHonorId !== null) {
            return $this->kategoriHonorId;
        }

        return $this->kategoriHonorId = KategoriItemAnggaran::where(
            'nama_kategori_item_anggaran',
            'Honorarium Kegiatan'
        )->value('id');
    }

    protected function budgetHonor(): int|float
    {
        $kategoriHonor = $this->kategoriHonor();

        return $this->ownerRecord
            ->anggaranProgramKerja()
            ->whereRelation('itemAnggaran', 'kategori_item_anggaran_id', $kategoriHonor)
            ->sum('total_budget_line');
    }

    public function isReadOnly(): bool
    {
        if (auth()->user()->hasRole('PIC') || $this->ownerRecord->id_employee == auth()->user()->employee->id) {
            return false;
        }
        return true;
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informasi Honor')
                    ->schema([
                        TextInput::make('bulan')
                            ->label('Bulan')
                            ->required()
                            ->disabled()
                            ->dehydrated(true)
                            ->default(now()->translatedFormat('F')),

                        Textarea::make('kegiatan')
                            ->label('Kegiatan')
                            ->required(),
                        Fieldset::make('Nama Aktor')
                            ->schema([
                                Select::make('id_employee')
                                    ->label('Pilih dari list')
                                    ->options(
                                        Employee::query()
                                            ->orderBy('nama')
                                            ->pluck('nama', 'id')
                                    )
                                    ->searchable()
                                    ->preload()
                                    ->live()
                                    ->afterStateUpdated(function ($state, $set) {
                                        if ($state) {
                                            $employee = Employee::find($state);
                                            $set('nama_employee', $employee?->nama);
                                        }
                                    }),

                                TextInput::make('nama_employee')
                                    ->label('Nama')
                                    ->belowContent('Input nama aktor secara manual jika tidak ada dalam list'),
                            ])->columnSpanFull(),
                    ])
                    ->columns(2)
                    ->columnSpanFull(),

                Fieldset::make('Periode & Nominal')
                    ->schema([
                        DatePicker::make('tanggal_mulai')
                            ->label('Tanggal Mulai')
                            ->displayFormat('d M Y')
                            ->native(false)
                            ->required(),

                        DatePicker::make('tanggal_selesai')
                            ->label('Tanggal Selesai')
                            ->displayFormat('d M Y')
                            ->native(false)
                            ->required(),

                        TextInput::make('jumlah_honor')
                            ->label('Jumlah Honor')
                            ->moneyInput()
                            ->required(),
                    ])
                    ->columns(3)
                    ->columnSpanFull(),

                Fieldset::make('Keterangan & Bukti')
                    ->schema([
                        Textarea::make('keterangan')
                            ->label('Keterangan')
                            ->rows(3)
                            ->columnSpanFull(),

                        FileUpload::make('bukti')
                            ->label('Bukti')
                            ->directory('honor-bukti')
                            ->disk('public')
                            ->downloadable()
                            ->acceptedFileTypes(['image/*', 'application/pdf'])
                            ->columnSpanFull(),
                    ])
                    ->columnSpanFull(),
            ]);
    }

    public function infolist(Schema $schema): Schema
    {
        return $schema
            ->components([
                Fieldset::make('Informasi Honor')
                    ->schema([
                        TextEntry::make('bulan')
                            ->label('Bulan'),
                        TextEntry::make('kegiatan')
                            ->label('Kegiatan'),
                        TextEntry::make('nama_employee')
                            ->label('Nama Employee'),
                        TextEntry::make('status_approval')
                            ->label('Status')
                            ->badge(),
                    ])
                    ->columns(4)
                    ->columnSpanFull(),

                Fieldset::make('Periode & Nominal')
                    ->schema([
                        TextEntry::make('tanggal_mulai')
                            ->label('Tanggal Mulai')
                            ->date('d M Y'),
                        TextEntry::make('tanggal_selesai')
                            ->label('Tanggal Selesai')
                            ->date('d M Y'),
                        TextEntry::make('jumlah_honor')
                            ->label('Jumlah Honor')
                            ->money('IDR', locale: 'id'),
                    ])
                    ->columns(3)
                    ->columnSpanFull(),

                Fieldset::make('Keterangan & Bukti')
                    ->schema([
                        TextEntry::make('keterangan')
                            ->label('Keterangan')
                            ->placeholder('-')
                            ->columnSpanFull(),
                        TextEntry::make('bukti')
                            ->label('Bukti')
                            ->placeholder('-')
                            ->columnSpanFull(),
                    ])
                    ->columnSpanFull(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn($query) => $query->with('employee'))
            ->groups([
                Group::make('bulan')
                    ->label('Bulan')
                    ->collapsible(),
            ])
            ->defaultGroup('bulan')
            ->columns([
                TextColumn::make('status_approval')
                    ->label('Status')
                    ->badge()
                    ->sortable(),
                TextColumn::make('bulan')
                    ->label('Bulan')
                    ->sortable()
                    ->searchable(),
                TextColumn::make('kegiatan')
                    ->label('Kegiatan')
                    ->searchable(),
                TextColumn::make('nama_employee')
                    ->label('Nama Employee')
                    ->searchable(),
                TextColumn::make('tanggal_mulai')
                    ->label('Tanggal Mulai')
                    ->date('d M Y')
                    ->sortable(),
                TextColumn::make('tanggal_selesai')
                    ->label('Tanggal Selesai')
                    ->date('d M Y')
                    ->sortable(),
                TextColumn::make('jumlah_honor')
                    ->label('Jumlah Honor')
                    ->money('IDR', locale: 'id')
                    ->alignRight()
                    ->sortable(),
            ])
            ->defaultSort('tanggal_mulai', 'asc')
            ->headerActions([
                CreateAction::make(),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make()
                    ->visible(fn($record) => $record->status_approval->isCanEdit()),
                DeleteAction::make()
                    ->visible(fn($record) => $record->status_approval->isCanEdit()),
            ]);
    }
}
