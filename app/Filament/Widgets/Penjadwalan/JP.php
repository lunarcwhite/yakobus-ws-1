<?php

namespace App\Filament\Widgets\Penjadwalan;

use App\Models\Kelas;
use Carbon\Carbon;
use Filament\Forms\Components\Select;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Widgets\Widget;
use App\Models\PenjadwalanEfektif;
use App\Models\PenjadwalanHariLibur;
use App\Models\PenjadwalanHariPondasi;
use Carbon\CarbonPeriod;

class JP extends Widget implements HasForms
{
    use InteractsWithForms;

    protected string $view = 'filament.widgets.jp';

    protected string|int|array $columnSpan = 'full';

    public array $data = [
        'kelas_id' => null,
    ];

    public ?Kelas $kelas = null;

    public array $durasi = [
        'sekolah' => null,
        'pembelajaran' => null,
        'istirahat_total' => 0,
        'sekolah_bersih' => null,
        'pembelajaran_bersih' => null,
        'istirahat_rows' => [], // [ ['label'=>'Istirahat 1','mulai'=>'08:40','selesai'=>'09:05','durasi'=>25], ... ]
    ];

    public array $kalkulasi = [
        'hari_efektif' => 0,
        'jp_total_sekolah' => 0.0,
        'jp_total_pembelajaran' => 0.0,
        'sisa_jp' => 0.0,
    ];



    public function mount(): void
    {
        $orgId = auth()->user()->id_organization;

        $defaultKelasId = Kelas::query()
            ->where('id_organization', $orgId)
            ->orderBy('nama_kelas')
            ->value('id');

        $this->form->fill([
            'kelas_id' => $defaultKelasId,
        ]);

        $this->loadKelas();
    }

    protected function getFormSchema(): array
    {
        $orgId = auth()->user()->id_organization;

        return [
            Select::make('kelas_id')
                ->label('Kelas')
                ->options(
                    fn() => Kelas::query()
                        ->where('id_organization', $orgId)
                        ->orderBy('nama_kelas')
                        ->pluck('nama_kelas', 'id')
                        ->toArray()
                )
                ->live()
                ->afterStateUpdated(fn() => $this->loadKelas()),
        ];
    }

    protected function getFormStatePath(): string
    {
        return 'data';
    }

    private function loadKelas(): void
    {
        $kelasId = $this->data['kelas_id'] ?? null;

        $this->kelas = $kelasId
            ? Kelas::query()->with('jamIstirahat')->find($kelasId)
            : null;

        $this->calcDurasi();

        $this->calcHariEfektifDanJp();
    }


    private function minutesDiff(?string $mulai, ?string $selesai): int
    {
        if (! $mulai || ! $selesai) return 0;

        $m = Carbon::parse($mulai);
        $s = Carbon::parse($selesai);

        $diff = $m->diffInMinutes($s, false);

        // antisipasi kalau jam selesai lewat tengah malam / input kebalik
        return $diff > 0 ? $diff : 0;
    }

    private function calcDurasi(): void
    {
        $kelas = $this->kelas;

        if (! $kelas) {
            $this->durasi = [
                'sekolah' => null,
                'pembelajaran' => null,
                'istirahat_total' => 0,
                'sekolah_bersih' => null,
                'pembelajaran_bersih' => null,
                'istirahat_rows' => [],
            ];
            return;
        }

        $durasiSekolah = $this->minutesDiff($kelas->jam_mulai_sekolah, $kelas->jam_selesai_sekolah);
        $durasiPembelajaran = $this->minutesDiff($kelas->jam_efektif_mulai_pembelajaran, $kelas->jam_efektif_selesai_pembelajaran);

        $rows = [];
        $totalIstirahat = 0;

        foreach ($kelas->jamIstirahat ?? [] as $i => $ist) {
            $d = $this->minutesDiff($ist->jam_mulai, $ist->jam_selesai);
            $totalIstirahat += $d;

            $rows[] = [
                'label' => 'Istirahat ' . ($i + 1),
                'mulai' => $ist->jam_mulai,
                'selesai' => $ist->jam_selesai,
                'durasi' => $d,
            ];
        }

        $this->durasi = [
            'sekolah' => $durasiSekolah,
            'pembelajaran' => $durasiPembelajaran,
            'istirahat_total' => $totalIstirahat,
            'sekolah_bersih' => max(0, $durasiSekolah - $totalIstirahat),
            'pembelajaran_bersih' => max(0, $durasiPembelajaran - $totalIstirahat),
            'istirahat_rows' => $rows,
        ];
    }

    private function calcHariEfektifDanJp(): void
    {
        $orgId = auth()->user()->id_organization;

        // Hari kalender/efektif dari tabel penjadwalan_efektif (sesuai Tahap 1 kamu)
        $hariEfektif = PenjadwalanEfektif::query()
            ->where('id_unit', $orgId)
            ->distinct('tanggal_mulai')
            ->count('tanggal_mulai');

        $nationalDates = PenjadwalanHariLibur::query()
            ->get(['start_date', 'end_date'])
            ->flatMap(function ($row) {
                $start = Carbon::parse($row->start_date)->startOfDay();
                $end   = Carbon::parse($row->end_date ?? $row->start_date)->startOfDay();

                return collect(CarbonPeriod::create($start, $end))
                    ->map(fn($d) => $d->toDateString());
            })
            ->unique()
            ->count();

        $foundationDates = PenjadwalanHariPondasi::query()
            ->get(['start_date', 'end_date'])
            ->flatMap(function ($row) {
                $start = Carbon::parse($row->start_date)->startOfDay();
                $end   = Carbon::parse($row->end_date ?? $row->start_date)->startOfDay();

                return collect(CarbonPeriod::create($start, $end))
                    ->map(fn($d) => $d->toDateString());
            })
            ->unique()
            ->count();

        $hariEfektifSekolah = max(0, $hariEfektif - ($nationalDates + $foundationDates));

        // JP total (desimal)
        $durasiPerJp = (int) ($this->kelas?->durasi_per_jp ?? 0);
        $durasiPerJp = $durasiPerJp > 0 ? $durasiPerJp : 1;

        $jpPerHariSekolah = ($this->durasi['sekolah_bersih'] ?? 0) / $durasiPerJp;
        $jpPerHariBelajar = ($this->durasi['pembelajaran_bersih'] ?? 0) / $durasiPerJp;

        $jpTotalSekolah = $hariEfektifSekolah * $jpPerHariSekolah;
        $jpTotalBelajar = $hariEfektifSekolah * $jpPerHariBelajar;

        $this->kalkulasi = [
            'hari_efektif' => $hariEfektifSekolah,
            'jp_total_sekolah' => (float) $jpTotalSekolah,
            'jp_total_pembelajaran' => (float) $jpTotalBelajar,
            'sisa_jp' => (float) max(0, $jpTotalSekolah - $jpTotalBelajar),
        ];
    }
}
