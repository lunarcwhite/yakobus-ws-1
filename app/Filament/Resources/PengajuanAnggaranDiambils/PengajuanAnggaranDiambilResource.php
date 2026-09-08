<?php

declare(strict_types=1);

namespace App\Filament\Resources\PengajuanAnggaranDiambils;

use App\Models\PengajuanAnggaranDiambil;
use Filament\Resources\Resource;

class PengajuanAnggaranDiambilResource extends Resource
{
    protected static ?string $model = PengajuanAnggaranDiambil::class;

    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $pluralModelLabel = 'Pengambilan Dana (Cash)';

    public static function getPages(): array
    {
        return [];
    }
}
