<?php

namespace App\Filament\Resources\MasterFeeBimbinganKhusus;

use App\Filament\Resources\MasterFeeBimbinganKhusus\Pages\CreateMasterFeeBimbinganKhusus;
use App\Filament\Resources\MasterFeeBimbinganKhusus\Pages\EditMasterFeeBimbinganKhusus;
use App\Filament\Resources\MasterFeeBimbinganKhusus\Pages\ListMasterFeeBimbinganKhususes;
use App\Filament\Support\Concerns\HasRecordAccessControl;
use App\Filament\Tables\TableReadability;
use App\Models\MasterFeeBimbinganKhusus;
use App\Utils\Database\QueryUtils;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use UnitEnum;

class MasterFeeBimbinganKhususResource extends Resource
{
    use HasRecordAccessControl;

    protected static ?string $model = MasterFeeBimbinganKhusus::class;
    protected static string|BackedEnum|null $navigationIcon = Heroicon::Banknotes;
    protected static string|UnitEnum|null $navigationGroup = 'Kelola Master Data';
    protected static ?string $navigationLabel = 'Bimbingan Khusus';
    protected static ?string $modelLabel = 'Bimbingan Khusus';

    /** Null means unrestricted; an empty array means no accessible organizations. */
    public static function allowedOrganizationIds(): ?array
    {
        $user = Auth::user();
        if (! $user) {
            return [];
        }

        $simulated = session('simulated_org_id');
        if ($simulated) {
            return [(int) $simulated];
        }

        if ($user->hasActiveRole(['PLH', 'SUPER_ADMIN', 'KEUANGAN', 'YAYASAN', 'PENGURUS_YAYASAN'])) {
            return null;
        }

        return $user->organizationIds();
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('id_organization')->label('Unit (Organization)')
                ->relationship('organization', 'nama_organization', modifyQueryUsing: function (Builder $query): void {
                    $ids = self::allowedOrganizationIds();
                    if ($ids !== null) {
                        $query->whereIn('organization.id', $ids);
                    }
                })
                ->rules(function (): array {
                    $rule = Rule::exists('organization', 'id');
                    $ids = self::allowedOrganizationIds();
                    if ($ids !== null) {
                        $rule->whereIn('id', $ids);
                    }
                    return [$rule];
                })
                ->required()->searchable()->preload(),
            TextInput::make('nama_kegiatan')->label('Nama Bimbingan Khusus')->required()->maxLength(255),
            TextInput::make('fee_pertemuan')->label('Fee per Pertemuan')->required()->default(0)->numeric()->minValue(0)->moneyInput(),
            TextInput::make('fee_alternate')->label('Fee Alternate')->required()->default(0)->numeric()->minValue(0)->moneyInput(),
            Toggle::make('is_active')->label('Aktif')->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->modifyQueryUsing(fn ($query) => QueryUtils::applyAccessControl($query)->with('organization'))
            ->columns([
                TextColumn::make('nama_kegiatan')->label('Bimbingan Khusus')->searchable(),
                TextColumn::make('organization.nama_organization')->label('Unit')->sortable()->searchable(),
                TextColumn::make('fee_pertemuan')->label('Fee per Pertemuan')->money('IDR')->sortable(),
                TextColumn::make('fee_alternate')->label('Fee Alternate')->money('IDR')->sortable(),
                IconColumn::make('is_active')->label('Aktif')->boolean(),
            ])
            ->tap(fn (Table $table) => TableReadability::apply($table, textColumns: ['nama_kegiatan']))
            ->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListMasterFeeBimbinganKhususes::route('/'),
            'create' => CreateMasterFeeBimbinganKhusus::route('/create'),
            'edit' => EditMasterFeeBimbinganKhusus::route('/{record}/edit'),
        ];
    }
}
