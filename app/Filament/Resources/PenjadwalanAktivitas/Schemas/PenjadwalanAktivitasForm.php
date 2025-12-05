<?php

namespace App\Filament\Resources\PenjadwalanAktivitas\Schemas;

use App\Models\KategoriPenjadwalanAktivitas;
use Closure;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class PenjadwalanAktivitasForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Kegiatan')->schema([

                    TextInput::make('nama')
                        ->label('Nama Kegiatan')
                        ->placeholder('Contoh: Upacara Bendera')
                        ->required(),
                    Select::make('kategori')
                        ->searchable()
                        ->preload()
                        ->options(function (string $operation) {
                            return collect(KategoriPenjadwalanAktivitas::cases())

                                ->when(
                                    $operation == 'create',
                                    fn ($collection) => $collection->reject(fn ($case) => $case === KategoriPenjadwalanAktivitas::Program)
                                )
                                ->mapWithKeys(fn ($case) => [
                                    $case->value => trim(preg_replace('/(?<!^)([A-Z])/', ' $1', $case->name)),
                                ]);
                        })

                        ->required(),
                    Select::make('aktivitasOrganisasi')
                        ->relationship('organisasi', 'nama_organization')
                        ->label('Unit yang Terlibat')
                        ->placeholder('Pilih unit')
                        ->searchable()
                        ->preload()
                        ->multiple()
                        ->default(function () {
                            $user = auth()->user();

                            return $user?->id_organization ? [$user->id_organization] : [];
                        })
                        ->required(),
                ])->columnSpanFull(),
                Section::make('Waktu')->schema([
                    Group::make()->schema([

                        DatePicker::make('tanggal_mulai')
                            ->label('Tanggal Mulai')
                            ->required()

                            ->live(),

                        DatePicker::make('tanggal_selesai')
                            ->label('Tanggal Selesai')
                            ->required()

                            ->afterOrEqual('tanggal_mulai')
                            ->live(),

                        TimePicker::make('jam_mulai')
                            ->label('Jam Mulai')

                            ->seconds(false)
                            ->live(),

                        TimePicker::make('jam_selesai')
                            ->label('Jam Selesai')

                            ->seconds(false)

                            ->rules([
                                fn (Get $get): Closure => function (string $attribute, $value, Closure $fail) use ($get) {
                                    $tanggalMulai = $get('tanggal_mulai');
                                    $tanggalSelesai = $get('tanggal_selesai');
                                    $jamMulai = $get('jam_mulai');

                                    // Pastikan semua data ada sebelum validasi
                                    if (! $tanggalMulai || ! $tanggalSelesai || ! $jamMulai) {
                                        return;
                                    }

                                    // Logika Utama:
                                    // Jika Tanggalnya SAMA, maka Jam Selesai harus > Jam Mulai
                                    if ($tanggalMulai === $tanggalSelesai) {
                                        // Kita bisa bandingkan string waktu langsung (format H:i)
                                        if ($value <= $jamMulai) {
                                            $fail('Jam selesai harus lebih dari jam mulai jika tanggalnya sama.');
                                        }
                                    }

                                    // Jika tanggal selesai > tanggal mulai, jam berapapun valid
                                    // (Contoh: Mulai 1 Jan 23:00, Selesai 2 Jan 01:00 -> Valid)
                                },
                            ]),
                    ])->columns(2),
                ])->columnSpanFull(),
            ]);
    }
}
