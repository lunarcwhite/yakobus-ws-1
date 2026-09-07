<?php

declare(strict_types=1);

namespace App\Filament\Resources\RealisasiAnggarans;

use App\Models\RealisasiAnggaran;
use Filament\Resources\Resource;

class RealisasiAnggaranResource extends Resource
{
    protected static ?string $model = RealisasiAnggaran::class;

    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $pluralModelLabel = 'Realisasi Anggaran';

    public static function getPages(): array
    {
        return [];
    }
}
