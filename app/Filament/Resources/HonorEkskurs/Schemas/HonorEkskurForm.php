<?php

namespace App\Filament\Resources\HonorEkskurs\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Repeater\TableColumn;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;

class HonorEkskurForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Detail Honor')->schema([
                    Group::make()->schema([
                        Select::make('bulan')
                            ->label('Bulan')
                            ->options([
                                'Januari' => 'Januari',
                                'Februari' => 'Februari',
                                'Maret' => 'Maret',
                                'April' => 'April',
                                'Mei' => 'Mei',
                                'Juni' => 'Juni',
                                'Juli' => 'Juli',
                                'Agustus' => 'Agustus',
                                'September' => 'September',
                                'Oktober' => 'Oktober',
                                'November' => 'November',
                                'Desember' => 'Desember',
                            ])
                            ->native(false)
                            ->required(),
                        Select::make('id_program_kerja')
                            ->label('Program Kerja')
                            ->relationship(
                                name: 'programKerja',
                                titleAttribute: 'nama_program_kerja',
                                modifyQueryUsing: fn (Builder $query) => $query->whereHas('prokerIsEkskur')
                            )
                            ->searchable()
                            ->preload()
                            ->required(),
                        Select::make('id_employee')
                            ->relationship('employee', 'nama')
                            ->searchable()
                            ->label('Guru / Aktor Pendukung')
                            ->preload()
                            ->required(),
                    ])->columns(3)->columnSpanFull(),

                    TextInput::make('ekstrakurikuler')
                        ->live(debounce: 400)
                        ->required()
                        ->afterStateUpdated(function (Get $get, Set $set, ?string $state) {
                            // LOGIC: Jika 'pramuka', set fee 100.000
                            if ($state && str_contains(strtolower($state), 'pramuka')) {
                                $set('fee', 100000);
                            }
                            self::calculateTotals($get, $set);
                        }),

                    TextInput::make('fee')
                        ->label('Fee Bersih per Pertemuan')
                        ->prefix('Rp')
                        ->numeric()
                        ->default(0)
                        ->live(debounce: 400)
                        // LOGIC: Readonly jika ekskul == pramuka
                        ->readOnly(fn (Get $get) => str_contains(strtolower($get('ekstrakurikuler') ?? ''), 'pramuka'))
                        ->afterStateUpdated(fn (Get $get, Set $set) => self::calculateTotals($get, $set)),

                ])
                    ->columns(2)
                    ->columnSpanFull(),

                Section::make('Pertemuan')->schema([

                    Repeater::make('pertemuanHonor')
                        ->label('Daftar Pertemuan')
                        ->hiddenLabel()
                        ->relationship()
                        ->table([

                            TableColumn::make('No')
                                ->width('60px')
                                ->alignment('center'),

                            TableColumn::make('Tanggal Pertemuan')
                                ->markAsRequired(),
                        ])
                        ->compact()
                        ->schema([

                            Placeholder::make('index')
                                ->hiddenLabel()
                                ->content(function ($component) {

                                     $repeater = $component->getContainer()->getParentComponent();

                                     $keys = array_keys($repeater->getState() ?? []);

                                     $currentKey = $component->getContainer()->getKey();

                                     // cut form.pertemuanHonor. from $currentKey
                                     $currentKey = str_replace('form.pertemuanHonor.', '', $currentKey);

                                     $index = array_search($currentKey, $keys);

                                     return $index !== false ? $index + 1 : 1;
                                })

                                ->extraAttributes(['class' => 'text-center flex justify-center']),

                            DatePicker::make('tanggal_pertemuan')
                                ->hiddenLabel()
                                ->placeholder('Pilih Tanggal')
                                ->required(),
                        ])
                        ->live()
                        ->afterStateUpdated(fn (Get $get, Set $set) => self::calculateTotals($get, $set))
                        ->columnSpanFull()
                        ->defaultItems(1),
                ])->columnSpanFull(),

                Section::make('Kalkulasi Total')
                    ->schema([
                        Toggle::make('transport')
                            ->label('Ada Uang Transport?')
                            ->live()
                            ->afterStateUpdated(fn (Get $get, Set $set) => self::calculateTotals($get, $set)),

                        Group::make()->schema([
                            TextInput::make('total_pertemuan_display')
                                ->label('Total Pertemuan')
                                ->disabled()
                                ->dehydrated(false)
                                // ADD THIS: Calculate on load
                                ->formatStateUsing(function ($record) {
                                    if (! $record) {
                                        return 0;
                                    } // Handle 'Create' view

                                    return $record->pertemuanHonor()->count();
                                }),

                            TextInput::make('total_transport_display')
                                ->label('Total Uang Transport')
                                ->prefix('Rp')
                                ->disabled()
                                ->dehydrated(false)
                                // ADD THIS: Calculate on load
                                ->formatStateUsing(function ($record) {
                                     if (! $record) {
                                         return 0;
                                     }

                                     $count = $record->pertemuanHonor()->count();
                                     $transportRate = 60000;

                                     // Check the saved boolean in DB
                                     $total = $record->transport ? ($count * $transportRate) : 0;

                                     return number_format($total, 0, ',', '.');
                                }),

                            TextInput::make('grand_total_display')
                                ->label('TOTAL DITERIMA')
                                ->prefix('Rp')
                                ->extraInputAttributes(['style' => 'font-weight: bold; color: green;'])
                                ->disabled()
                                ->dehydrated(false)

                                ->formatStateUsing(function ($record) {
                                     if (! $record) {
                                         return 0;
                                     }

                                     $count = $record->pertemuanHonor()->count();
                                     $transportRate = 60000;
                                     $transportTotal = $record->transport ? ($count * $transportRate) : 0;

                                     // Assuming 'fee' is saved in the DB
                                     $feeTotal = $count * $record->fee;

                                     return number_format($feeTotal + $transportTotal, 0, ',', '.');
                                }),
                        ])->columns(3),

                        Textarea::make('catatan')
                            ->rows(3)
                            ->columnSpanFull(),
                    ])
                    ->columnSpanFull(),
            ]);
    }

    public static function calculateTotals(Get $get, Set $set): void
    {
        $feePatokan = (int) $get('fee');

        $transportActive = (bool) $get('transport');

        $pertemuanItems = $get('pertemuanHonor');
        $jumlahPertemuan = is_array($pertemuanItems) ? count($pertemuanItems) : 0;

        $transportRate = 60000;
        $totalTransport = $transportActive ? ($jumlahPertemuan * $transportRate) : 0;

        $totalFeeBersih = $feePatokan * $jumlahPertemuan;

        $grandTotal = $totalFeeBersih + $totalTransport;

        $set('total_pertemuan_display', $jumlahPertemuan);
        $set('total_transport_display', number_format($totalTransport, 0, ',', '.'));
        $set('grand_total_display', number_format($grandTotal, 0, ',', '.'));
    }
}
