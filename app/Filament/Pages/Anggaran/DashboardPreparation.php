<?php

namespace App\Filament\Pages\Anggaran;

use App\Filament\Tables\HeaderActionGroup;
use App\Filament\Tables\TableReadability;
use App\Models\Organization;
use App\Models\TahunPelajaran;
use App\Services\Budget\PreparationBudgetReport;
use App\Utils\Database\QueryUtils;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Pages\Dashboard\Concerns\HasFiltersForm;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Pagination\LengthAwarePaginator;
use UnitEnum;

class DashboardPreparation extends Page implements HasTable
{
    use HasFiltersForm, InteractsWithTable {
        HasFiltersForm::updatedFilters as persistUpdatedFilters;
        HasFiltersForm::normalizeTableFilterValuesFromQueryString insteadof InteractsWithTable;
    }

    protected static string|BackedEnum|null $navigationIcon = Heroicon::Banknotes;

    protected static ?string $navigationLabel = 'Dashboard Preparation';

    protected static ?string $title = 'Dashboard Preparation';

    protected static string|UnitEnum|null $navigationGroup = 'Anggaran';

    protected string $view = 'filament.pages.anggaran.dashboard-preparation';

    private ?array $reportCache = null;

    private ?string $reportContext = null;

    public static function canAccess(): bool
    {
        return config('budget.preparation_dashboard_enabled', false) && (auth()->user()?->hasAnyRole(PreparationBudgetReport::ROLES) ?? false);
    }

    public static function shouldRegisterNavigation(): bool
    {
        return static::canAccess();
    }

    public function filtersForm(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Cakupan Planning dan Preparation')->columns(3)->schema([
                Select::make('tahun_pelajaran')->label('Tahun Pelajaran')->required()
                    ->options(fn () => TahunPelajaran::withoutGlobalScopes()->orderByDesc('id')->pluck('tahun_pelajaran', 'id'))
                    ->default(fn () => TahunPelajaran::currentId())->selectablePlaceholder(false)->live(),
                Select::make('organization_id')->label('Unit / Divisi')->placeholder('Semua unit yang dapat diakses')
                    ->options(function () {
                        $query = Organization::query();
                        $allowed = QueryUtils::getAllowedOrganizationIds();
                        if ($allowed !== null) {
                            $query->whereIn('id', $allowed);
                        }

                        return $query->orderBy('nama_organization')->pluck('nama_organization', 'id');
                    })->live(),
                TextInput::make('search')->label('Cari project / unit')->maxLength(200)->live(debounce: 500),
                Toggle::make('only_approved_plh')->label('Project Approved Executive Director')->default(true)->live()
                    ->helperText('Menyaring project; honor di luar project mengikuti unit dan tahun pelajaran.'),
                Toggle::make('strict_planning')->label('Approved Planning')->default(false)->live()
                    ->helperText('Hanya nominal Planning dari proposal disetujui. Pengajuan Preparation tetap ditampilkan seluruh status.'),
            ])->columnSpanFull(),
        ]);
    }

    public function updatedFilters(): void
    {
        $this->persistUpdatedFilters();
        $this->reportCache = null;
        if (isset($this->table)) {
            $this->resetPage($this->getTablePaginationPageName());
            $this->flushCachedTableRecords();
        }
    }

    public function preparationReport(): array
    {
        $context = serialize([$this->filters, auth()->id(), session('active_role'), session('simulated_role'), session('simulated_org_id')]);
        if ($this->reportContext !== $context) {
            $this->reportCache = null;
            $this->reportContext = $context;
        }

        return $this->reportCache ??= app(PreparationBudgetReport::class)->build($this->filters ?? []);
    }

    public function exportUrl(string $format): string
    {
        abort_unless(in_array($format, ['pdf', 'excel'], true), 404);
        $filters = app(PreparationBudgetReport::class)->filters($this->filters ?? []);

        return route('budget.preparation.export', array_merge($filters, ['format' => $format]));
    }

    public function table(Table $table): Table
    {
        $money = fn (string $name, string $label) => TextColumn::make($name)->label($label)->numeric(decimalPlaces: 2, decimalSeparator: ',', thousandsSeparator: '.')->sortable();

        return $table->heading('Planning vs pengajuan Preparation per project / sumber honor')
            ->description('Total kartu dan ekspor mencakup seluruh hasil filter, bukan hanya halaman tabel yang sedang dibuka.')
            ->records(function (int $page, int|string $recordsPerPage, ?string $sortColumn, ?string $sortDirection) {
                $rows = collect($this->preparationReport()['groups']);
                $sortable = ['name', 'planning', 'preparation', 'received', 'difference', 'operational', 'honor', 'cash', 'transfer', 'honor_paid', 'approved', 'waiting', 'rejected', 'approved_unreceived'];
                if ($sortColumn !== null && in_array($sortColumn, $sortable, true)) {
                    $rows = $rows->sortBy($sortColumn, SORT_REGULAR, $sortDirection === 'desc');
                }
                abort_unless(in_array($recordsPerPage, [10, 25, 50, '10', '25', '50'], true), 422);
                $perPage = (int) $recordsPerPage;

                return new LengthAwarePaginator($rows->forPage($page, $perPage), $rows->count(), $perPage, $page);
            })
            ->columns([
                TextColumn::make('name')->label('Project / Sumber Honor')->sortable()
                    ->description(fn (array $record) => $record['unit'].($record['investment'] ? ' · Investasi' : '')),
                $money('planning', 'Planning'),
                $money('preparation', 'Preparation / Diajukan'),
                $money('received', 'Diterima / Dibayarkan'),
                $money('difference', 'Selisih Pengajuan − Penerimaan'),
                $money('operational', 'Pengajuan Operasional'),
                $money('honor', 'Pengajuan Honor'),
                $money('cash', 'Cash Diambil'),
                $money('transfer', 'Transfer Bertanggal Pembayaran'),
                $money('honor_paid', 'Honor Dibayarkan (Proporsional)'),
                $money('approved', 'Disetujui Finance'),
                $money('waiting', 'Draft / Menunggu Persetujuan'),
                $money('rejected', 'Ditolak'),
                $money('approved_unreceived', 'Disetujui Belum Diterima'),
            ])
            ->tap(fn (Table $table) => TableReadability::apply($table, textColumns: ['name'], optionalColumns: ['operational', 'honor', 'cash', 'transfer', 'honor_paid', 'approved', 'waiting', 'rejected', 'approved_unreceived']))
            ->headerActions([
                HeaderActionGroup::make('Ekspor / Cetak', [
                    Action::make('preparation_pdf')->label('Cetak PDF')->url(fn () => $this->exportUrl('pdf'))->openUrlInNewTab(),
                    Action::make('preparation_excel')->label('Export Excel')->url(fn () => $this->exportUrl('excel'))->openUrlInNewTab(),
                ]),
            ])
            ->recordActions([
                Action::make('preparation_sources')->label('Rincian Sumber')->modalHeading('Rincian Planning dan Preparation')
                    ->modalSubmitAction(false)->modalCancelActionLabel('Tutup')->modalWidth('7xl')
                    ->modalContent(function (array $record) {
                        $report = $this->preparationReport();
                        abort_unless(isset($report['groups'][$record['key']]), 403);

                        return view('filament.pages.anggaran.preparation-sources', [
                            'group' => $report['groups'][$record['key']],
                            'sources' => collect($report['sources'])->where('group_key', $record['key']),
                            'planning' => collect($report['planning_lines'])->where('group_key', $record['key']),
                        ]);
                    }),
            ])->paginated([10, 25, 50])->defaultPaginationPageOption(10);
    }
}
