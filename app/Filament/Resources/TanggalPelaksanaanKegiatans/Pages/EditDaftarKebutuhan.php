<?php

namespace App\Filament\Resources\TanggalPelaksanaanKegiatans\Pages;

use App\Filament\Resources\TanggalPelaksanaanKegiatans\TanggalPelaksanaanKegiatanResource;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Pages\EditRecord;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Schemas\Components\Group;
use App\Models\AnggaranProgramKerja;


class EditDaftarKebutuhan extends EditRecord
{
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
                Section::make('Daftar kebutuhan')
                    ->schema([
                        Repeater::make('daftarKebutuhan')
                            ->relationship('daftarKebutuhan')
                            ->hiddenLabel()
                            ->reorderable(false)
                            ->addActionLabel('Tambah kebutuhan')
                            ->schema([
                                Group::make()
                                    ->schema([
                                        Select::make('id_anggaran_program_kerja')
                                            ->label('Bugdet item')
                                            ->options(function ($record) {
                                                AnggaranProgramKerja::where('id_tanggal_pelaksanaan_kegiatan', $record->id)->pluck('id', 'id_item_anggaran');
                                            })
                                            ->native(false),
                                    ]),
                                TextInput::make('kebutuhan')
                                    ->live(),
                                TextInput::make('jumlah')
                                    ->numeric(),
                                Select::make('id_satuan_kuantitas')
                                    ->label('Satuan')
                                    ->relationship('satuanKuantitas', 'satuan_kuantitas')
                                    ->createOptionForm([
                                        TextInput::make('satuan_kuantitas')
                                            ->label('Satuan')
                                            ->required(),
                                    ])
                                    ->native(false),
                                TextInput::make('keterangan'),
                                Select::make('id_penyedia_kebutuhan')
                                    ->label('Penyedia kebutuhan')
                                    ->relationship('penyediaKebutuhan', 'penyedia_kebutuhan')
                                    ->createOptionForm([
                                        TextInput::make('penyedia_kebutuhan')
                                            ->label('Penyedia kebutuhan')
                                            ->required(),
                                    ])
                                    ->native(false),
                                Select::make('id_klasifikasi_kebutuhan')
                                    ->label('Klasifikasi kebutuhan')
                                    ->relationship('klasifikasiKebutuhan', 'klasifikasi_kebutuhan')
                                    ->createOptionForm([
                                        TextInput::make('klasifikasi_kebutuhan')
                                            ->label('Klasifikasi kebutuhan')
                                            ->required(),
                                    ])
                                    ->native(false),
                                DatePicker::make('tanggal_mulai_dibutuhkan')
                                    ->afterStateUpdated(function (Get $get, Set $set, $state) {
                                        if (empty($get('tanggal_selesai_dibutuhkan'))) {
                                            $set('tanggal_selesai_dibutuhkan', $state);
                                        }
                                    })
                                    ->live(true)
                                    ->displayFormat('d M Y')
                                    ->native(false),
                                DatePicker::make('tanggal_selesai_dibutuhkan')
                                    ->displayFormat('d M Y')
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
                            ])
                            ->columns(4)
                            ->itemNumbers()
                            ->itemLabel(fn(array $state): ?string => $state['kebutuhan'] . ' - Kebutuhan ke ' ?? 'Kebutuhan ke - ')
                            ->columnSpanFull()
                            ->cloneable(),
                    ])
                    ->columnSpanFull(),
            ]);
    }
}
