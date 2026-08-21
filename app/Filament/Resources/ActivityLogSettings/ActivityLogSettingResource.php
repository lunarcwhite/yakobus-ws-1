<?php

namespace App\Filament\Resources\ActivityLogSettings;

use App\Filament\Resources\ActivityLogSettings\Pages\ManageActivityLogSettings;
use App\Models\ActivityLogSetting;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class ActivityLogSettingResource extends Resource
{
    protected static ?string $model = ActivityLogSetting::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::AdjustmentsHorizontal;

    protected static string|UnitEnum|null $navigationGroup = 'Settings';

    protected static ?string $navigationLabel = 'Pengaturan Log Aktivitas';

    protected static ?string $pluralModelLabel = 'Pengaturan Log Aktivitas';

    protected static ?string $pluralLabel = 'Pengaturan Log Aktivitas';

    protected static ?int $navigationSort = 99;

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user && ($user->hasRole('SUPER_ADMIN') || method_exists($user, 'isSuperAdmin') && $user->isSuperAdmin());
    }

    public static function canViewAny(): bool
    {
        return static::canAccess();
    }

    public static function canCreate(): bool
    {
        return static::canAccess();
    }

    public static function canEdit(Model $record): bool
    {
        return static::canAccess();
    }

    public static function canDelete(Model $record): bool
    {
        return static::canAccess();
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('subject_type')
                    ->label('Nama Model / Target Subjek')
                    ->placeholder('Contoh: App\Models\PengajuanHonor')
                    ->required()
                    ->maxLength(255)
                    ->columnSpanFull(),
                Toggle::make('enabled')
                    ->label('Status Pencatatan Aktif')
                    ->default(true)
                    ->helperText('Jika nonaktif, aktivitas model ini tidak akan disimpan ke activity log.')
                    ->columnSpanFull(),
                CheckboxList::make('events')
                    ->label('Aksi yang Dicatat (Pilih aksi spesifik, atau kosongkan untuk semua)')
                    ->options([
                        'created' => 'Created (Tambah Baru)',
                        'updated' => 'Updated (Perubahan Data)',
                        'deleted' => 'Deleted (Penghapusan)',
                        'restored' => 'Restored (Pemulihan Data)',
                    ])
                    ->columns(2)
                    ->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('subject_type')
                    ->label('Nama Model / Subjek')
                    ->searchable()
                    ->sortable()
                    ->formatStateUsing(fn ($state) => class_basename($state) . " ({$state})"),
                IconColumn::make('enabled')
                    ->label('Status Aktif')
                    ->boolean()
                    ->sortable(),
                TextColumn::make('events')
                    ->label('Aksi Tercatat')
                    ->badge()
                    ->getStateUsing(fn ($record) => ! empty($record->events) ? $record->events : ['Semua Aksi (Default)']),
                TextColumn::make('updated_at')
                    ->label('Terakhir Diperbarui')
                    ->dateTime('d M Y H:i')
                    ->sortable(),
            ])
            ->actions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->bulkActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageActivityLogSettings::route('/'),
        ];
    }
}
