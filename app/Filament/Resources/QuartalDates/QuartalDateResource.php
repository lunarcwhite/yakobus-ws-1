<?php

namespace App\Filament\Resources\QuartalDates;

use App\Filament\Resources\QuartalDates\Pages\ManageQuartalDates;
use App\Models\QuartalDate;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class QuartalDateResource extends Resource
{
    protected static ?string $model = QuartalDate::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::CalendarDateRange;

    protected static string|UnitEnum|null $navigationGroup = 'Penjadwalan';

    protected static ?string $pluralModelLabel = 'Quartal Dates';

    protected static ?string $pluralLabel = 'Quartal Dates';

    protected static ?string $recordTitleAttribute = 'nama_quartal';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('id_tahun_pelajaran')
                    ->relationship('tahunPelajaran', 'tahun_pelajaran')
                    ->label('Tahun Pelajaran')
                    ->default(fn() => \App\Models\TahunPelajaran::currentId())
                    ->searchable()
                    ->preload()
                    ->required(),
                TextInput::make('nama_quartal'),
                DatePicker::make('tanggal_mulai'),
                DatePicker::make('tanggal_selesai'),
                Toggle::make('status_active')
                    ->required(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('nama_quartal')
            ->columns([
                TextColumn::make('tahunPelajaran.tahun_pelajaran')
                    ->label('Tahun Pelajaran')
                    ->sortable(),
                TextColumn::make('nama_quartal')
                    ->searchable(),
                TextColumn::make('tanggal_mulai')
                    ->date()
                    ->sortable(),
                TextColumn::make('tanggal_selesai')
                    ->date()
                    ->sortable(),
                IconColumn::make('status_active')
                    ->boolean(),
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
                textColumns: ['nama_quartal'],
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
            'index' => ManageQuartalDates::route('/'),
        ];
    }
}
