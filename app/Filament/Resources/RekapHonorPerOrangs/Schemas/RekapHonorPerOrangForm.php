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
                            ->required(),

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
                            ->state(fn($record) => $record?->status_pembayaran ?? '-')
                            ->color(fn($record) => $record?->status_pembayaran_color ?? 'secondary')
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
