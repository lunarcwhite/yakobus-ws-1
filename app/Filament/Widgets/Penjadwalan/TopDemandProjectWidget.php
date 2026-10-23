<?php

namespace App\Filament\Widgets\Penjadwalan;

use App\Models\Kelas;
use App\Models\Organization;
use App\Models\TanggalPelaksanaanKegiatan;
use App\Utils\Penjadwalan\JpCalculator;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Filament\Widgets\Concerns\InteractsWithPageFilters;

class TopDemandProjectWidget extends TableWidget
{
    use HasPageShield;
    use InteractsWithPageFilters;

    protected static ?string $chartId = 'TopDemandProjectWidget';

    protected static ?int $sort = 4;
    protected int | string | array $columnSpan = 'full';
    protected static ?string $heading = 'Daftar Event & Kebutuhan JP per Kelas';

    protected string $view = 'filament.widgets.custom-table-widget';

    public function getTable(): Table
    {
        if (! isset($this->table)) {
            $this->table = $this->table($this->makeTable());
        }

        return $this->table;
    }

    public function __get($property): mixed
    {
        if ($property === 'filters') {
            return $this->pageFilters ?? [];
        }

        if ($property === 'table') {
            return $this->getTable();
        }

        return parent::__get($property);
    }

    public function table(Table $table): Table
    {
        $user = auth()->user();
        $jpService = app(JpCalculator::class);

        $orgId = $this->filters['organization_id'] ?? $this->filters['id_organization'] ?? null;

        if ($orgId === '') {
            $orgId = null;
        } elseif ($orgId === null && !$user->hasAnyRole(['PLH', 'SUPER_ADMIN'])) {
            $orgId = $user->organizationId();
        }

        // Ambil kelas yang sesuai filter organization
        $kelasQuery = Kelas::query()->orderBy('nama_kelas');
        if ($orgId !== null) {
            $kelasQuery->where('id_organization', $orgId);
        }
        $kelasList = $kelasQuery->get();
        $studentJenjangIds = $kelasList->pluck('id_jenjang')->filter()->unique()->toArray();

        $allIds = [];
        $allClassesMap = [];
        $allClassesJpMap = [];
        $tahunPelajaran = $this->filters['tahun_pelajaran'] ?? null;

        if (!empty($studentJenjangIds)) {
            // Ambil semua TanggalPelaksanaanKegiatan aktif
            $eventsQuery = TanggalPelaksanaanKegiatan::query()
                ->where('is_active', 1)
                ->doesntHave('excludeFromCalculateJp')
                ->whereHas('programKerja.kategoriOutcome.penjadwalanKategori', fn($q) => $q->where('priority', '!=', 1));

            if ($tahunPelajaran) {
                $eventsQuery->withoutGlobalScope(\App\Models\Scopes\ActiveTahunPelajaranScope::class)
                    ->whereHas('programKerja', function ($q) use ($tahunPelajaran) {
                        $q->withoutGlobalScope(\App\Models\Scopes\ActiveTahunPelajaranScope::class)
                          ->where('id_tahun_pelajaran', $tahunPelajaran);
                    });
            }

            $events = $eventsQuery
                ->with([
                    'sasaranPeserta',
                    'programKerja.organization',
                    'tanggalFrekuensiPelaksanaanProject',
                    'biWeeklyDates'
                ])
                ->get();

            $eventDemands = [];

            foreach ($events as $event) {
                // Cari kelas dengan target jenjang untuk menghitung JP demand
                $eventClasses = $kelasList->filter(fn($k) => $event->sasaranPeserta->contains('id_jenjang', $k->id_jenjang));

                // Cari demand JP tertinggi yang disebabkan oleh event ini pada salah satu kelas
                $maxJp = 0;
                $targetClassNames = [];
                $classesJpList = [];
                foreach ($eventClasses as $k) {
                    $totalMenit = $jpService->hitungTotalMenitEvent($event);
                    $jpDemand = $k->durasi_per_jp > 0 ? ($totalMenit / $k->durasi_per_jp) : 0;
                    if ($jpDemand > $maxJp) {
                        $maxJp = $jpDemand;
                    }
                    $targetClassNames[] = $k->nama_kelas;
                    $classesJpList[] = $k->nama_kelas . ': ' . round($jpDemand, 1) . ' JP';
                }

                if ($maxJp > 0) {
                    $eventDemands[] = [
                        'id' => $event->id,
                        'max_jp' => $maxJp,
                        'classes' => $targetClassNames,
                        'classes_jp' => $classesJpList,
                    ];
                }
            }

            // Urutkan berdasarkan demand JP terbesar
            usort($eventDemands, fn($a, $b) => $b['max_jp'] <=> $a['max_jp']);

            $allIds = array_column($eventDemands, 'id');
            $allClassesMap = array_column($eventDemands, 'classes', 'id');
            $allClassesJpMap = array_column($eventDemands, 'classes_jp', 'id');
        }

        $query = TanggalPelaksanaanKegiatan::query()
            ->with(['programKerja.organization']);

        if (!empty($allIds)) {
            $idsString = implode(',', $allIds);
            $query->whereIn('id', $allIds)
                ->orderByRaw("FIELD(id, {$idsString})");
        } else {
            $query->whereRaw('1 = 0');
        }

        return $table
            ->query($query)
            ->columns([
                Tables\Columns\TextColumn::make('nama_kegiatan')
                    ->searchable()
                    ->wrap()
                    ->label('Nama Event')
                    ->weight('bold'),

                Tables\Columns\TextColumn::make('programKerja.nama_program_kerja')
                    ->wrap()
                    ->label('Project'),

                Tables\Columns\TextColumn::make('programKerja.organization.nama_organization')
                    ->label('Unit / Divisi'),

                Tables\Columns\TextColumn::make('kelas_target')
                    ->label('Kelas Target')
                    ->listWithLineBreaks()
                    ->bulleted()
                    ->limitList(3)
                    ->expandableLimitedList()
                    ->state(fn($record) => $allClassesMap[$record->id] ?? []),

                Tables\Columns\TextColumn::make('demand_jp_per_kelas')
                    ->label('Demand JP per Kelas')
                    ->listWithLineBreaks()
                    ->bulleted()
                    ->limitList(3)
                    ->expandableLimitedList()
                    ->state(fn($record) => $allClassesJpMap[$record->id] ?? []),
            ])
            ->tap(fn (Table $table) => \App\Filament\Tables\TableReadability::apply(
                $table,
                textColumns: ['nama_kegiatan', 'programKerja.nama_program_kerja', 'programKerja.organization.nama_organization', 'kelas_target', 'demand_jp_per_kelas'],
                optionalColumns: ['programKerja.nama_program_kerja'],
            ))
            ->filters([])
            ->paginated([5, 10, 25, 50])
            ->defaultPaginationPageOption(5);
    }
}
