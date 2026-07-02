<?php

namespace App\Filament\Resources\CashIns\Pages;

use App\Enums\JenisPengembalian;
use App\Filament\Resources\CashIns\CashInResource;
use App\Models\CashIn;
use App\Utils\Database\QueryUtils;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListCashIns extends ListRecords
{
    protected static string $resource = CashInResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }

    public function getTabs(): array
    {
        $baseQuery = QueryUtils::applyAccessControl(
            CashIn::query(),
            'tanggalFrekuensiPelaksanaanProject.tanggalPelaksanaanKegiatan.programKerja'
        );

        return [
            'All' => Tab::make()
                ->label('Semua')
                ->icon('heroicon-m-list-bullet')
                ->badge((clone $baseQuery)->count()),

            'Pending' => Tab::make()
                ->label('Belum Diatur')
                ->icon('heroicon-m-question-mark-circle')
                ->badge((clone $baseQuery)->whereNull('jenis_pengembalian')->count())
                ->modifyQueryUsing(fn(Builder $query) => $query->whereNull('jenis_pengembalian')),

            'Cash' => Tab::make()
                ->label('Cash')
                ->icon('heroicon-m-banknotes')
                ->badge((clone $baseQuery)->where('jenis_pengembalian', JenisPengembalian::CASH)->count())
                ->modifyQueryUsing(fn(Builder $query) => $query->where('jenis_pengembalian', JenisPengembalian::CASH)),

            'NoReceipt' => Tab::make()
                ->label('Tanpa Bukti Cash')
                ->icon('heroicon-m-document-minus')
                ->badge((clone $baseQuery)->where('jenis_pengembalian', JenisPengembalian::CASH)->whereNull('id_bukti_penerimaan')->count())
                ->modifyQueryUsing(fn(Builder $query) => $query->where('jenis_pengembalian', JenisPengembalian::CASH)->whereNull('id_bukti_penerimaan')),

            'Transfer' => Tab::make()
                ->label('Transfer')
                ->icon('heroicon-m-credit-card')
                ->badge((clone $baseQuery)->where('jenis_pengembalian', JenisPengembalian::TRANSFER)->count())
                ->modifyQueryUsing(fn(Builder $query) => $query->where('jenis_pengembalian', JenisPengembalian::TRANSFER)),
        ];
    }
}
