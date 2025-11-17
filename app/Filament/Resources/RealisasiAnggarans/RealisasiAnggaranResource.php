<?php

namespace App\Filament\Resources\RealisasiAnggarans;

use App\Filament\Resources\RealisasiAnggarans\Pages\CreateRealisasiAnggaran;
use App\Filament\Resources\RealisasiAnggarans\Pages\EditRealisasiAnggaran;
use App\Filament\Resources\RealisasiAnggarans\Pages\ListRealisasiAnggarans;
use App\Filament\Resources\RealisasiAnggarans\Pages\ViewRealisasiAnggaran;
use App\Filament\Resources\RealisasiAnggarans\Schemas\RealisasiAnggaranForm;
use App\Filament\Resources\RealisasiAnggarans\Schemas\RealisasiAnggaranInfolist;
use App\Filament\Resources\RealisasiAnggarans\Tables\RealisasiAnggaransTable;
use App\Models\RealisasiAnggaran;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class RealisasiAnggaranResource extends Resource
{
    protected static ?string $model = RealisasiAnggaran::class;

    protected static string|UnitEnum|null $navigationGroup = 'Pelaporan';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::CurrencyDollar;

    protected static ?string $pluralModelLabel = 'Laporan Pertanggungjawaban';

    protected static ?string $pluralLabel = 'Laporan Pertanggungjawaban';

    protected static ?int $navigationSort = 4;

    public static function modifyQuery(Builder $query): Builder
    {
        $user = auth()->user();

        return $query
            ->when(
                $user
                && optional($user->organization)->nama_organization != 'SUPER_ADMIN'
                && optional($user->organization)->nama_organization != 'PLH',
                fn ($q) => $q->whereHas('programKerja', fn ($qq) => $qq->where('id_organization', $user->id_organization)
                )
            )
            ->when(
                request()->filled('bulan'),
                fn ($q) => $q->whereHas('bulanPelaporanLPJ', fn ($qq) => $qq->where('bulan_pelaporan', request('bulan'))
                )
            );
    }

    // protected static ?string $recordTitleAttribute = 'Realisasi Anggaran';

    public static function form(Schema $schema): Schema
    {
        return RealisasiAnggaranForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return RealisasiAnggaranInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return RealisasiAnggaransTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListRealisasiAnggarans::route('/'),
            'create' => CreateRealisasiAnggaran::route('/create'),
            'view' => ViewRealisasiAnggaran::route('/{record}'),
            'edit' => EditRealisasiAnggaran::route('/{record}/edit'),
        ];
    }
}
