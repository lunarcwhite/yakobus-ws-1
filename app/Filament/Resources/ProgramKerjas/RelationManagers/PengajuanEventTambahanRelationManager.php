<?php

namespace App\Filament\Resources\ProgramKerjas\RelationManagers;

use App\Filament\Resources\PengajuanEventTambahans\PengajuanEventTambahanResource;
use App\Services\Event\PengajuanEventTambahanService;
use Filament\Actions\ViewAction;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class PengajuanEventTambahanRelationManager extends RelationManager
{
    protected static string $relationship = 'pengajuanEventTambahan';

    protected static ?string $title = 'Pengajuan Event Tambahan';

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return auth()->user() !== null && app(PengajuanEventTambahanService::class)->canView(auth()->user(), $ownerRecord);
    }

    public function table(Table $table): Table
    {
        return PengajuanEventTambahanResource::table($table)
            ->modifyQueryUsing(function ($query) {
                if (! auth()->user()?->hasRole('SUPER_ADMIN')) {
                    $query->whereNull('pengajuan_event_tambahan.deleted_at');
                }

                return \App\Utils\Database\QueryUtils::applyAccessControl($query, 'programKerja')->withSum('anggaran', 'total_budget_line');
            })
            ->recordActions([ViewAction::make()->url(fn ($record) => PengajuanEventTambahanResource::getUrl('view', ['record' => $record]))]);
    }
}
