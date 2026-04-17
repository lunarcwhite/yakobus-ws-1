<?php

namespace App\Filament\Resources\TanggalPelaksanaanKegiatans\Pages;

use App\Filament\Helpers\DisplayBudgetWithJustifyContentHelper;
use App\Filament\Resources\TanggalPelaksanaanKegiatans\TanggalPelaksanaanKegiatanResource;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Hidden;
use Filament\Resources\Pages\EditRecord;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Schemas\Components\Group;
use App\Models\AnggaranProgramKerja;
use App\Models\Organization;
use App\Utils\BudgetItemCounter;
use Filament\Forms\Components\Repeater\TableColumn;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Components\Grid;
use Illuminate\Database\Eloquent\Model;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Enums\TextSize;

class EditDaftarKebutuhan extends EditRecord
{
    protected static string $resource = TanggalPelaksanaanKegiatanResource::class;

    public function getRecord(): Model
    {
        $record = parent::getRecord();
        $idEvent = $record->id;

        $result = BudgetItemCounter::countByEvent($idEvent);

        $record->budget = $result;

        $record->syncOriginal();

        return $record;
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('back')
                ->label('Kembali')
                ->color('gray')
                ->icon('heroicon-m-arrow-left')
                ->url(function () {
                    $previousUrl = url()->previous();

                    if ($previousUrl === url()->current() || $previousUrl === route('filament.admin.auth.login')) {
                        return static::getResource()::getUrl('index');
                    }

                    return $previousUrl;
                }),
        ];
    }

    protected function getRedirectUrl(): string
    {
        return $this->previousUrl ?? $this->getResource()::getUrl('view', ['record' => $this->getRecord()]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Kebutuhan terkait budget item')
                    ->collapsible()
                    ->schema([
                        TextEntry::make('budget.total_budget') // 1. Targetkan langsung ke key spesifik
                            ->label('Total budget event')
                            ->weight('bold')
                            ->default('Rp 0')
                            ->color('primary'),
                        RepeatableEntry::make('budget.kategoriGroupedDetail')
                            ->hiddenLabel()
                            ->schema([
                                Section::make()
                                    ->collapsible()
                                    ->collapsed()
                                    ->heading(function ($state) {
                                        if ($state) {
                                            return $state['nama_kategori'] . " (Klik untuk menambahkan kebutuhan budget)";
                                        } else {
                                            return null;
                                        }
                                    })
                                    ->schema([
                                        ...static::getBudgetTableSchema(),
                                    ])
                            ])
                            ->contained(false),
                    ])
                    ->columnSpanFull(),
                Section::make('Kebutuhan tidak terkait budget item')
                    ->description('Silakan tambahkan dan lengkapi rincian kebutuhan event.')
                    ->schema([
                        Hidden::make('id'),

                        Repeater::make('daftarKebutuhan')
                            ->relationship('daftarKebutuhan')
                            ->hiddenLabel()
                            ->reorderable(true) // Diaktifkan agar user bisa menyusun prioritas (opsional)
                            ->collapsible() // ✨ UI/UX: Memungkinkan form dilipat setelah diisi
                            ->cloneable()
                            ->itemNumbers()
                            // ✨ UI/UX: Label dinamis yang lebih rapi saat dilipat
                            ->itemLabel(fn(array $state): ?string => $state['kebutuhan'] ?? 'Kebutuhan Baru')
                            ->addActionLabel('Tambahkan Kebutuhan')
                            ->schema([

                                // BARIS 1: Informasi Utama Kebutuhan (Grid 2 Kolom)
                                Grid::make(2)
                                    ->schema([
                                        TextInput::make('kebutuhan')
                                            ->label('Nama Kebutuhan')
                                            ->required()
                                            ->live(onBlur: true)
                                            ->columnSpan(2), // Memanjang penuh

                                        Select::make('id_anggaran_program_kerja')
                                            ->label('Budget Item')
                                            ->options(function (Get $get) {
                                                $idEvent = $get('../../id');
                                                if (! $idEvent) return [];
                                                return AnggaranProgramKerja::with('itemAnggaran')
                                                    ->where('id_tanggal_pelaksanaan_kegiatan', $idEvent)
                                                    ->get()
                                                    ->pluck('itemAnggaran.nama_item_anggaran', 'id');
                                            })
                                            ->native(false),

                                        Select::make('id_klasifikasi_kebutuhan')
                                            ->label('Klasifikasi')
                                            ->relationship('klasifikasiKebutuhan', 'klasifikasi_kebutuhan')
                                            ->createOptionForm([
                                                TextInput::make('klasifikasi_kebutuhan')->required(),
                                            ])
                                            ->preload()
                                            ->native(false),
                                    ]),

                                // BARIS 2: Kuantitas & Jadwal (Grid 4 Kolom)
                                Grid::make(4)
                                    ->schema([
                                        TextInput::make('jumlah')
                                            ->label('Jml')
                                            ->numeric()
                                            ->default(1)
                                            ->columnSpan(1), // 1/4 lebar

                                        Select::make('id_satuan_kuantitas')
                                            ->label('Satuan')
                                            ->relationship('satuanKuantitas', 'satuan_kuantitas')
                                            ->createOptionForm([
                                                TextInput::make('satuan_kuantitas')->required(),
                                            ])
                                            ->native(false)
                                            ->columnSpan(1), // 1/4 lebar

                                        DatePicker::make('tanggal_mulai_dibutuhkan')
                                            ->label('Mulai dibutuhkan')
                                            ->displayFormat('d M Y')
                                            ->native(false)
                                            ->live(true)
                                            ->afterStateUpdated(function (Get $get, Set $set, $state) {
                                                if (empty($get('tanggal_selesai_dibutuhkan'))) {
                                                    $set('tanggal_selesai_dibutuhkan', $state);
                                                }
                                            })
                                            ->columnSpan(1), // 1/4 lebar

                                        DatePicker::make('tanggal_selesai_dibutuhkan')
                                            ->label('Selesai dibutuhkan')
                                            ->displayFormat('d M Y')
                                            ->native(false)
                                            ->columnSpan(1), // 1/4 lebar
                                    ]),

                                // BARIS 3: Detail Tambahan (Bisa disembunyikan dalam section jika mau, tapi ini dibuat Grid rapi)
                                Fieldset::make('Informasi Tambahan')
                                    ->schema([
                                        Select::make('id_penyedia_kebutuhan')
                                            ->label('Penyedia')
                                            ->relationship('penyediaKebutuhan', 'penyedia_kebutuhan')
                                            ->createOptionForm([
                                                TextInput::make('penyedia_kebutuhan')->required(),
                                            ])
                                            ->preload()
                                            ->native(false),

                                        Select::make('kategori')
                                            ->label('Kategori')
                                            ->options([
                                                'Kebutuhan umum' => 'Kebutuhan umum',
                                                'Kebutuhan khusus' => 'Kebutuhan khusus',
                                            ])
                                            ->native(false),

                                        TextInput::make('aktivitas'),
                                        TextInput::make('kelompok'),

                                        TextInput::make('keterangan')
                                            ->columnSpanFull(), // Text panjang diletakkan di bawah sendiri
                                    ])
                                    ->columns(2), // Fieldset dibagi 2 kolom

                            ])
                            ->columnSpanFull(),
                    ])
                    ->columnSpanFull(),
            ]);
    }

    private static function getBudgetTableSchema(): array
    {
        return [
            RepeatableEntry::make('items')
                ->hiddenLabel()
                ->schema([
                    TextEntry::make('nama_item_anggaran')
                        ->label('Budget item')
                        ->wrap()
                        ->placeholder('-')
                        ->size(TextSize::Large)
                        ->weight(FontWeight::Bold)
                        ->color('info'),
                    Section::make()
                        ->heading("Klik untuk membuat kebutuhan Budget")
                        ->collapsible()
                        ->collapsed()
                        ->columnSpanFull()
                        ->columns(7)
                        ->schema([
                            // TextEntry::make('id'),

                            TextEntry::make('harga_satuan')
                                ->label('Rate')
                                ->html()
                                ->placeholder('-'),
                            TextEntry::make('sumber_dana')
                                ->label('Sumber dana')
                                ->wrap()
                                ->placeholder('-'),
                            TextEntry::make('keterangan')
                                ->label('Keterangan')
                                ->placeholder('-'),

                            TextEntry::make('qty')->label('Q1')
                                ->numeric()
                                ->placeholder('-'),

                            TextEntry::make('freq')->label('Q2')
                                ->numeric()
                                ->placeholder('-'),

                            TextEntry::make('vol')->label('Q3')
                                ->numeric()
                                ->placeholder('-'),

                            TextEntry::make('total_budget_line')
                                ->label('Total')
                                ->money('IDR', locale: 'id')
                                ->placeholder('-'),

                            Section::make('Kebutuhan terkait budget item')
                                ->collapsible()
                                ->collapsed()
                                ->description('Silakan tambahkan dan lengkapi rincian kebutuhan budget item.')
                                ->schema([
                                    Repeater::make('kebutuhanAnggaran')
                                        ->hiddenLabel()
                                        ->collapsible()
                                        ->cloneable()
                                        ->itemNumbers()
                                        ->itemLabel(fn(array $state): ?string => $state['penyedia_kebutuhan'] ?? 'Penyedia kebutuhan')
                                        ->addActionLabel('Tambah kebutuhan')
                                        ->schema([
                                            TextInput::make('penyedia_kebutuhan')
                                                ->label('Penyedia kebutuhan')
                                                ->required()
                                                ->live(onBlur: true)
                                                ->suffixAction(
                                                    Action::make('pickOrganization')
                                                        ->icon('heroicon-o-building-office-2')
                                                        ->tooltip('Pilih unit')
                                                        ->modalHeading('Pilih unit')
                                                        ->modalSubmitActionLabel('Pilih')
                                                        ->modalWidth('lg')
                                                        ->schema([
                                                            Select::make('id_unit')
                                                                ->label('Pilih unit')
                                                                ->options(
                                                                    Organization::pluck('nama_organization', 'id')->toArray()
                                                                )
                                                                ->preload(),
                                                        ])
                                                        ->action(function (array $data, Set $set) {
                                                            $unit = Organization::find($data['id_unit']);
                                                            if ($unit) {
                                                                $set('penyedia_kebutuhan', $unit->nama_organization);
                                                            }
                                                        })
                                                ),
                                            Repeater::make('rincianKebutuhanAnggaran')
                                                ->hiddenLabel()
                                                ->collapsible()
                                                ->cloneable()
                                                ->itemNumbers()
                                                ->itemLabel(fn(array $state): ?string => $state['item_kebutuhan'] ?? 'Kebutuhan')
                                                ->addActionLabel('Tambah kebutuhan')
                                                ->schema([
                                                    TextInput::make('item_kebutuhan')
                                                        ->label('Penyedia kebutuhan')
                                                        ->required()
                                                        ->live(onBlur: true)
                                                        ->columnSpan(2),

                                                    Select::make('id_klasifikasi_kebutuhan')
                                                        ->label('Klasifikasi')
                                                        ->relationship('anggaranProgramKerja.kebutuhanAnggaran.rincianKebutuhanAnggaran.klasifikasiKebutuhan', 'klasifikasi_kebutuhan')
                                                        ->createOptionForm([
                                                            TextInput::make('klasifikasi_kebutuhan')->required(),
                                                        ])
                                                        ->preload()
                                                        ->native(false),
                                                    TextInput::make('jumlah')
                                                        ->label('Jml')
                                                        ->numeric()
                                                        ->default(1)
                                                        ->columnSpan(1), // 1/4 lebar

                                                    Select::make('id_satuan_kuantitas')
                                                        ->label('Satuan')
                                                        ->relationship('anggaranProgramKerja.satuanKuantitas', 'satuan_kuantitas')
                                                        ->createOptionForm([
                                                            TextInput::make('satuan_kuantitas')->required(),
                                                        ])
                                                        ->native(false)
                                                        ->columnSpan(1), // 1/4 lebar

                                                    DatePicker::make('tanggal_mulai_dibutuhkan')
                                                        ->label('Tanggal mulai dibutuhkan')
                                                        ->displayFormat('d M Y')
                                                        ->native(false)
                                                        ->live(true)
                                                        ->afterStateUpdated(function (Get $get, Set $set, $state) {
                                                            if (empty($get('tanggal_selesai_dibutuhkan'))) {
                                                                $set('tanggal_selesai_dibutuhkan', $state);
                                                            }
                                                        })
                                                        ->columnSpan(1), // 1/4 lebar

                                                    DatePicker::make('tanggal_selesai_dibutuhkan')
                                                        ->label('Tanggal selesai dibutuhkan')
                                                        ->displayFormat('d M Y')
                                                        ->native(false)
                                                        ->columnSpan(1), // 1/4 lebar
                                                ]),
                                        ])
                                        ->columnSpanFull(),
                                ])
                                ->columnSpanFull()
                                ->footerActions([
                                    fn(string $operation): Action => Action::make('save')
                                        ->action(function (Section $component, EditRecord $livewire) {
                                            $livewire->saveFormComponentOnly($component);

                                            Notification::make()
                                                ->title('Rate limiting saved')
                                                ->body('The rate limiting settings have been saved successfully.')
                                                ->success()
                                                ->send();
                                        })
                                        ->visible($operation === 'edit'),
                                ])
                        ]),

                ]),
        ];
    }
}
