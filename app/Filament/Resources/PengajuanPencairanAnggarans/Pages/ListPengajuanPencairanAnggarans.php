<?php

namespace App\Filament\Resources\PengajuanPencairanAnggarans\Pages;

use App\Filament\Resources\PengajuanPencairanAnggarans\PengajuanPencairanAnggaranResource;
use App\Models\PengajuanPencairanAnggaran;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Request;

class ListPengajuanPencairanAnggarans extends ListRecords
{
    protected static string $resource = PengajuanPencairanAnggaranResource::class;

    public function getTabs(): array
    {
        return [
            'Submitted' => Tab::make()
                ->icon('heroicon-m-clipboard-document-list')
                ->badge(PengajuanPencairanAnggaran::query()
                    ->whereNotNull('submitted_at')
                    ->whereNull('approved_at')
                    ->whereNull('rejected_at')
                    ->count())
                ->modifyQueryUsing(fn(Builder $query) => $query
                    ->whereNotNull('submitted_at')
                    ->whereNull('approved_at')
                    ->whereNull('rejected_at')),
            'Approved' => Tab::make()
                ->icon('heroicon-m-clipboard-document-check')
                ->badge(PengajuanPencairanAnggaran::query()
                    ->whereNotNull('approved_at')
                    ->count())
                ->modifyQueryUsing(fn(Builder $query) => $query
                    ->whereNotNull('approved_at')),
            'Rejected' => Tab::make()
                ->icon('heroicon-m-document-minus')
                ->badge(PengajuanPencairanAnggaran::query()
                    ->whereNotNull('rejected_at')
                    ->count())
                ->modifyQueryUsing(fn(Builder $query) => $query
                    ->whereNotNull('rejected_at')),
        ];
    }
}
