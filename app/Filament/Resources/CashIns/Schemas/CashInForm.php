<?php

namespace App\Filament\Resources\CashIns\Schemas;

use App\Enums\JenisPengembalian;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\RawJs;

class CashInForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informasi Cash In / Pengembalian')
                    ->schema([
                        Select::make('id_tanggal_frekuensi_pelaksanaan_project')
                            ->label('Tanggal Pelaksanaan Project')
                            ->relationship('tanggalFrekuensiPelaksanaanProject', 'nama_sub_kegiatan')
                            ->getOptionLabelFromRecordUsing(fn ($record) => "{$record->nama_sub_kegiatan} (" . (\Carbon\Carbon::parse($record->tanggal_mulai)->format('d M Y')) . ")")
                            ->searchable()
                            ->preload()
                            ->required(),
                        TextInput::make('jumlah_yang_dikembalikan')
                            ->label('Jumlah Yang Dikembalikan')
                            ->prefix('Rp ')
                            ->mask(RawJs::make('$money($input)'))
                            ->stripCharacters(',')
                            ->numeric()
                            ->required(),
                        Select::make('jenis_pengembalian')
                            ->label('Jenis Pengembalian')
                            ->options(JenisPengembalian::class)
                            ->native(false)
                            ->required(),
                    ])->columns(2)
            ]);
    }
}
