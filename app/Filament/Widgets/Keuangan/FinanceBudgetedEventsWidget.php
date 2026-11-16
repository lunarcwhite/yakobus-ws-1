<?php

namespace App\Filament\Widgets\Keuangan;

use App\Filament\Pages\Event\ApprovalEvent;
use App\Models\ApprovalProposal;
use App\Utils\Budget\BudgetPhaseCalculator;
use App\Utils\Database\QueryUtils;
use App\Utils\Formater\FormatAngkaJadiMataUang;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class FinanceBudgetedEventsWidget extends TableWidget
{
    protected string|int|array $columnSpan = 'full';

    protected ?string $pollingInterval = null;

    public static function canView(): bool
    {
        return auth()->user()?->hasActiveRole('KEUANGAN') ?? false;
    }

    public function table(Table $table): Table
    {
        $query = ApprovalProposal::query()
            ->with(['tanggalPelaksanaanKegiatan' => fn ($event) => $event
                ->select('tanggal_pelaksanaan_kegiatan.*')
                ->addSelect(['dashboard_planning_budget' => BudgetPhaseCalculator::getPlanningBudgetSubquery(excludeBos: false)]),
                'programKerja.organization'])
            ->whereHas('tanggalPelaksanaanKegiatan', function ($event) {
                $event->where(function ($budget) {
                    $budget->whereHas('anggaranProgramKerja', fn ($lines) => $lines->where('total_budget_line', '>', 0))
                        ->orWhereHas('updateAnggaranProgramKerja', fn ($lines) => $lines->where('total_budget_line', '>', 0));
                });
            });

        QueryUtils::applyAccessControl($query, 'programKerja');

        return $table
            ->query($query)
            ->heading('Proposal Event Beranggaran')
            ->description('Seluruh status proposal event beranggaran pada tahun pelajaran aktif.')
            ->columns([
                TextColumn::make('programKerja.organization.nama_organization')
                    ->label('Unit')->searchable()->sortable(),
                TextColumn::make('tanggalPelaksanaanKegiatan.nama_kegiatan')
                    ->label('Event')->searchable()->sortable()->wrap()
                    ->url(fn () => ApprovalEvent::getUrl())
                    ->description('Buka approval proposal'),
                TextColumn::make('programKerja.nama_program_kerja')
                    ->label('Project')->searchable()->sortable()->wrap(),
                TextColumn::make('status_approved')->label('Status Proposal')->badge(),
                TextColumn::make('anggaran_proposal')
                    ->label('Anggaran Perencanaan')
                    ->getStateUsing(fn ($record) => $record->tanggalPelaksanaanKegiatan
                        ? FormatAngkaJadiMataUang::rupiah((float) $record->tanggalPelaksanaanKegiatan->dashboard_planning_budget)
                        : null),
            ])
            ->tap(fn (Table $table) => \App\Filament\Tables\TableReadability::apply(
                $table,
                textColumns: ['tanggalPelaksanaanKegiatan.nama_kegiatan', 'programKerja.nama_program_kerja'],
                optionalColumns: ['programKerja.nama_program_kerja'],
            ))
            ->defaultSort('created_at', 'desc')
            ->paginated([10, 25, 50])
            ->defaultPaginationPageOption(10);
    }
}
