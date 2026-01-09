<?php

namespace App\Filament\Widgets;

use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;
use App\Models\TujuanStrategis;
use Filament\Tables\Columns\TextColumn;
use Filament\Actions\Action;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\HtmlString;

class TujuanStrategisDetailWidget extends BaseWidget
{
    protected int | string | array $columnSpan = 'full';

    protected static ?string $heading = 'Distribusi Strategic objectives'; // More succinct heading

    protected static ?int $sort = 2;

    public static function canView(): bool
    {
        return Auth::user()->hasAnyRole(['PLH', 'SUPER_ADMIN', 'KEPALA_UNIT', 'UNIT']);
    }

    public function table(Table $table): Table
    {
        $user = Auth::user();
        $isPlh = $user->hasRole('PLH');
        $isSuperAdmin = $user->hasRole('SUPER_ADMIN');

        return $table
            ->query(
                fn() =>
                TujuanStrategis::query()
                    ->withCount(['programKerja' => function ($query) use ($user, $isPlh, $isSuperAdmin) {
                        if (!$isPlh && !$isSuperAdmin) {
                            $query->where('id_organization', $user->id_organization);
                        }
                    }])
                    ->when($isPlh || $isSuperAdmin, function ($query) {
                        $query->with(['programKerja.organization' => function ($q) {
                            $q->select('id', 'nama_organization');
                        }]);
                    })
                    ->orderByDesc('program_kerja_count')
            )

            ->searchable(false)
            ->columns([
                TextColumn::make('tujuan_strategis')
                    ->label('Strategic objectives')
                    ->searchable()
                    ->sortable()
                    ->wrap()
                    ->weight('semibold'),

                TextColumn::make('program_kerja_count')
                    ->label('Jumlah project')
                    ->alignCenter()
                    ->badge()
                    ->color(fn(int $state): string => match (true) {
                        $state === 0 => 'danger',
                        $state < 3 => 'warning',
                        $state > 3 => 'success',
                        default => 'primary',
                    })
                    ->icon(fn(int $state): string => $state > 0 ? 'heroicon-m-check-circle' : 'heroicon-m-x-circle')
                    // Tooltip untuk preview cepat
                    ->tooltip(function (TujuanStrategis $record) use ($isPlh, $isSuperAdmin): ?string {
                        if (!$isPlh && !$isSuperAdmin) {
                            return null;
                        }

                        if ($record->program_kerja_count === 0) {
                            return null;
                        }

                        $distribution = $record->programKerja
                            ->groupBy('id_organization')
                            ->map(function ($items) {
                                return ($items->first()->organization->nama_organization ?? 'Unknown') . ': ' . $items->count() . ' project, ';
                            })
                            ->take(3)
                            ->join("\n");

                        $remaining = $record->programKerja->groupBy('id_organization')->count();

                        if ($remaining > 3) {
                            $distribution .= "\n\n+" . ($remaining - 3) . " unit/division lainnya\n(Klik untuk melihat semua)";
                        }

                        return new HtmlString($distribution);
                    })
                    ->action(
                        Action::make('viewDistribution')
                            ->icon('heroicon-m-chart-bar-square')
                            ->iconButton()
                            ->tooltip('Lihat distribusi lengkap')
                            ->modalHeading(fn(TujuanStrategis $record) => 'Distribusi Strategic Objectives: ' . $record->tujuan_strategis)
                            ->modalContent(function (TujuanStrategis $record): HtmlString {
                                // $isDark = '<script>document.documentElement.classList.contains("dark")</script>';

                                // // Contoh conditional styling
                                // $bgColor = $isDark ? '#1f2937' : '#f9fafb';

                                $distribution = $record->programKerja
                                    ->groupBy('id_organization')
                                    ->map(function ($items) {
                                        return [
                                            'nama' => $items->first()->organization->nama_organization ?? 'Unknown',
                                            'count' => $items->count(),
                                            'percentage' => 0
                                        ];
                                    })
                                    ->sortByDesc('count');

                                $total = $record->program_kerja_count;
                                $distribution = $distribution->map(function ($item) use ($total) {
                                    $item['percentage'] = $total > 0 ? round(($item['count'] / $total) * 100, 1) : 0;
                                    return $item;
                                });

                                // Inline CSS
                                $html = '<div style="display: flex; flex-direction: column; gap: 0.75rem;">';

                                foreach ($distribution as $dist) {
                                    $html .= '<div style="border: 1px solid #e5e7eb; border-radius: 0.5rem; padding: 1rem; background-color: #f9fafb; transition: background-color 0.15s ease-in-out;" onmouseover="this.style.backgroundColor=\'#f3f4f6\'" onmouseout="this.style.backgroundColor=\'#f9fafb\'">';

                                    $html .= '<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.5rem;">';
                                    $html .= '<span style="font-weight: 600; color: #111827;">' . e($dist['nama']) . '</span>';
                                    $html .= '<span style="font-size: 1.25rem; font-weight: 700; color: #2563eb;">' . $dist['count'] . '</span>';
                                    $html .= '</div>';

                                    $html .= '<div style="width: 100%; background-color: #e5e7eb; border-radius: 9999px; height: 0.625rem; overflow: hidden;">';
                                    $html .= '<div style="background: linear-gradient(to right, #3b82f6, #2563eb); height: 0.625rem; border-radius: 9999px; transition: width 0.3s ease; width: ' . $dist['percentage'] . '%;"></div>';
                                    $html .= '</div>';

                                    $html .= '<div style="font-size: 0.875rem; color: #4b5563; margin-top: 0.375rem; display: flex; justify-content: space-between;">';
                                    $html .= '<span>' . $dist['percentage'] . '% dari total</span>';
                                    $html .= '<span>' . $dist['count'] . ' project</span>';
                                    $html .= '</div>';

                                    $html .= '</div>';
                                }

                                // Summary box
                                $html .= '<div style="margin-top: 1rem; padding: 1rem; background: linear-gradient(to right, #eff6ff, #eef2ff); border-radius: 0.5rem; border: 1px solid #bfdbfe;">';
                                $html .= '<div style="display: flex; align-items: flex-start; gap: 0.75rem;">';
                                $html .= '<svg style="width: 1.5rem; height: 1.5rem; color: #2563eb; margin-top: 0.125rem; flex-shrink: 0;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path></svg>';
                                $html .= '<div>';
                                $html .= '<div style="font-weight: 700; font-size: 1.125rem; color: #1e3a8a;">' . $total . ' Total Project</div>';
                                $html .= '<div style="font-size: 0.875rem; color: #1d4ed8; margin-top: 0.125rem;">Tersebar di ' . $distribution->count() . ' unit/division</div>';
                                $html .= '</div>';
                                $html .= '</div>';
                                $html .= '</div>';

                                $html .= '</div>';

                                return new HtmlString($html);
                            })
                            ->modalSubmitAction(false)
                            ->modalCancelActionLabel('Tutup')
                            ->visible(fn(TujuanStrategis $record) => ($isPlh || $isSuperAdmin) && $record->program_kerja_count > 0)
                    ),
            ])
            ->defaultSort('program_kerja_count', 'desc')
            ->paginated([10, 25, 50]);
    }
}
