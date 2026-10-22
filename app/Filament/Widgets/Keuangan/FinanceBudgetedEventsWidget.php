<?php

namespace App\Filament\Widgets\Keuangan;

use App\Enums\StatusActiveEvent;
use App\Models\TanggalPelaksanaanKegiatan;
use App\Utils\Budget\BudgetPhaseCalculator;
use App\Utils\Database\QueryUtils;
use App\Utils\Event\DisplayJadwalPelaksanaan;
use App\Utils\Formater\FormatAngkaJadiMataUang;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class FinanceBudgetedEventsWidget extends TableWidget
{
    protected string|int|array $columnSpan = 'full';

    protected ?string $pollingInterval = null;

    public function table(Table $table): Table
    {
        $query = TanggalPelaksanaanKegiatan::query()
            ->with(['programKerja.organization'])
            ->addSelect([
                'budget_perencanaan' => BudgetPhaseCalculator::getPlanningBudgetSubquery(excludeBos: false),
            ])
            ->where(function ($query) {
                $query->whereHas('anggaranProgramKerja', fn ($budget) => $budget->where('total_budget_line', '>', 0))
                    ->orWhereHas('updateAnggaranProgramKerja', fn ($budget) => $budget->where('total_budget_line', '>', 0));
            })
            ->where('is_active', '!=', StatusActiveEvent::NON_ACTIVE->value);

        QueryUtils::applyAccessControl($query, 'programKerja');

        return $table
            ->query($query)
            ->heading('Monitoring Event Berbudget')
            ->description('Event dengan alokasi anggaran pada tahun pelajaran aktif; event non-anggaran tidak ditampilkan.')
            ->columns([
                TextColumn::make('programKerja.nama_program_kerja')
                    ->label('Project')
                    ->searchable()
                    ->sortable()
                    ->wrap(),
                TextColumn::make('nama_kegiatan')
                    ->label('Event')
                    ->searchable()
                    ->sortable()
                    ->wrap(),
                TextColumn::make('programKerja.organization.nama_organization')
                    ->label('Unit')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('jadwal')
                    ->label('Tanggal')
                    ->getStateUsing(fn ($record) => collect(DisplayJadwalPelaksanaan::fetch($record))->implode(', '))
                    ->placeholder('Belum dijadwalkan')
                    ->wrap(),
                TextColumn::make('budget_perencanaan')
                    ->label('Budget Perencanaan')
                    ->formatStateUsing(fn ($state) => FormatAngkaJadiMataUang::rupiah((float) $state))
                    ->sortable(),
                TextColumn::make('status_project')
                    ->label('Status Project')
                    ->badge()
                    ->getStateUsing(fn ($record) => $record->programKerja?->status_approval?->getLabel())
                    ->color(fn ($record) => $record->programKerja?->status_approval?->getColor())
                    ->placeholder('Belum ada status'),
            ])
            ->tap(fn (Table $table) => \App\Filament\Tables\TableReadability::apply(
                $table,
                textColumns: ['programKerja.nama_program_kerja', 'nama_kegiatan', 'jadwal'],
                optionalColumns: ['programKerja.nama_program_kerja'],
            ))
            ->defaultSort('tanggal_mulai_kegiatan')
            ->paginated([10, 25, 50])
            ->defaultPaginationPageOption(10);
    }
}
