<?php

namespace App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\Pages;

use App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\TanggalFrekuensiPelaksanaanProjectResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Hidden;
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

class EditRincianKebutuhanEventFrekuensi extends EditRecord
{
    use HasLoadNestedDataAction;
    protected static string $resource = TanggalFrekuensiPelaksanaanProjectResource::class;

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
                'kebutuhanEvent',
                true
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
            ]);
    }
}
