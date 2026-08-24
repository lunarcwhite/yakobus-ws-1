<?php

namespace App\Filament\Resources\RekapHonorPerOrangs\Schemas;

use App\Enums\Bulan;
use App\Models\Employee;
use App\Models\Organization;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class RekapHonorPerOrangForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informasi Rekap Honor')
                    ->schema([
                        Select::make('bulan')
                            ->label('Bulan')
                            ->options(Bulan::getOptions())
                            ->required(),

                        Select::make('id_employee')
                            ->label('Aktor (Employee)')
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
                                    $set('nama', $employee?->nama ? mb_strtoupper($employee->nama, 'UTF-8') : null);
                                }
                            }),

                        TextInput::make('nama')
                            ->label('Nama')
                            ->required()
                            ->dehydrateStateUsing(fn($state) => filled($state) ? mb_strtoupper($state, 'UTF-8') : null),

                        Select::make('id_organization')
                            ->label('Unit (Organization)')
                            ->options(
                                Organization::yangPerluDitampilkan()
                                    ->orderBy('nama_organization')
                                    ->pluck('nama_organization', 'id')
                            )
                            ->searchable()
                            ->preload()
                            ->helperText('Unit organisasi asal/utama (opsional bila honor mencakup lintas unit).'),
                    ])->columns(2),

                Section::make('Nominal & Status')
                    ->schema([
                        TextInput::make('total_honor')
                            ->label('Total Honor')
                            ->moneyInput()
                            ->default(0)
                            ->disabled()
                            ->required(),

                        TextInput::make('dibayarkan')
                            ->label('Dibayarkan')
                            ->moneyInput()
                            ->default(0)
                            ->required(),

                        DatePicker::make('tanggal_dibayarkan')
                            ->label('Tanggal Dibayarkan')
                            ->displayFormat('d M Y')
                            ->native(false),
                        TextEntry::make('status_pembayaran')
                            ->label('Status Pembayaran')
                            ->badge()
                            ->state(function ($record) {
                                if (!$record) return '-';
                                $dibayarkan = (float) $record->dibayarkan;
                                $total = (float) $record->total_honor;

                                if ($dibayarkan <= 0) {
                                    return 'Belum Dibayar';
                                }
                                if ($dibayarkan < $total) {
                                    return 'Dibayar Sebagian';
                                }
                                if ($dibayarkan > $total) {
                                    return 'Kelebihan Bayar';
                                }
                                return 'Lunas';
                            })
                            ->color(fn($state) => match ($state) {
                                'Belum Dibayar' => 'danger',
                                'Dibayar Sebagian' => 'warning',
                                'Kelebihan Bayar' => 'danger',
                                'Lunas' => 'success',
                                default => 'secondary',
                            })
                            ->columnSpanFull(),
                    ])->columns(3),

                Section::make('Keterangan Lainnya')
                    ->schema([
                        Textarea::make('catatan')
                            ->label('Catatan')
                            ->rows(3),
                    ]),
            ]);
    }
}
