<?php

namespace App\Livewire;

use App\Models\KategoriItemAnggaran;
use App\Models\Organization;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Leandrocfe\FilamentApexCharts\Widgets\ApexChartWidget;
use Filament\Support\RawJs;

class AnggaranPerKategoriChart extends ApexChartWidget
{
    protected static ?string $chartId = 'anggaranPerKategoriChart';

    protected static ?string $heading = 'Budget kategori overview';

    protected static ?string $subheading = 'Total budget per kategori';

    protected static ?int $sort = 3;

    // Sekarang filter ini adalah organization_id (string) atau '' untuk semua (khusus PLH/SUPER_ADMIN)
    public ?string $filter = '';

    protected string|int|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return Auth::user()->hasAnyRole(['KEPALA_UNIT', 'UNIT', 'PLH', 'SUPER_ADMIN']);
    }

    protected function getFilters(): ?array
    {
        $user = auth()->user();
        $isPrivileged = $user->hasAnyRole(['PLH', 'SUPER_ADMIN']);

        // Jika PLH/SUPER_ADMIN: tampilkan semua org + opsi semua
        if ($isPrivileged) {
            return [
                '' => 'Semua Organization',
            ] + Organization::query()
                ->whereNotIn('nama_organization', ['Executive Director', 'FO'])
                ->orderBy('nama_organization') // sesuaikan nama kolom (mis. "name")
                ->pluck('nama_organization', 'id')
                ->toArray();
        }

        // Jika bukan: hanya tampilkan org milik user
        $org = Organization::find($user->id_organization);

        return [
            (string) $user->id_organization => $org?->nama_organization ?? 'Organization Saya',
        ];
    }

    protected function getSubheading(): ?string
    {
        $user = auth()->user();
        $isPrivileged = $user->hasAnyRole(['PLH', 'SUPER_ADMIN']);

        if (! $isPrivileged) {
            $org = Organization::find($user->id_organization);
            $orgLabel = $org?->nama_organization ?? 'Organization Saya';
            return "Total budget per kategori - Org: {$orgLabel}";
        }

        if (blank($this->filter)) {
            return "Total budget per kategori - Org: Semua Organization";
        }

        $org = Organization::find($this->filter);
        $orgLabel = $org?->nama_organization ?? 'Organization tidak ditemukan';

        return "Total budget per kategori - Org: {$orgLabel}";
    }

    protected function getOptions(): array
    {
        $user = auth()->user();
        $isPrivileged = $user->hasAnyRole(['PLH', 'SUPER_ADMIN']);

        // Tentukan org yang dipakai untuk filter:
        // - Non-privileged: wajib org user
        // - Privileged: pakai pilihan filter; kalau '' berarti semua
        $effectiveOrgId = $isPrivileged
            ? (filled($this->filter) ? $this->filter : null)
            : $user->id_organization;

        $distribusiKategori = KategoriItemAnggaran::all()
            ->map(function ($kategori) use ($effectiveOrgId) {

                // Query relasi (opsional, tetap saya rapikan)
                $kategori->itemAnggaran()
                    ->whereHas('anggaranProgramKerja.programKerja', function ($q) use ($effectiveOrgId) {
                        if (! is_null($effectiveOrgId)) {
                            $q->where('id_organization', $effectiveOrgId);
                        }
                    })
                    ->with(['anggaranProgramKerja' => function ($q) use ($effectiveOrgId) {
                        if (! is_null($effectiveOrgId)) {
                            $q->whereHas('programKerja', fn($pk) => $pk->where('id_organization', $effectiveOrgId));
                        }
                    }]);

                // Hitung total nominal per kategori
                $totalQuery = DB::table('anggaran_program_kerja')
                    ->join('item_anggaran', 'anggaran_program_kerja.id_item_anggaran', '=', 'item_anggaran.id')
                    ->join('program_kerja', 'anggaran_program_kerja.id_program_kerja', '=', 'program_kerja.id')
                    ->where('item_anggaran.kategori_item_anggaran_id', $kategori->id)
                    ->when(! is_null($effectiveOrgId), function ($q) use ($effectiveOrgId) {
                        $q->where('program_kerja.id_organization', $effectiveOrgId);
                    });

                $total = $totalQuery->sum(DB::raw('q1_kuantitas * q2_frekuensi * q3_volume * harga_satuan'));

                return [
                    'name'  => $kategori->nama_kategori_item_anggaran,
                    'total' => (float) $total,
                ];
            })
            ->sortByDesc('total')
            ->values();

        $grandTotal = $distribusiKategori->sum('total');
        $formattedTotal = 'Rp ' . number_format($grandTotal, 0, ',', '.');

        static::$heading = "Budget Overview - Total: $formattedTotal";

        $labels = $distribusiKategori->pluck('name')->toArray();
        $counts = $distribusiKategori->pluck('total')->toArray();

        if (empty($labels)) {
            $labels = ['No Data'];
            $counts = [0];
        }

        return [
            'chart' => [
                'type' => 'bar',
                'height' => 500,
                'toolbar' => ['show' => false],
            ],
            'series' => [
                [
                    'name' => 'Total budget',
                    'data' => $counts,
                ],
            ],
            'xaxis' => [
                'categories' => $labels,
            ],
            'tooltip' => [
                'theme' => 'light',
            ],
        ];
    }

    protected function extraJsOptions(): ?RawJs
    {
        return RawJs::make(<<<'JS'
    {
        yaxis: {
            labels: {
                formatter: function (val) {
                    if (val >= 1000000000) {
                        return (val / 1000000000).toFixed(1).replace(/\.0$/, '') + ' M';
                    }
                    if (val >= 1000000) {
                        return (val / 1000000).toFixed(1).replace(/\.0$/, '') + ' jt';
                    }
                    if (val >= 1000) {
                        return (val / 1000).toFixed(1).replace(/\.0$/, '') + ' rb';
                    }
                    return val;
                }
            }
        },
        dataLabels: {
            enabled: true,
            formatter: function (val) {
                if (val >= 1000000000) {
                    return (val / 1000000000).toFixed(1).replace(/\.0$/, '') + ' M';
                }
                if (val >= 1000000) {
                    return (val / 1000000).toFixed(1).replace(/\.0$/, '') + ' jt';
                }
                if (val >= 1000) {
                    return (val / 1000).toFixed(1).replace(/\.0$/, '') + ' rb';
                }
                return val;
            },
            style: {
                fontSize: '10px',
            }
        },
        tooltip: {
            y: {
                formatter: function (val) {
                    return 'Rp ' + new Intl.NumberFormat('id-ID').format(val);
                }
            }
        }
    }
    JS);
    }
}
