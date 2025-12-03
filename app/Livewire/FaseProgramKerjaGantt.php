<?php

namespace App\Livewire;

// use App\Filament\Resources\LinimasaProgramKerjas\Pages\ViewLinimasaProgramKerja;
use Carbon\Carbon;
use Filament\Support\RawJs;
// use Filament\Widgets\Concerns\InteractsWithPageTable;
use Leandrocfe\FilamentApexCharts\Widgets\ApexChartWidget;
// use App\Models\ProgramKerja;
use Illuminate\Database\Eloquent\Model;

class FaseProgramKerjaGantt extends ApexChartWidget
{
    // use InteractsWithPageTable;
    public ?Model $record = null;

    /**
     * Chart Id
     */
    protected static ?string $chartId = 'faseProgramKerjaGantt';

    /**
     * Widget Title
     */
    protected static ?string $heading = 'Linimasa';

    /**
     * Chart options (series, labels, types, size, animations...)
     * https://apexcharts.com/docs/options
     */
    protected int|string|array $columnSpan = 'full';

    // protected static ?int $contentHeight = 400; // Set height in pixels

    // protected function getTablePage(): string
    // {
    //     return ViewLinimasaProgramKerja::class;
    // }

    // protected function getOptions(): array
    // {
    //     // Fetch data
    //     $data = $this->getPageTableQuery()
    //         ->with(['programKerja', 'aktifitasKunci']) // Re-add eager loading just in case
    //         ->whereNotNull('rencana_mulai')
    //         ->whereNotNull('rencana_selesai')
    //         ->get() // Execute the query
    //         ->map(function ($item) {
    //             $activityList = $item->aktifitasKunci->pluck('aktivitas_kunci')->join(', ');
    //             $programName = '';

    //             return [
    //                 'x' => $programName . '^' . $item->id,
    //                 'y' => [
    //                     Carbon::parse($item->rencana_mulai)->startOfDay()->timestamp * 1000,
    //                     Carbon::parse($item->rencana_selesai)->endOfDay()->timestamp * 1000,
    //                 ],
    //                 'fillColor' => $item->status ? '#10B981' : '#3B82F6',
    //                 'customLabel' => $activityList ?: 'Tidak ada kegiatan',
    //             ];
    //         });

    //     return [
    //         'chart' => [
    //             'type' => 'rangeBar',
    //             'height' => 400,
    //         ],
    //         'plotOptions' => [
    //             'bar' => [
    //                 'horizontal' => true,
    //                 'barHeight' => '60%', // Adjusted for better spacing
    //                 'borderRadius' => 4,
    //             ],
    //         ],
    //         'series' => [
    //             [
    //                 'name' => 'Program',
    //                 'data' => $data->toArray(),
    //             ],
    //         ],
    //         'xaxis' => [
    //             'type' => 'datetime',
    //         ],
    //         'yaxis' => [
    //             'show' => true,
    //             'labels' => [
    //                 'style' => [
    //                     'maxWidth' => 200,
    //                     'fontSize' => '12px',
    //                 ],
    //                 // NOTE: We moved the formatter to extraJsOptions to handle the string splitting
    //             ],
    //         ],
    //         'grid' => [
    //             'xaxis' => ['lines' => ['show' => true]],
    //         ],
    //         'legend' => ['show' => false],
    //     ];
    // }


    protected function getOptions(): array
    {
        $programKerja = $this->record
            ->aktivitasKunci
            ->faseProgramKerja
            ->programKerja;

        // Semua linimasa
        $linimasa = $programKerja
            ->faseProgramKerja()
            ->with(['aktivitasKunci.linimasaProgramKerja.employee'])
            ->get()
            ->flatMap(fn($fase) => $fase->aktivitasKunci)
            ->flatMap(function ($aktiv) {
                return $aktiv->linimasaProgramKerja->map(function ($item) use ($aktiv) {
                    return [
                        'aktivitas_id'   => $aktiv->id,
                        'aktivitas_nama' => $aktiv->aktivitas_kunci,
                        'x'              => $aktiv->aktivitas_kunci . '^' . $item->id,
                        'y'              => [
                            Carbon::parse($item->rencana_mulai)->timestamp * 1000,
                            Carbon::parse($item->rencana_selesai)->timestamp * 1000,
                        ],
                        'customLabel'    => $item->kegiatan . ' — ' . ($item->employee->nama ?? ''),
                    ];
                });
            });

        // 👉 GROUP BY aktivitas_kunci
        $grouped = $linimasa->groupBy('aktivitas_id')->map(function ($items) {
            return [
                'name' => $items->first()['aktivitas_nama'],
                'data' => $items->values()->map(function ($i) {
                    return [
                        'x' => $i['x'],
                        'y' => $i['y'],
                        'customLabel' => $i['customLabel'],
                    ];
                })
            ];
        })->values();


        return [
            'chart' => [
                'type' => 'rangeBar',
                'height' => 250,
            ],
            'plotOptions' => [
                'bar' => [
                    'horizontal' => true,
                    'barHeight' => '40%',
                    'borderRadius' => 3,
                ],
            ],

            'series' => $grouped->toArray(), // <— SERIES SUDAH BERGROUP!
            'xaxis' => [
                'type' => 'datetime',
            ],
            'legend' => [
                'show' => true, // tampilkan legend (nama aktivitas)
                'position' => 'top',
            ],
        ];
    }


    protected function extraJsOptions(): ?RawJs
    {
        return RawJs::make(<<<'JS'
        {

            yaxis: {
                labels: {
                    formatter: function(val) {

                        if (typeof val === 'string' && val.includes('^')) {
                            return val.split('^')[0];
                        }
                        return val;
                    }
                }
            },

            dataLabels: {
                enabled: true,
                style: {
                    colors: ['#fff'],
                    fontSize: '12px',
                    fontWeight: 'bold',
                },
                formatter: function(val, opt) {
                    if (
                        opt.w.config.series[opt.seriesIndex] && 
                        opt.w.config.series[opt.seriesIndex].data[opt.dataPointIndex]
                    ) {
                        return opt.w.config.series[opt.seriesIndex].data[opt.dataPointIndex].customLabel;
                    }
                    return val;
                }
            },

            tooltip: {
                custom: function({series, seriesIndex, dataPointIndex, w}) {
                    var data = w.globals.initialSeries[seriesIndex].data[dataPointIndex];
                    var start = new Date(data.y[0]).toLocaleDateString('id-ID');
                    var end = new Date(data.y[1]).toLocaleDateString('id-ID');


                    var cleanName = data.x;
                    if(cleanName.includes('^')) {
                        cleanName = cleanName.split('^')[0];
                    }

                    return '<div style=\'padding: 10px; background: #fff; border: 1px solid #ddd; border-radius: 5px;\'>' +
                        '<div style=\'font-weight: bold; margin-bottom: 5px;\'>' + cleanName + '</div>' + 
                        '<div style=\'font-size: 12px; color: #666;\'>' + start + ' - ' + end + '</div>' +
                        '<div style=\'margin-top: 5px; color: #333;\'>Activity: ' + data.customLabel + '</div>' + 
                        '</div>';
                }
            }
        }
        JS);
    }
}
