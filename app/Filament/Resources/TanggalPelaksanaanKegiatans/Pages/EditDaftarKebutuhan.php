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
use App\Utils\BudgetItemCounter;
use Filament\Schemas\Components\Grid;
use Illuminate\Database\Eloquent\Model;
use App\Traits\HasLoadNestedDataAction;
use Filament\Forms\Components\Repeater\TableColumn;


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
                                TableColumn::make('Jumlah'),
                                TableColumn::make('Kebutuhan'),
                                TableColumn::make('Durasi dibutuhkan (Hari)')
                            ])
                            ->schema([
                                TextInput::make('jumlah')
                                    ->numeric()
                                    ->default(1)
                                    ->minValue(1)
                                    ->label('Jumlah')
                                    ->required(),

                                Textarea::make('item_kebutuhan')
                                    ->rows(4)
                                    ->label('Kebutuhan')
                                    ->placeholder('Contoh: ATK / Konsumsi')
                                    ->required(),
                                TextInput::make('jumlah')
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
