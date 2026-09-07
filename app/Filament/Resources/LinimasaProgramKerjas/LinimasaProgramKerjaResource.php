<?php

declare(strict_types=1);

namespace App\Filament\Resources\LinimasaProgramKerjas;

use App\Models\LinimasaProgramKerja;
use Filament\Resources\Resource;

class LinimasaProgramKerjaResource extends Resource
{
    protected static ?string $model = LinimasaProgramKerja::class;

    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $pluralModelLabel = 'Linimasa Program Kerja';

    public static function getPages(): array
    {
        return [];
    }
}
