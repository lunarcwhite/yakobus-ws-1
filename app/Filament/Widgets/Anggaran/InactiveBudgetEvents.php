<?php

namespace App\Filament\Widgets\Anggaran;

use App\Filament\Tables\TableReadability;
use App\Models\Scopes\ActiveTahunPelajaranScope;
use App\Models\TanggalPelaksanaanKegiatan;
use App\Utils\Budget\BudgetReconciliation;
use App\Utils\Budget\BudgetStat;
use App\Utils\Formater\FormatAngkaJadiMataUang;
use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Filament\Widgets\TableWidget;
use Illuminate\Pagination\LengthAwarePaginator;

class InactiveBudgetEvents extends TableWidget
{
    use InteractsWithPageFilters;

    protected static bool $isLazy = false;

    protected string|int|array $columnSpan = 'full';

    protected string $view = 'filament.widgets.anggaran.inactive-budget-events';

    private ?array $historyCache = null;

    private ?string $historyContext = null;

    public function history(): array
    {

        abort_unless(auth()->check(), 403);

        $context = serialize([$this->pageFilters, auth()->id(), session('active_role'), session('simulated_role'), session('simulated_org_id'), session('tahun_pelajaran_aktif')]);

        if ($context !== $this->historyContext) {

            $this->historyCache = null;

            $this->historyContext = $context;

        }

        if ($this->historyCache !== null) {

            return $this->historyCache;

        }

        $filters = BudgetReconciliation::dashboardFilters($this->pageFilters ?? []);

        $excluded = BudgetReconciliation::summarize($filters)['planning_excluded'];

        $events = TanggalPelaksanaanKegiatan::withoutGlobalScope(ActiveTahunPelajaranScope::class)

            ->whereIn('id', array_column($excluded['events'], 'event_id'))

            ->with(['programKerja' => fn ($q) => $q->withoutGlobalScope(ActiveTahunPelajaranScope::class), 'programKerja.organization'])->get()->keyBy('id');

        $rows = [];

        foreach ($excluded['events'] as $item) {

            $event = $events->get($item['event_id']);

            if ($event?->programKerja === null || $event->programKerja->organization === null) {

                throw new \DomainException('Event, project dan unit riwayat anggaran wajib tersedia.');
            }

            $key = 'event:'.$event->id;

            $rows[$key] = ['key' => $key, 'event_id' => $event->id, 'name' => $event->nama_kegiatan,

                'project' => $event->programKerja->nama_program_kerja, 'unit' => $event->programKerja->organization->nama_organization,

                'amount' => $item['amount'], 'budget_line_ids' => $item['budget_line_ids'], 'status' => 'Non Active'];

        }

        return $this->historyCache = ['total' => $excluded['total'], 'rows' => $rows, 'filters' => $filters];

    }

    public function updatedPageFilters(): void
    {

        $this->historyCache = null;

        if (isset($this->table)) {

            $this->resetPage($this->getTablePaginationPageName());

            $this->flushCachedTableRecords();

        }

    }

    public function table(Table $table): Table
    {

        return $table->heading('Event Nonaktif — Riwayat Anggaran')

            ->description(function () {

                $history = $this->history();

                return count($history['rows']).' event · '.FormatAngkaJadiMataUang::rupiah($history['total']).' di luar Planning berjalan. Mengikuti filter dashboard; total mencakup seluruh halaman tabel.';

            })

            ->records(function (int $page, int|string $recordsPerPage, ?string $sortColumn, ?string $sortDirection) {

                $rows = collect($this->history()['rows']);

                if ($sortColumn !== null && in_array($sortColumn, ['name', 'project', 'unit', 'amount'], true)) {

                    $rows = $rows->sortBy($sortColumn, SORT_REGULAR, $sortDirection === 'desc');

                }

                abort_unless(in_array($recordsPerPage, [10, 25, 50, '10', '25', '50'], true), 422);

                return new LengthAwarePaginator($rows->forPage($page, (int) $recordsPerPage), $rows->count(), (int) $recordsPerPage, $page);

            })

            ->columns([

                TextColumn::make('name')->label('Event')->sortable()->description(fn (array $record) => 'Event #'.$record['event_id']),

                TextColumn::make('project')->label('Project / Unit')->sortable()->description(fn (array $record) => $record['unit']),

                TextColumn::make('amount')->label('Anggaran Nonaktif')->sortable()->formatStateUsing(fn ($state) => FormatAngkaJadiMataUang::rupiah($state)),

                TextColumn::make('status')->label('Status')->badge()->color('gray'),

            ])

            ->tap(fn (Table $table) => TableReadability::apply($table, textColumns: ['name', 'project'], optionalColumns: ['status']))

            ->recordActions([

                Action::make('inactive_sources')->label('Rincian Anggaran')->modalHeading('Sumber Anggaran Event Nonaktif')

                    ->modalSubmitAction(false)->modalCancelActionLabel('Tutup')->modalWidth('5xl')

                    ->modalContent(function (array $record) {

                        $history = $this->history();

                        abort_unless(isset($history['rows'][$record['key']]), 403);

                        $lines = BudgetStat::getBudgetStats(array_replace($history['filters'], ['include_non_active_events' => true]))

                            ->whereIn('id', $history['rows'][$record['key']]['budget_line_ids'])

                            ->with(['itemAnggaran', 'sumberDana'])->get();

                        return view('filament.widgets.anggaran.inactive-budget-sources', ['event' => $history['rows'][$record['key']], 'lines' => $lines]);

                    }),

            ])->paginated([10, 25, 50])->defaultPaginationPageOption(10);

    }

}
