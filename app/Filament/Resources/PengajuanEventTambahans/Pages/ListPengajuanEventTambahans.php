<?php

namespace App\Filament\Resources\PengajuanEventTambahans\Pages;

use App\Filament\Resources\PengajuanEventTambahans\PengajuanEventTambahanResource;
use Filament\Resources\Pages\ListRecords;

class ListPengajuanEventTambahans extends ListRecords
{
    protected static string $resource = PengajuanEventTambahanResource::class;

    protected function authorizeAccess(): void
    {
        abort_unless(PengajuanEventTambahanResource::canAccess(), 403);
    }

    protected function getHeaderActions(): array
    {
        return [\App\Utils\Help\ContextualHelpAction::forPage(static::class)];
    }
}
