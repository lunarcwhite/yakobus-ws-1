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
use App\Filament\Filters\BulanSelectFilter;
use App\Filament\Filters\OrganizationSelectFilter;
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
            ? "COALESCE(pengajuan_honors.tahun, '') || '-' || pengajuan_honors.bulan || '-' || COALESCE(pengajuan_honors.unit, '')"
            : "CONCAT(COALESCE(pengajuan_honors.tahun, ''), '-', pengajuan_honors.bulan, '-', COALESCE(pengajuan_honors.unit, ''))";

        $hasJenisPelatih = \Illuminate\Support\Facades\Schema::hasColumn('pengajuan_honors', 'jenis_pelatih');
        $inCase = $hasJenisPelatih
            ? "SUM(CASE 
                WHEN (pengajuan_honors.jenis_pelatih IS NOT NULL AND LOWER(pengajuan_honors.jenis_pelatih) = 'internal')
                     OR (pengajuan_honors.jenis_pelatih IS NULL AND pengajuan_honors.id_employee IS NOT NULL AND UPPER(TRIM(COALESCE(employee.employment_status, ''))) NOT IN ('PKS', 'PKH'))
                THEN pengajuan_honors.total_amount 
                ELSE 0 
            END) as in_amount"
            : "SUM(CASE 
                WHEN pengajuan_honors.id_employee IS NOT NULL 
                     AND UPPER(TRIM(COALESCE(employee.employment_status, ''))) NOT IN ('PKS', 'PKH') 
                THEN pengajuan_honors.total_amount 
                ELSE 0 
            END) as in_amount";

        $outCase = $hasJenisPelatih
            ? "SUM(CASE 
                WHEN (pengajuan_honors.jenis_pelatih IS NOT NULL AND LOWER(pengajuan_honors.jenis_pelatih) = 'eksternal')
                     OR (pengajuan_honors.jenis_pelatih IS NULL AND (pengajuan_honors.id_employee IS NULL OR UPPER(TRIM(COALESCE(employee.employment_status, ''))) IN ('PKS', 'PKH')))
                THEN pengajuan_honors.total_amount 
                ELSE 0 
            END) as out_amount"
            : "SUM(CASE 
                WHEN pengajuan_honors.id_employee IS NULL 
                     OR UPPER(TRIM(COALESCE(employee.employment_status, ''))) IN ('PKS', 'PKH') 
                THEN pengajuan_honors.total_amount 
                ELSE 0 
            END) as out_amount";

        $subquery = \App\Models\PengajuanHonor::query()
            ->leftJoin('employee', 'pengajuan_honors.id_employee', '=', 'employee.id')
            ->whereIn('pengajuan_honors.status_approval', [
                StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT->value,
                StatusApprovalProposal::DIAPPROVE_FINANCE->value
            ])
            ->select([
                'pengajuan_honors.bulan',
                'pengajuan_honors.tahun',
                'pengajuan_honors.unit',
                DB::raw($inCase),
                DB::raw($outCase),
                DB::raw('SUM(pengajuan_honors.total_amount) as total_amount'),
                DB::raw("{$concatExpr} as id")
            ])
            ->groupBy('pengajuan_honors.bulan', 'pengajuan_honors.tahun', 'pengajuan_honors.unit');

        $eloquentQuery = \App\Models\RekapHonorPerUnitSub::query()->fromSub($subquery, 'rekap_honor_sub');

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
                BulanSelectFilter::make(),
                OrganizationSelectFilter::make('unit')
                    ->matchByName(),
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
