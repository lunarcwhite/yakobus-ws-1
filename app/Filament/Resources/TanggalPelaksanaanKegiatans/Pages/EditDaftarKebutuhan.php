<?php

namespace App\Filament\Resources\TanggalPelaksanaanKegiatans\Pages;

use App\Filament\Resources\TanggalPelaksanaanKegiatans\TanggalPelaksanaanKegiatanResource;
use Filament\Actions\Action;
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
use App\Models\AnggaranProgramKerja;
use App\Models\Organization;
use App\Models\TanggalPelaksanaanKegiatan;
use App\Utils\BudgetItemCounter;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Grid;
use Illuminate\Database\Eloquent\Model;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Enums\TextSize;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use App\Traits\HasLoadNestedDataAction;

class EditDaftarKebutuhan extends EditRecord
{
    use HasLoadNestedDataAction;
    protected static string $resource = TanggalPelaksanaanKegiatanResource::class;

    public function getRecord(): Model
    {
        $record = parent::getRecord();
        $idEvent = $record->id;

        $result = BudgetItemCounter::countByEvent($idEvent, false, true);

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
            $this->getLoadNestedDataAction(
                TanggalPelaksanaanKegiatan::class,
                'nama_kegiatan',
                'id_program_kerja',
                [
                    'kebutuhanEvent' => [
                        'fields' => [
                            'penyedia_kebutuhan',
                        ],
                        'children' => [
                            'rincianKebutuhanEvent' => [
                                'item_kebutuhan',
                                'jumlah',
                                'id_satuan_kuantitas',
                                'id_klasifikasi_kebutuhan',
                                'tanggal_mulai_dibutuhkan',
                                'tanggal_selesai_dibutuhkan',
                            ],
                        ],
                    ],
                ],
                'kebutuhanEvent'
            )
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
                Tabs::make('Tabs')
                    ->tabs([
                        Tab::make('Kebutuhan terkait budget item')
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
                            ]),
                        Tab::make('Kebutuhan tidak terkait budget item')
                            ->schema([
                                Repeater::make('kebutuhanEvent')
                                    ->relationship('kebutuhanEvent')
                                    ->hiddenLabel()
                                    ->collapsible()
                                    ->collapsed()
                                    ->cloneable()
                                    ->itemNumbers()
                                    ->addActionLabel('Tambah Penyedia')
                                    ->itemLabel(fn(array $state): ?string => $state['penyedia_kebutuhan'] ?? 'Penyedia')
                                    ->schema([
                                        Grid::make(2)->schema([
                                            TextInput::make('penyedia_kebutuhan')
                                                ->label('Nama Penyedia')
                                                ->placeholder('Contoh: PT ABC / Sarpras')
                                                ->required()
                                                ->live(onBlur: true)
                                                ->suffixAction(
                                                    Action::make('pickOrganization')
                                                        ->icon('heroicon-o-building-office-2')
                                                        ->tooltip('Ambil dari unit organisasi')
                                                        ->modalHeading('Pilih Unit Organisasi')
                                                        ->modalSubmitActionLabel('Gunakan')
                                                        ->modalWidth('lg')
                                                        ->schema([
                                                            Select::make('id_unit')
                                                                ->label('Unit')
                                                                ->options(
                                                                    Organization::pluck('nama_organization', 'id')->toArray()
                                                                )
                                                                ->searchable()
                                                                ->preload(),
                                                        ])
                                                        ->action(function (array $data, Set $set) {
                                                            $unit = Organization::find($data['id_unit']);
                                                            if ($unit) {
                                                                $set('penyedia_kebutuhan', $unit->nama_organization);
                                                            }
                                                        })
                                                )
                                                ->columnSpanFull(),
                                        ]),

                                        Repeater::make('rincianKebutuhanEvent')
                                            ->relationship('rincianKebutuhanEvent')
                                            ->hiddenLabel()
                                            ->collapsible()
                                            ->cloneable()
                                            ->itemNumbers()
                                            ->addActionLabel('Tambah Item')
                                            ->itemLabel(fn(array $state): ?string => $state['item_kebutuhan'] ?? 'Item')
                                            ->schema([

                                                Grid::make(12)->schema([

                                                    TextInput::make('item_kebutuhan')
                                                        ->label('Nama Item')
                                                        ->placeholder('Contoh: ATK / Konsumsi')
                                                        ->required()
                                                        ->live(onBlur: true)
                                                        ->columnSpan(6),

                                                    Select::make('id_klasifikasi_kebutuhan')
                                                        ->label('Klasifikasi')
                                                        ->relationship(
                                                            'klasifikasiKebutuhan',
                                                            'klasifikasi_kebutuhan'
                                                        )
                                                        ->createOptionForm([
                                                            TextInput::make('klasifikasi_kebutuhan')
                                                                ->label('Nama Klasifikasi')
                                                                ->required(),
                                                        ])
                                                        ->preload()
                                                        ->native(false)
                                                        ->columnSpan(6),

                                                    TextInput::make('jumlah')
                                                        ->label('Jumlah')
                                                        ->numeric()
                                                        ->default(1)
                                                        ->minValue(1)
                                                        ->columnSpan(3),

                                                    Select::make('id_satuan_kuantitas')
                                                        ->label('Satuan')
                                                        ->relationship('satuanKuantitas', 'satuan_kuantitas')
                                                        ->createOptionForm([
                                                            TextInput::make('satuan_kuantitas')
                                                                ->label('Nama Satuan')
                                                                ->required(),
                                                        ])
                                                        ->preload()
                                                        ->native(false)
                                                        ->columnSpan(3),

                                                    DatePicker::make('tanggal_mulai_dibutuhkan')
                                                        ->label('Mulai Dibutuhkan')
                                                        ->displayFormat('d M Y')
                                                        ->native(false)
                                                        ->live()
                                                        ->afterStateUpdated(function (Get $get, Set $set, $state) {
                                                            if (empty($get('tanggal_selesai_dibutuhkan'))) {
                                                                $set('tanggal_selesai_dibutuhkan', $state);
                                                            }
                                                        })
                                                        ->columnSpan(3),

                                                    DatePicker::make('tanggal_selesai_dibutuhkan')
                                                        ->label('Selesai Dibutuhkan')
                                                        ->displayFormat('d M Y')
                                                        ->native(false)
                                                        ->columnSpan(3),
                                                ]),
                                            ]),
                                    ])
                                    ->columnSpanFull(),
                            ]),
                    ])
                    ->columnSpanFull()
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
                    Hidden::make('id'),
                    Section::make()
                        ->heading("Klik untuk membuat kebutuhan Budget")
                        ->collapsible()
                        ->collapsed()
                        ->columnSpanFull()
                        ->columns(7)
                        ->schema([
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

                            Section::make('Kebutuhan Budget Item')
                                ->collapsible()
                                ->collapsed()
                                ->description('Tambahkan rincian kebutuhan budget secara terstruktur.')
                                ->schema([
                                    Repeater::make('kebutuhanAnggaran')
                                        ->hiddenLabel()
                                        ->collapsible()
                                        ->cloneable()
                                        ->itemNumbers()
                                        ->addActionLabel('Tambah Penyedia')
                                        ->itemLabel(fn(array $state): ?string => $state['penyedia_kebutuhan'] ?? 'Penyedia')
                                        ->schema([
                                            Grid::make(2)->schema([
                                                TextInput::make('penyedia_kebutuhan')
                                                    ->label('Nama Penyedia')
                                                    ->placeholder('Contoh: PT ABC / Sarpras')
                                                    ->required()
                                                    ->live(onBlur: true)
                                                    ->suffixAction(
                                                        Action::make('pickOrganization')
                                                            ->icon('heroicon-o-building-office-2')
                                                            ->tooltip('Ambil dari unit organisasi')
                                                            ->modalHeading('Pilih Unit Organisasi')
                                                            ->modalSubmitActionLabel('Gunakan')
                                                            ->modalWidth('lg')
                                                            ->schema([
                                                                Select::make('id_unit')
                                                                    ->label('Unit')
                                                                    ->options(
                                                                        Organization::pluck('nama_organization', 'id')->toArray()
                                                                    )
                                                                    ->searchable()
                                                                    ->preload(),
                                                            ])
                                                            ->action(function (array $data, Set $set) {
                                                                $unit = Organization::find($data['id_unit']);
                                                                if ($unit) {
                                                                    $set('penyedia_kebutuhan', $unit->nama_organization);
                                                                }
                                                            })
                                                    )
                                                    ->columnSpanFull(),
                                            ]),

                                            Repeater::make('rincianKebutuhanAnggaran')
                                                ->hiddenLabel()
                                                ->collapsible()
                                                ->cloneable()
                                                ->itemNumbers()
                                                ->addActionLabel('Tambah Item')
                                                ->itemLabel(fn(array $state): ?string => $state['item_kebutuhan'] ?? 'Item')
                                                ->schema([

                                                    Grid::make(12)->schema([

                                                        TextInput::make('item_kebutuhan')
                                                            ->label('Nama Item')
                                                            ->placeholder('Contoh: ATK / Konsumsi')
                                                            ->required()
                                                            ->live(onBlur: true)
                                                            ->columnSpan(6),

                                                        Select::make('id_klasifikasi_kebutuhan')
                                                            ->label('Klasifikasi')
                                                            ->relationship(
                                                                'anggaranProgramKerja.kebutuhanAnggaran.rincianKebutuhanAnggaran.klasifikasiKebutuhan',
                                                                'klasifikasi_kebutuhan'
                                                            )
                                                            ->createOptionForm([
                                                                TextInput::make('klasifikasi_kebutuhan')
                                                                    ->label('Nama Klasifikasi')
                                                                    ->required(),
                                                            ])
                                                            ->preload()
                                                            ->native(false)
                                                            ->columnSpan(6),

                                                        TextInput::make('jumlah')
                                                            ->label('Jumlah')
                                                            ->numeric()
                                                            ->default(1)
                                                            ->minValue(1)
                                                            ->columnSpan(3),

                                                        Select::make('id_satuan_kuantitas')
                                                            ->label('Satuan')
                                                            ->relationship('anggaranProgramKerja.satuanKuantitas', 'satuan_kuantitas')
                                                            ->createOptionForm([
                                                                TextInput::make('satuan_kuantitas')
                                                                    ->label('Nama Satuan')
                                                                    ->required(),
                                                            ])
                                                            ->preload()
                                                            ->native(false)
                                                            ->columnSpan(3),

                                                        DatePicker::make('tanggal_mulai_dibutuhkan')
                                                            ->label('Mulai Dibutuhkan')
                                                            ->displayFormat('d M Y')
                                                            ->native(false)
                                                            ->live()
                                                            ->afterStateUpdated(function (Get $get, Set $set, $state) {
                                                                if (empty($get('tanggal_selesai_dibutuhkan'))) {
                                                                    $set('tanggal_selesai_dibutuhkan', $state);
                                                                }
                                                            })
                                                            ->columnSpan(3),

                                                        DatePicker::make('tanggal_selesai_dibutuhkan')
                                                            ->label('Selesai Dibutuhkan')
                                                            ->displayFormat('d M Y')
                                                            ->native(false)
                                                            ->columnSpan(3),
                                                    ]),
                                                ]),
                                        ])
                                        ->columnSpanFull(),
                                ])
                                ->columnSpanFull()
                                ->footerActions([
                                    fn(string $operation): Action => Action::make('save')
                                        ->label('Simpan Perubahan')
                                        ->icon('heroicon-o-check')
                                        ->color('primary')
                                        ->action(function (Get $get) {

                                            $dataKebutuhan = $get('kebutuhanAnggaran') ?? [];

                                            $idAnggaran = $get('id');
                                            $record = AnggaranProgramKerja::find($idAnggaran);

                                            if ($record) {
                                                // Hapus data lama hanya jika data form tidak kosong
                                                if (!empty($dataKebutuhan)) {
                                                    $record->kebutuhanAnggaran()->delete();

                                                    foreach ($dataKebutuhan as $kebutuhan) {
                                                        $kebutuhanBaru = $record->kebutuhanAnggaran()->create($kebutuhan);

                                                        // FIX: Amankan jika rincian belum diisi user
                                                        $rincianList = $kebutuhan['rincianKebutuhanAnggaran'] ?? [];

                                                        foreach ($rincianList as $rincian) {
                                                            $kebutuhanBaru->rincianKebutuhanAnggaran()->create($rincian);
                                                        }
                                                    }
                                                }
                                            }

                                            Notification::make()
                                                ->title('Kebutuhan budget berhasil disimpan')
                                                ->body('Perubahan kebutuhan budget telah disimpan secara manual.')
                                                ->success()
                                                ->send();
                                        })
                                        ->visible($operation === 'edit'),
                                ])
                        ]),

                ]),
        ];
    }

    protected function afterSave(): void
    {
        $record = $this->getRecord();

        // Pastikan employee tersedia untuk menghindari error 500
        $employeeId = auth()->user()?->employee?->id;

        if (!$employeeId) {
            // Logika tambahan jika employee tidak ditemukan, misal: return;
            return;
        }

        $minTanggal = $record->kebutuhanEvent()->min('created_at');
        $maxTanggal = $record->kebutuhanEvent()->max('updated_at');

        // Gunakan updateOrCreate untuk efisiensi
        $record->linimasaProgramKerja()->updateOrCreate(
            // Kriteria pencarian data (unik)
            ['kegiatan' => "Membuat daftar kebutuhan"],

            // Data yang diinsert (jika baru) atau diupdate (jika ada)
            [
                'id_aktivitas_kunci' => null,
                'id_employee' => $employeeId,
                'rencana_mulai' => $minTanggal,
                'rencana_selesai' => $maxTanggal,
                'output' => "Daftar kebutuhan event",
                'aktual_selesai' => $maxTanggal,
                'url_file' => null,
                'status' => true,
                'input_phase' => 'Planning'
            ]
        );
    }
}
