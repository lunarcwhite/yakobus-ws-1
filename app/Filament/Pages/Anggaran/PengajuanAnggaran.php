<?php

namespace App\Filament\Pages\Anggaran;

use App\Enums\StatusApprovalProposal;
use App\Filament\Resources\PengajuanPencairanAnggarans\PengajuanPencairanAnggaranResource;
use App\Filament\Resources\TanggalPelaksanaanKegiatans\TanggalPelaksanaanKegiatanResource;
use App\Models\TanggalPelaksanaanKegiatan;
use App\Utils\Budget\SisaBudgetHelper;
use App\Utils\Database\QueryUtils;
use BackedEnum;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Actions\Action;
use Filament\Actions\Contracts\HasActions;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use App\Filament\Filters\BulanSelectFilter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Grouping\Group;
use Filament\Tables\Table;
use UnitEnum;

class PengajuanAnggaran extends Page implements HasActions, HasTable
{
    use HasPageShield;
    use InteractsWithTable;
    protected string $view = 'filament.pages.anggaran.pengajuan-anggaran';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::DocumentPlus;

    protected static string|UnitEnum|null $navigationGroup = 'Persiapan Project';

    protected static ?string $navigationLabel = 'Pengajuan Budget Event';

    protected static ?int $navigationSort = 2;

    protected static ?string $pluralModelLabel = 'Pengajuan Budget Event';

    protected static ?string $pluralLabel = 'Pengajuan Budget Event';

    protected function getHeaderActions(): array
    {
        return [
            \App\Utils\Help\ContextualHelpAction::forPage(static::class),
        ];
    }

    public function table(Table $table): Table
    {
        $user = auth()->user();

        $query = TanggalPelaksanaanKegiatan::with([
            'anggaranProgramKerja',
            'employee',
            'programKerja',
            'tanggalFrekuensiPelaksanaanProject'
        ])
            ->whereHas('approvalProposal', function ($q) {
                $q->where('status_approved', StatusApprovalProposal::DIAPPROVE_FINANCE);
            });

        if ($user?->hasRole('MANAJEMEN')) {
            QueryUtils::applyAccessControl($query, 'programKerja');
        } else {
            $query->where('id_employee', $user?->employee?->id);
        }

        $query->withSum('anggaranProgramKerja as total_budget', 'total_budget_line')
            ->withMin('tanggalFrekuensiPelaksanaanProject as tanggal_mulai', 'tanggal_mulai')
            ->withMax('tanggalFrekuensiPelaksanaanProject as tanggal_selesai', 'tanggal_selesai');

        return $table
            ->query($query)
            ->striped()
            ->groups([
                Group::make('programKerja.nama_program_kerja')
                    ->label('Project')
                    ->collapsible(),
            ])
            ->defaultGroup('programKerja.nama_program_kerja')
            ->columns([
                TextColumn::make('nama_kegiatan')
                    ->label('Event')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('tanggal_mulai')
                    ->date('d F Y')
                    ->alignCenter()
                    ->sortable(),
                TextColumn::make('tanggal_selesai')
                    ->date('d F Y')
                    ->alignCenter()
                    ->sortable(),
                TextColumn::make('total_budget')
                    ->alignRight()
                    ->money('IDR', locale: 'id')
                    ->label('Budget'),
                TextColumn::make('total_budget_diajukan')
                    ->getStateUsing(fn (TanggalPelaksanaanKegiatan $record): float => static::calculateRowBudgetSummary($record)['budget_diajukan'])
                    ->alignRight()
                    ->default(0)
                    ->money('IDR', locale: 'id')
                    ->label('Budget diajukan'),
                TextColumn::make('sisa_budget')
                    ->getStateUsing(fn (TanggalPelaksanaanKegiatan $record): float => static::calculateRowBudgetSummary($record)['sisa_budget'])
                    ->alignRight()
                    ->default(0)
                    ->money('IDR', locale: 'id')
                    ->label('Sisa budget'),
            ])
            ->tap(fn (Table $table) => \App\Filament\Tables\TableReadability::apply(
                $table,
                textColumns: ['nama_kegiatan'],
            ))
            ->filters([
                BulanSelectFilter::make('bulan_pelaksanaan')
                    ->forEventSchedule(),
            ])
            ->recordActions([
                Action::make('view_submissions')
                    ->label('Buat Pengajuan')
                    ->icon('heroicon-o-eye')
                    ->color('info')
                    ->url(fn($record) => TanggalPelaksanaanKegiatanResource::getUrl('view-pencairan', [
                        'record' => $record->id
                    ])),
            ])
            ->defaultSort('tanggal_mulai_kegiatan', 'asc');
    }

    /**
     * Hitung ringkasan budget diajukan bersih (dikurangi CashIn pengembalian) dan sisa budget untuk baris tabel event.
     *
     * @return array{budget_diajukan: float, sisa_budget: float}
     */
    public static function calculateRowBudgetSummary(TanggalPelaksanaanKegiatan $record): array
    {
        $total = $record->getAttribute('total_budget') !== null
            ? (float) $record->getAttribute('total_budget')
            : (float) $record->anggaranProgramKerja()->sum('total_budget_line');
        $pencairan = (float) $record->pengajuanPencairanAnggaran()
            ->where('status_approval', '!=', \App\Enums\StatusApprovalPencairanAnggaran::DIREJECT_FINANCE)
            ->sum('total_pencairan');
        $honor = (float) $record->rincianHonor()->sum('jumlah_honor');
        $cashIn = SisaBudgetHelper::getEventCashInBreakdown((int) $record->id)['total'];

        $netPencairan = max(0.0, $pencairan - $cashIn);

        return [
            'budget_diajukan' => $netPencairan + $honor,
            'sisa_budget' => max(0.0, $total - $netPencairan - $honor),
        ];
    }
}
