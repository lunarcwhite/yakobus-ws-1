<?php

namespace App\Filament\Pages\Anggaran;

use App\Enums\Bulan;
use App\Enums\StatusApprovalProposal;
use App\Models\Organization;
use BackedEnum;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Actions\Contracts\HasActions;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Grouping\Group;
use Filament\Tables\Table;
use Filament\Tables\Columns\Summarizers\Sum;
use Illuminate\Support\Facades\DB;
use UnitEnum;

class RekapHonorPerUnit extends Page implements HasActions, HasTable
{
    use HasPageShield;
    use InteractsWithTable;

    protected string $view = 'filament.pages.anggaran.rekap-honor-per-unit';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::ClipboardDocumentCheck;

    protected static string|UnitEnum|null $navigationGroup = 'Approval Laporan';

    protected static ?string $navigationLabel = 'Rekap Honor Per Unit';

    protected static ?string $title = 'Rekap Honor Per Unit';

    protected static ?int $navigationSort = 10;

    public static function shouldRegisterNavigation(): bool
    {
        return auth()->user()?->hasRole('KEUANGAN') ?? false;
    }

    public function table(Table $table): Table
    {
        $nonEkskurQuery = DB::table('rincian_honor as rh')
            ->join('tanggal_pelaksanaan_kegiatan as tpk', 'rh.id_tanggal_pelaksanaan_kegiatan', '=', 'tpk.id')
            ->join('program_kerja as pk', 'tpk.id_program_kerja', '=', 'pk.id')
            ->join('organization as org', 'pk.id_organization', '=', 'org.id')
            ->where('rh.status_approval', StatusApprovalProposal::DIAPPROVE_FINANCE->value)
            ->select([
                DB::raw("
                    CASE LOWER(rh.bulan)
                        WHEN 'january' THEN 1 WHEN 'januari' THEN 1
                        WHEN 'february' THEN 2 WHEN 'februari' THEN 2
                        WHEN 'march' THEN 3 WHEN 'maret' THEN 3
                        WHEN 'april' THEN 4
                        WHEN 'may' THEN 5 WHEN 'mei' THEN 5
                        WHEN 'june' THEN 6 WHEN 'juni' THEN 6
                        WHEN 'july' THEN 7 WHEN 'juli' THEN 7
                        WHEN 'august' THEN 8 WHEN 'agustus' THEN 8
                        WHEN 'september' THEN 9
                        WHEN 'october' THEN 10 WHEN 'oktober' THEN 10
                        WHEN 'november' THEN 11
                        WHEN 'december' THEN 12 WHEN 'desember' THEN 12
                        ELSE CAST(rh.bulan AS UNSIGNED)
                    END as bulan
                "),
                'org.nama_organization as unit',
                DB::raw('CASE WHEN rh.transport = 0 THEN rh.jumlah_honor ELSE 0 END as in_amount'),
                DB::raw('CASE WHEN rh.transport = 1 THEN rh.jumlah_honor + COALESCE((SELECT jumlah FROM fee_transports LIMIT 1), 60000) ELSE 0 END as out_amount'),
            ]);

        $ekskurQuery = DB::table('honor as h')
            ->leftJoin('organization as org', 'h.id_organization', '=', 'org.id')
            ->leftJoin(DB::raw('(SELECT id_honor, COUNT(*) as cnt FROM pertemuan_honor GROUP BY id_honor) as pt'), 'h.id', '=', 'pt.id_honor')
            ->where('h.status_approval', StatusApprovalProposal::DIAPPROVE_FINANCE->value)
            ->select([
                DB::raw("
                    CASE LOWER(h.bulan)
                        WHEN 'january' THEN 1 WHEN 'januari' THEN 1
                        WHEN 'february' THEN 2 WHEN 'februari' THEN 2
                        WHEN 'march' THEN 3 WHEN 'maret' THEN 3
                        WHEN 'april' THEN 4
                        WHEN 'may' THEN 5 WHEN 'mei' THEN 5
                        WHEN 'june' THEN 6 WHEN 'juni' THEN 6
                        WHEN 'july' THEN 7 WHEN 'juli' THEN 7
                        WHEN 'august' THEN 8 WHEN 'agustus' THEN 8
                        WHEN 'september' THEN 9
                        WHEN 'october' THEN 10 WHEN 'oktober' THEN 10
                        WHEN 'november' THEN 11
                        WHEN 'december' THEN 12 WHEN 'desember' THEN 12
                        ELSE CAST(h.bulan AS UNSIGNED)
                    END as bulan
                "),
                DB::raw('COALESCE(org.nama_organization, h.unit) as unit'),
                DB::raw('CASE WHEN h.transport = 0 THEN (h.fee * COALESCE(pt.cnt, 0)) ELSE 0 END as in_amount'),
                DB::raw('CASE WHEN h.transport = 1 THEN (h.fee * COALESCE(pt.cnt, 0)) + (COALESCE((SELECT jumlah FROM fee_transports LIMIT 1), 60000) * COALESCE(pt.cnt, 0)) ELSE 0 END as out_amount'),
            ]);

        // Wrap the union in a subquery to aggregate
        $subquery = DB::table('unioned')
            ->fromSub($nonEkskurQuery->unionAll($ekskurQuery), 'unioned')
            ->select([
                'bulan',
                'unit',
                DB::raw('SUM(in_amount) as in_amount'),
                DB::raw('SUM(out_amount) as out_amount'),
                DB::raw('SUM(in_amount + out_amount) as total_amount'),
                DB::raw("CONCAT(bulan, '-', unit) as id")
            ])
            ->groupBy('bulan', 'unit');

        $eloquentQuery = \App\Models\HonorNonEkskur::query()->fromSub($subquery, 'rekap_honor_sub');
        $eloquentQuery->getModel()->setTable('rekap_honor_sub');
        $eloquentQuery->getModel()->setKeyName('id');

        return $table
            ->query($eloquentQuery)
            ->striped()
            ->columns([
                TextColumn::make('bulan')
                    ->label('Bulan')
                    ->formatStateUsing(fn($state) => Bulan::fromInt((int)$state))
                    ->sortable(),
                TextColumn::make('unit')
                    ->label('Unit')
                    ->sortable(),
                TextColumn::make('in_amount')
                    ->label('In')
                    ->money('IDR', locale: 'id')
                    ->alignRight()
                    ->sortable()
                    ->summarize(
                        Sum::make()
                            ->label('Total In')
                            ->money('IDR', locale: 'id')
                    ),
                TextColumn::make('out_amount')
                    ->label('Out')
                    ->money('IDR', locale: 'id')
                    ->alignRight()
                    ->sortable()
                    ->summarize(
                        Sum::make()
                            ->label('Total Out')
                            ->money('IDR', locale: 'id')
                    ),
                TextColumn::make('total_amount')
                    ->label('Total')
                    ->money('IDR', locale: 'id')
                    ->alignRight()
                    ->sortable()
                    ->summarize(
                        Sum::make()
                            ->label('Grand Total')
                            ->money('IDR', locale: 'id')
                    ),
            ])
            ->filters([
                SelectFilter::make('bulan')
                    ->label('Bulan')
                    ->options(Bulan::getOptions()),
                SelectFilter::make('unit')
                    ->label('Unit')
                    ->options(function () {
                        return Organization::query()
                            ->yangDitampilkan()
                            ->distinct()
                            ->pluck('nama_organization', 'nama_organization')
                            ->toArray();
                    }),
            ])
            ->groups([
                Group::make('unit')
                    ->label('Unit')
                    ->collapsible(),
                Group::make('bulan')
                    ->label('Bulan')
                    ->getTitleFromRecordUsing(fn($record) => Bulan::fromInt((int)$record->bulan))
                    ->collapsible(),
            ])
            ->defaultGroup('bulan');
    }
}
