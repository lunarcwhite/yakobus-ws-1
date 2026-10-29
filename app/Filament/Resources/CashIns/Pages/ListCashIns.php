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
            \App\Utils\Help\ContextualHelpAction::forPage(static::class),
            CreateAction::make(),
        ];
    }

    public function getTabs(): array
    {
        $baseQuery = QueryUtils::applyAccessControl(
            CashIn::query(),
            'tanggalFrekuensiPelaksanaanProject.tanggalPelaksanaanKegiatan.programKerja'
        );

        $counts = (clone $baseQuery)
            ->toBase()
            ->selectRaw('
                COUNT(*) as total_count,
                COUNT(CASE WHEN jenis_pengembalian IS NULL THEN 1 END) as pending_count,
                COUNT(CASE WHEN jenis_pengembalian = ? THEN 1 END) as cash_count,
                COUNT(CASE WHEN jenis_pengembalian IS NOT NULL AND id_bukti_penerimaan IS NULL THEN 1 END) as no_receipt_count,
                COUNT(CASE WHEN jenis_pengembalian = ? THEN 1 END) as transfer_count
            ', [JenisPengembalian::CASH->value, JenisPengembalian::TRANSFER->value])
            ->first();

        return [
            'All' => Tab::make()
                ->label('Semua')
                ->icon('heroicon-m-list-bullet')
                ->badge($counts->total_count ?? 0),

            'Pending' => Tab::make()
                ->label('Belum Diatur')
                ->icon('heroicon-m-question-mark-circle')
                ->badge($counts->pending_count ?? 0)
                ->modifyQueryUsing(fn(Builder $query) => $query->whereNull('jenis_pengembalian')),

            'Cash' => Tab::make()
                ->label('Cash')
                ->icon('heroicon-m-banknotes')
                ->badge($counts->cash_count ?? 0)
                ->modifyQueryUsing(fn(Builder $query) => $query->where('jenis_pengembalian', JenisPengembalian::CASH)),

            'NoReceipt' => Tab::make()
                ->label('Tanpa Bukti')
                ->icon('heroicon-m-document-minus')
                ->badge($counts->no_receipt_count ?? 0)
                ->modifyQueryUsing(fn(Builder $query) => $query->whereNotNull('jenis_pengembalian')->whereNull('id_bukti_penerimaan')),

            'Transfer' => Tab::make()
                ->label('Transfer')
                ->icon('heroicon-m-credit-card')
                ->badge($counts->transfer_count ?? 0)
                ->modifyQueryUsing(fn(Builder $query) => $query->where('jenis_pengembalian', JenisPengembalian::TRANSFER)),
        ];
    }
}
