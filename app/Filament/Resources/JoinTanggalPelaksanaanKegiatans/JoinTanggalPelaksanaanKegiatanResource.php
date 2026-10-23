<?php

namespace App\Filament\Resources\JoinTanggalPelaksanaanKegiatans;

use App\Filament\Resources\JoinTanggalPelaksanaanKegiatans\Pages\ManageJoinTanggalPelaksanaanKegiatans;
use App\Models\JoinTanggalPelaksanaanKegiatan;
use App\Models\TanggalPelaksanaanKegiatan;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class JoinTanggalPelaksanaanKegiatanResource extends Resource
{
    protected static ?string $model = JoinTanggalPelaksanaanKegiatan::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::ArrowsPointingIn;

    protected static ?string $recordTitleAttribute = 'nama_kegiatan';

    protected static string|UnitEnum|null $navigationGroup = 'Rencana Kerja Tahunan';

    protected static ?int $navigationSort = 99;

    protected static ?string $navigationLabel = 'Event gabungan';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('id_event_1')
                    ->options(function () {
                        return TanggalPelaksanaanKegiatan::whereNotNull('nama_kegiatan')->pluck('nama_kegiatan', 'id');
                    })
                    ->searchable()
                    ->preload()
                    ->live(true),
                Select::make('id_event_2')
                    ->options(function () {
                        return TanggalPelaksanaanKegiatan::whereNotNull('nama_kegiatan')->pluck('nama_kegiatan', 'id');
                    })
                    ->searchable()
                    ->preload()
                    ->live(true),
                TextEntry::make('nama_kegiatan1')
                    ->state(function (Get $get) {
                        $kegiatan1 = $get('id_event_1');
                        if (!filled($kegiatan1)) {
                            return null;
                        }

                        // Cari data kegiatan di database berdasarkan ID ($state)
                        $kegiatan = TanggalPelaksanaanKegiatan::find($kegiatan1);

                        // Ambil teks nama kegiatannya, lalu set ke field nama_kegiatan1
                        return $kegiatan->nama_kegiatan ?? null;
                    })
                    ->copyable(),
                TextEntry::make('nama_kegiatan2')
                    ->copyable()
                    ->state(function (Get $get) {
                        $kegiatan2 = $get('id_event_2');
                        if (!filled($kegiatan2)) {
                            return null;
                        }

                        // Cari data kegiatan di database berdasarkan ID ($state)
                        $kegiatan = TanggalPelaksanaanKegiatan::find($kegiatan2);

                        // Ambil teks nama kegiatannya, lalu set ke field nama_kegiatan1
                        return $kegiatan->nama_kegiatan ?? null;
                    }),
                TextInput::make('nama_kegiatan')
                    ->columnSpanFull()
                    ->required(),
                Textarea::make('keterangan')
                    ->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['event1', 'event2']))
            ->recordTitleAttribute('nama_kegiatan')
            ->columns([
                TextColumn::make('event1.nama_kegiatan')
                    ->sortable(),
                TextColumn::make('event2.nama_kegiatan')
                    ->sortable(),
                TextColumn::make('nama_kegiatan')
                    ->searchable(),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->tap(fn (Table $table) => \App\Filament\Tables\TableReadability::apply(
                $table,
                textColumns: ['event1.nama_kegiatan', 'event2.nama_kegiatan', 'nama_kegiatan'],
            ))
            ->filters([
                //
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageJoinTanggalPelaksanaanKegiatans::route('/'),
        ];
    }
}
