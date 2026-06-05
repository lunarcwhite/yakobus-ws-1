<?php

namespace App\Filament\Resources\TanggalPelaksanaanKegiatans\Pages;

use App\Filament\Resources\TanggalPelaksanaanKegiatans\TanggalPelaksanaanKegiatanResource;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Resources\Pages\EditRecord;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use App\Models\Organization;
use App\Models\TanggalPelaksanaanKegiatan;
use App\Utils\Budget\BudgetItemCounter;
use Filament\Schemas\Components\Grid;
use Illuminate\Database\Eloquent\Model;
use App\Traits\HasLoadNestedDataAction;
use Filament\Forms\Components\Repeater\TableColumn;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;


class EditDaftarKebutuhan extends EditRecord
{
    use HasLoadNestedDataAction;
    protected static string $resource = TanggalPelaksanaanKegiatanResource::class;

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
                            'tanggal_mulai_dibutuhkan'
                        ],
                        'children' => [
                            'rincianKebutuhanEvent' => [
                                'item_kebutuhan',
                                'jumlah',
                                'durasi',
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
        return $this->getResource()::getUrl('view', ['record' => $this->getRecord()]) . '?tab=Daftar Kebutuhan';
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Project & Event Info')
                    ->collapsible()
                    ->columnSpanFull()
                    ->schema([
                        TextEntry::make('nama_kegiatan')
                            ->label('Event')
                            ->belowContent(fn($record) => $record->nama_sub_kegiatan ?? null),
                        TextEntry::make('tanggal_pelaksanaan')
                            ->label('Tanggal Pelaksanaan')
                            ->state(function ($record) {
                                if (!$record) {
                                    return '-';
                                }
                                $firstFrekuensi = $record->tanggalFrekuensiPelaksanaanProject()->first();
                                if (!$firstFrekuensi) {
                                    return '-';
                                }
                                $start = \Carbon\Carbon::parse($firstFrekuensi->tanggal_mulai)->translatedFormat('d M Y');
                                $end = \Carbon\Carbon::parse($firstFrekuensi->tanggal_selesai)->translatedFormat('d M Y');

                                return $start === $end ? $start : "{$start} s/d {$end}";
                            })
                            ->icon('heroicon-o-calendar'),
                    ])
                    ->columns(2),
                Repeater::make('kebutuhanEvent')
                    ->relationship('kebutuhanEvent')
                    ->hiddenLabel()
                    ->collapsible()
                    ->collapsed()
                    ->cloneable()
                    ->itemNumbers()
                    ->addActionLabel('Tambah Penyedia')
                    ->itemLabel(fn(array $state): ?string => "Penyedia " . $state['penyedia_kebutuhan'] ?? 'Penyedia')
                    ->schema([
                        Grid::make(2)
                            ->schema([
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
                                                        Organization::yangPerluDitampilkan()->pluck('nama_organization', 'id')->toArray()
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
                                    ),
                                DatePicker::make('tanggal_mulai_dibutuhkan')
                                    ->label('Tanggal Dibutuhkan')
                                    ->displayFormat('d M Y')
                                    ->native(false),
                            ]),

                        Repeater::make('rincianKebutuhanEvent')
                            ->relationship('rincianKebutuhanEvent')
                            ->hiddenLabel()
                            ->collapsible()
                            ->cloneable()
                            ->itemNumbers()
                            ->addActionLabel('Tambah Item')
                            ->table([
                                TableColumn::make('Kebutuhan'),
                                TableColumn::make('Jumlah')
                                    ->width('150px'),
                                TableColumn::make('Durasi dibutuhkan (Hari)')
                                    ->wrapHeader()
                                    ->width('150px'),
                            ])
                            ->schema([
                                Textarea::make('item_kebutuhan')
                                    ->rows(4)
                                    ->label('Kebutuhan')
                                    ->placeholder('Contoh: ATK / Konsumsi')
                                    ->required(),
                                TextInput::make('jumlah')
                                    ->numeric()
                                    ->default(1)
                                    ->minValue(1)
                                    ->label('Jumlah')
                                    ->required(),

                                TextInput::make('durasi')
                                    ->numeric()
                                    ->default(1)
                                    ->minValue(1)
                                    ->label('Durasi dibutuhkan (Hari)')
                                    ->required(),
                            ]),
                    ])
                    ->columnSpanFull(),
            ]);
    }

    protected function afterSave(): void
    {
        $record = $this->getRecord();

        // Gunakan updateOrCreate untuk efisiensi
        $record->linimasaProgramKerja()->where('kegiatan', "Membuat daftar kebutuhan")->update(
            [
                'aktual_selesai' => now(),
                'status' => 1
            ]
        );
    }
}
