<?php

namespace App\Filament\Resources\Defisits\Pages;

use App\Enums\JenisPengembalian;
use App\Filament\Resources\Defisits\DefisitResource;
use App\Models\Defisit;
use App\Utils\Database\QueryUtils;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListDefisits extends ListRecords
{
    protected static string $resource = DefisitResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }

    public function getTabs(): array
    {
        $baseQuery = QueryUtils::applyAccessControl(
            Defisit::query(),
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
                ->badge((clone $baseQuery)->whereNull('jenis_pembayaran')->count())
                ->modifyQueryUsing(fn(Builder $query) => $query->whereNull('jenis_pembayaran')),

            'Cash' => Tab::make()
                ->label('Cash')
                ->icon('heroicon-m-banknotes')
                ->badge((clone $baseQuery)->where('jenis_pembayaran', JenisPengembalian::CASH)->count())
                ->modifyQueryUsing(fn(Builder $query) => $query->where('jenis_pembayaran', JenisPengembalian::CASH)),

            'NoReceipt' => Tab::make()
                ->label('Tanpa Bukti Pengeluaran')
                ->icon('heroicon-m-document-minus')
                ->badge((clone $baseQuery)->where('jenis_pembayaran', JenisPengembalian::CASH)->whereNull('id_bukti_pengeluaran')->count())
                ->modifyQueryUsing(fn(Builder $query) => $query->where('jenis_pembayaran', JenisPengembalian::CASH)->whereNull('id_bukti_pengeluaran')),

            'Transfer' => Tab::make()
                ->label('Transfer')
                ->icon('heroicon-m-credit-card')
                ->badge((clone $baseQuery)->where('jenis_pembayaran', JenisPengembalian::TRANSFER)->count())
                ->modifyQueryUsing(fn(Builder $query) => $query->where('jenis_pembayaran', JenisPengembalian::TRANSFER)),
        ];
    }
}
