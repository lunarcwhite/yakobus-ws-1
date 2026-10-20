<?php

namespace App\Utils\ScheduleConflict;

use App\Models\Organization;
use App\Models\ProgramKerja;
use App\Models\TanggalPelaksanaanKegiatan;
use App\Enums\StatusApproval;
use App\Utils\Cache\CacheStd;
use App\Utils\Budget\UnitBudgetPlafonGuard;
use Filament\Forms\Components\Select;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Utilities\Get;
use Illuminate\Support\HtmlString;

class OrganizationIssueModalFormHelper
{
    public static function schema(Organization $record): array
    {
        return [
            Select::make('category_issue')
                ->label('Kategori Isu Aturan Bisnis')
                ->options([
                    'renstra' => '1. Strategic Objective Yang Belum Terpenuhi',
                    'budget' => '2. Masalah budget / plafon',
                    'conflict' => '3. Program kerja / Project (Jadwal Kegiatan)',
                ])
                ->default('renstra')
                ->selectablePlaceholder(false)
                ->live(),

            Select::make('selected_project_id')
                ->label('Pilih Project')
                ->options(function () use ($record) {
                    $cacheKey = CacheStd::key('org_projects_diajukan_plh', $record->id);
                    return CacheStd::remember($cacheKey, function () use ($record) {
                        return ProgramKerja::where('id_organization', $record->id)
                            ->where('status_approval', StatusApproval::DIAJUKAN_KE_PLH)
                            ->pluck('nama_program_kerja', 'id')
                            ->toArray();
                    }, 10);
                })
                ->placeholder('Pilih salah satu project')
                ->live()
                ->visible(fn(Get $get) => $get('category_issue') === 'conflict'),

            Select::make('selected_kegiatan_id')
                ->label('Pilih Tanggal Pelaksanaan Kegiatan')
                ->options(function (Get $get) {
                    $projectId = $get('selected_project_id');
                    if (!$projectId) {
                        return [];
                    }
                    $cacheKey = CacheStd::key('project_kegiatans', $projectId);
                    return CacheStd::remember($cacheKey, function () use ($projectId) {
                        $project = ProgramKerja::find($projectId);
                        if (!$project) {
                            return [];
                        }
                        return $project->tanggalPelaksanaanKegiatan()
                            ->pluck('nama_kegiatan', 'id')
                            ->mapWithKeys(fn($name, $id) => [$id => $name ?: 'Kegiatan #' . $id])
                            ->toArray();
                    }, 10);
                })
                ->placeholder('Pilih salah satu kegiatan')
                ->live()
                ->visible(fn(Get $get) => $get('category_issue') === 'conflict' && !empty($get('selected_project_id'))),

            TextEntry::make('conflict_alert')
                ->hiddenLabel()
                ->state(function (Get $get) use ($record) {
                    $category = $get('category_issue');

                    if ($category === 'renstra') {
                        $result = OrganizationApprovalIssueChecker::execute(
                            organizationId: (int) $record->id,
                            status: [
                                StatusApproval::DIAJUKAN_KE_PLH,
                                StatusApproval::DIAPPROVE_PLH,
                            ]
                        );
                        $renstra = $result['issues']['renstra'] ?? [];

                        if (empty($renstra)) {
                            return new HtmlString("
                                <div style='padding:14px;border:1px solid #86efac;background:#f0fdf4;border-radius:12px;color:#166534;font-weight:700;'>
                                    ✅ Semua Strategic Objectives sudah terpenuhi.
                                </div>
                            ");
                        }

                        $renstraHtml = "
                            <div style='border-radius:12px;padding:16px;border-left:4px solid #f97316;background:linear-gradient(to right,#ffedd5,#ffffff);box-shadow:0 1px 3px rgba(0,0,0,0.08);margin-bottom:12px;'>
                                <div style='display:flex;align-items:center;gap:10px;'>
                                    <div style='width:32px;height:32px;border-radius:10px;background:#f97316;display:flex;align-items:center;justify-content:center;color:#fff;font-weight:900;'>!</div>
                                    <div style='font-size:14px;font-weight:900;color:#7c2d12;letter-spacing:0.04em;text-transform:uppercase;'>Strategic objectives yang belum memiliki project</div>
                                </div>
                            </div>
                            <div style='display:flex;flex-direction:column;gap:8px;'>
                        ";
                        foreach ($renstra as $idx => $item) {
                            $val = e($item);
                            $no = $idx + 1;
                            $renstraHtml .= "
                                <div style='background:#fff;border-radius:10px;padding:12px;border:1px solid #fdba74;box-shadow:0 1px 2px rgba(0,0,0,0.05);display:flex;gap:10px;align-items:flex-start;'>
                                    <div style='width:24px;height:24px;border-radius:999px;background:#ffedd5;color:#c2410c;display:flex;align-items:center;justify-content:center;font-size:12px;font-weight:800;flex:0 0 auto;'>
                                        {$no}
                                    </div>
                                    <div style='font-size:14px;color:#111827;font-weight:600;line-height:1.4;'>{$val}</div>
                                </div>
                            ";
                        }
                        $renstraHtml .= "</div>";
                        return new HtmlString($renstraHtml);
                    }

                    if ($category === 'budget') {
                        $budget = UnitBudgetPlafonGuard::check(
                            organizationId: (int) $record->id,
                            stretchPercent: 5.0
                        );

                        $status = $budget['status'] ?? 'ok';
                        $message = e($budget['message'] ?? '');
                        $totalFmt = e($budget['total']['idr'] ?? 'Rp 0');
                        $plafonFmt = e($budget['plafon']['idr'] ?? 'Rp 0');
                        $limitFmt = e($budget['limit']['idr'] ?? 'Rp 0');

                        $color = match ($status) {
                            'blocked' => ['accent' => '#dc2626', 'bg' => '#fee2e2', 'text' => '#7f1d1d'],
                            'warning' => ['accent' => '#ea580c', 'bg' => '#ffedd5', 'text' => '#7c2d12'],
                            default => ['accent' => '#16a34a', 'bg' => '#f0fdf4', 'text' => '#14532d']
                        };

                        $badgeHtml = "
                            <div style='border-radius:12px;padding:16px;border-left:4px solid {$color['accent']};background:linear-gradient(to right,{$color['bg']},#ffffff);box-shadow:0 1px 3px rgba(0,0,0,0.08);margin-bottom:12px;'>
                                <div style='display:flex;align-items:center;gap:10px;'>
                                    <div style='width:32px;height:32px;border-radius:10px;background:{$color['accent']};display:flex;align-items:center;justify-content:center;color:#fff;font-weight:900;'>!</div>
                                    <div style='font-size:14px;font-weight:900;color:{$color['text']};letter-spacing:0.04em;text-transform:uppercase;'>Analisis Plafon / Budget Unit</div>
                                </div>
                            </div>
                            <div style='background:#fff;border-radius:10px;padding:14px;border:1px solid #e5e7eb;box-shadow:0 1px 2px rgba(0,0,0,0.05);'>
                                <div style='font-size:14px;font-weight:bold;color:{$color['text']};margin-bottom:10px;'>Status: " . strtoupper($status) . "</div>
                                <div style='font-size:13px;color:#374151;margin-bottom:8px;'>{$message}</div>
                                <div style='display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-top:12px;font-size:12px;'>
                                    <div style='padding:8px;background:#f3f4f6;border-radius:6px;'>
                                        <span style='color:#6b7280;'>Plafon Unit:</span><br>
                                        <strong style='color:#111827;'>{$plafonFmt}</strong>
                                    </div>
                                    <div style='padding:8px;background:#f3f4f6;border-radius:6px;'>
                                        <span style='color:#6b7280;'>Total Pengajuan:</span><br>
                                        <strong style='color:#111827;'>{$totalFmt}</strong>
                                    </div>
                                </div>
                            </div>
                        ";
                        return new HtmlString($badgeHtml);
                    }

                    if ($category === 'conflict') {
                        $projectId = $get('selected_project_id');
                        $kegiatanId = $get('selected_kegiatan_id');

                        if (!$projectId) {
                            return new HtmlString("
                                <div style='padding:14px;border:1px solid #bfdbfe;background:#eff6ff;border-radius:12px;color:#1e40af;font-weight:700;'>
                                    💡 Silakan pilih Project terlebih dahulu.
                                </div>
                            ");
                        }

                        if (!$kegiatanId) {
                            return new HtmlString("
                                <div style='padding:14px;border:1px solid #bfdbfe;background:#eff6ff;border-radius:12px;color:#1e40af;font-weight:700;'>
                                    💡 Silakan pilih Kegiatan untuk memeriksa jadwal yang beririsan.
                                </div>
                            ");
                        }

                        $kegiatan = TanggalPelaksanaanKegiatan::find($kegiatanId);
                        if (!$kegiatan) {
                            return new HtmlString("
                                <div style='padding:14px;border:1px solid #fca5a5;background:#fef2f2;border-radius:12px;color:#991b1b;font-weight:700;'>
                                    ❌ Data kegiatan tidak ditemukan.
                                </div>
                            ");
                        }

                        $cacheKey = CacheStd::key('kegiatan_conflict_details', $kegiatanId);
                        $conflictResult = CacheStd::remember($cacheKey, function () use ($kegiatan) {
                            $checker = app(ScheduleConflictChecker::class);
                            return $checker->check(
                                event: $kegiatan,
                                bufferMinutes: 0,
                                allowedProgramStatuses: [
                                    StatusApproval::DIAJUKAN,
                                    StatusApproval::DIAPPROVE_KEPALA_UNIT,
                                    StatusApproval::DIAPPROVE_PLH,
                                    StatusApproval::DIAJUKAN_KE_PLH,
                                    StatusApproval::PENDING,
                                    StatusApproval::DIREJECT_KEPALA_UNIT,
                                    StatusApproval::DIREJECT_PLH,
                                ]
                            );
                        }, 10);

                        $hasConflict = $conflictResult['has_conflict'] ?? false;
                        $conflicts = $conflictResult['conflicts'] ?? [];

                        if (!$hasConflict || empty($conflicts)) {
                            return new HtmlString("
                                <div style='padding:14px;border:1px solid #86efac;background:#f0fdf4;border-radius:12px;color:#166534;font-weight:700;'>
                                    ✅ Tidak ada jadwal beririsan terdeteksi untuk kegiatan ini.
                                </div>
                            ");
                        }

                        $html = "<div style='display:flex;flex-direction:column;gap:10px;'>";
                        foreach ($conflicts as $idx => $c) {
                            $no = $idx + 1;
                            $label = e($c['label'] ?? '-');
                            $text = e($c['text'] ?? '-');
                            $color = $c['color'] ?? '#dc2626';

                            $html .= "
                                <div style='background:#fff;border-radius:10px;padding:14px;border:1px solid #fca5a5;box-shadow:0 1px 2px rgba(0,0,0,0.05);'>
                                    <div style='display:flex;align-items:center;gap:10px;margin-bottom:8px;'>
                                        <div style='width:24px;height:24px;border-radius:999px;background:#fee2e2;color:#991b1b;display:flex;align-items:center;justify-content:center;font-size:12px;font-weight:800;'>
                                            {$no}
                                        </div>
                                        <div style='font-weight:800;color:{$color};'>{$label}</div>
                                    </div>
                                    <div style='font-size:12px;color:#6b7280;line-height:1.5;'>{$text}</div>
                                </div>
                            ";
                        }
                        $html .= "</div>";
                        return new HtmlString($html);
                    }

                    return new HtmlString('');
                })
        ];
    }
}
