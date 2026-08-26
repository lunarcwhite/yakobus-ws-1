<?php

namespace App\Filament\Pages\Honor;

use App\Enums\Bulan;
use App\Enums\StatusApprovalProposal;
use App\Models\Organization;
use App\Models\TahunPelajaran;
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
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use UnitEnum;

class RekapHonorPerUnit extends Page implements HasActions, HasTable
{
    use HasPageShield;
    use InteractsWithTable;

    protected string $view = 'filament.pages.honor.rekap-honor-per-unit';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::ClipboardDocumentCheck;

    protected static string|UnitEnum|null $navigationGroup = 'Approval Laporan';

    protected static ?string $navigationLabel = 'Rekap Honor Per Unit';

    protected static ?string $title = 'Rekap Honor Per Unit';

    protected static ?int $navigationSort = 10;

    public static function shouldRegisterNavigation(): bool
    {
        return auth()->user()?->hasRole(['KEUANGAN', 'PLH', 'SUPER_ADMIN']) ?? false;
    }

    public function table(Table $table): Table
    {
        $concatExpr = DB::connection()->getDriverName() === 'sqlite'
            ? "COALESCE(tahun, '') || '-' || bulan || '-' || COALESCE(unit, '')"
            : "CONCAT(COALESCE(tahun, ''), '-', bulan, '-', COALESCE(unit, ''))";

        $subquery = DB::table('pengajuan_honors')
            ->leftJoin('employee', 'pengajuan_honors.id_employee', '=', 'employee.id')
            ->whereIn('pengajuan_honors.status_approval', [
                StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT->value,
                StatusApprovalProposal::DIAPPROVE_FINANCE->value
            ])
            ->select([
                'pengajuan_honors.bulan',
                'pengajuan_honors.tahun',
                'pengajuan_honors.unit',
                DB::raw("SUM(CASE 
                    WHEN pengajuan_honors.id_employee IS NOT NULL 
                         AND UPPER(TRIM(COALESCE(employee.unit, ''))) != 'EKSTERNAL' 
                    THEN pengajuan_honors.total_amount 
                    ELSE 0 
                END) as in_amount"),
                DB::raw("SUM(CASE 
                    WHEN pengajuan_honors.id_employee IS NULL 
                         OR UPPER(TRIM(COALESCE(employee.unit, ''))) = 'EKSTERNAL' 
                    THEN pengajuan_honors.total_amount 
                    ELSE 0 
                END) as out_amount"),
                DB::raw('SUM(pengajuan_honors.total_amount) as total_amount'),
                DB::raw("{$concatExpr} as id")
            ])
            ->groupBy('pengajuan_honors.bulan', 'pengajuan_honors.tahun', 'pengajuan_honors.unit');

        $eloquentQuery = \App\Models\PengajuanHonor::query()->withoutGlobalScope(\App\Models\Scopes\ActiveTahunPelajaranScope::class)->fromSub($subquery, 'rekap_honor_sub');
        $eloquentQuery->getModel()->setTable('rekap_honor_sub');
        $eloquentQuery->getModel()->setKeyName('id');

        return $table
            ->query($eloquentQuery)
            ->striped()
            ->paginated(false)
            ->columns([
                TextColumn::make('bulan')
                    ->label('Bulan')
                    ->formatStateUsing(fn($state) => Bulan::fromInt((int)$state))
                    ->sortable(query: function ($query, $direction) {
                        $direction = strtolower($direction) === 'desc' ? 'DESC' : 'ASC';
                        return $query->orderByRaw("CASE WHEN (bulan + 0) >= 7 THEN (bulan + 0) - 6 ELSE (bulan + 0) + 6 END {$direction}");
                    }),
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
                SelectFilter::make('tahun_pelajaran_id')
                    ->label('Tahun Ajaran')
                    ->options(fn() => TahunPelajaran::orderBy('id', 'desc')->pluck('tahun_pelajaran', 'id')->toArray())
                    ->default(fn() => TahunPelajaran::getActive()?->id)
                    ->query(function (Builder $query, array $data) {
                        $tpId = $data['value'] ?? null;
                        if (blank($tpId)) {
                            return $query;
                        }

                        $tp = TahunPelajaran::find($tpId);
                        if (!$tp) {
                            return $query;
                        }

                        $startYear = $tp->getStartYear();
                        $endYear = $tp->getEndYear();

                        return $query->where(function ($q) use ($startYear, $endYear) {
                            $q->where(function ($sub) use ($startYear) {
                                $sub->whereRaw('(bulan + 0) >= 7')
                                    ->where(function ($yearQ) use ($startYear) {
                                        $yearQ->where('tahun', $startYear)
                                            ->orWhereNull('tahun');
                                    });
                            })->orWhere(function ($sub) use ($endYear) {
                                $sub->whereRaw('(bulan + 0) <= 6')
                                    ->where(function ($yearQ) use ($endYear) {
                                        $yearQ->where('tahun', $endYear)
                                            ->orWhereNull('tahun');
                                    });
                            });
                        });
                    }),
                SelectFilter::make('bulan')
                    ->label('Bulan')
                    ->options(Bulan::getOptionsTahunAjaran()),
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
                    ->orderQueryUsing(function ($query, $direction) {
                        $direction = strtolower($direction) === 'desc' ? 'DESC' : 'ASC';
                        return $query->orderByRaw("CASE WHEN (bulan + 0) >= 7 THEN (bulan + 0) - 6 ELSE (bulan + 0) + 6 END {$direction}");
                    })
                    ->collapsible(),
            ])
            ->defaultGroup('bulan');
    }
}
