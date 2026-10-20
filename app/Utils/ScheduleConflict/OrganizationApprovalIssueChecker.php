<?php

namespace App\Utils\ScheduleConflict;

use App\Enums\StatusApproval;
use App\Models\PenjadwalanAktivitas;
use App\Models\TanggalPelaksanaanKegiatan;
use App\Models\TujuanStrategis;
use App\Utils\Budget\UnitBudgetPlafonGuard;

class OrganizationApprovalIssueChecker
{
    /**
     * @param  StatusApproval|array<int, StatusApproval>  $status
     */
    public static function execute(int $organizationId, StatusApproval|array $status, ?int $tahun = null): array
    {
        // normalize status => array<int>
        $statuses = is_array($status) ? $status : [$status];
        $statusValues = collect($statuses)
            ->filter(fn($x) => $x instanceof StatusApproval)
            ->map(fn(StatusApproval $s) => $s->value)
            ->values()
            ->all();

        $version = \App\Utils\Cache\CacheStd::getCacheVersion($organizationId);
        $cacheKey = 'org_issues_' . $organizationId . '_' . ($tahun ?? 'all') . '_' . implode('_', $statusValues) . '_' . $version;

        return \App\Utils\Cache\CacheStd::remember($cacheKey, function () use ($organizationId, $tahun, $statusValues, $statuses) {


            /**
             * 1) Cek plafon
             */
            $plafonCheck = UnitBudgetPlafonGuard::check(
                organizationId: $organizationId,
                tahun: $tahun,
                stretchPercent: 5.0,
            );

            /**
             * 2) Schedule conflicts (Proker-Event + Aktivitas)
             */
            $mySchedules = TanggalPelaksanaanKegiatan::query()
                ->whereHas(
                    'programKerja',
                    fn($q) => $q
                        ->where('id_organization', $organizationId)
                        ->when(!empty($statusValues), fn($qq) => $qq->whereIn('status_approval', $statusValues))
                )
                ->with([
                    'programKerja.kategoriOutcome.penjadwalanKategori',
                    'sasaranPeserta.jenjang',
                    'programKerja:id,nama_program_kerja,status_approval,id_organization',
                ])
                ->get();

            $activities = PenjadwalanAktivitas::query()
                ->where('created_by', $organizationId)
                ->with([
                    'kategori_relation',
                    'sasaranPesertaEvent.jenjang',
                    'unit',
                    'biWeeklyDatesEvent',
                ])
                ->get();

            $issues = [
                'schedule' => [
                    'has_conflict' => false,
                    'conflicts' => [], // flat conflicts v2
                ],
                'renstra' => [],
                'budget' => $plafonCheck,
            ];

            $checker = app(ScheduleConflictChecker::class);
            $allConflicts = [];

            // Proker-event conflicts (dengan status scopes)
            foreach ($mySchedules as $event) {
                $res = $checker->check(
                    event: $event,
                    bufferMinutes: 0,
                    allowedProgramStatuses: $statuses // bisa multi status
                );

                foreach (($res['conflicts'] ?? []) as $c) {
                    if (is_array($c)) {
                        $c['kegiatan_id'] = $event->id;
                        $c['project_id'] = $event->programKerja?->id;
                        $allConflicts[] = $c;
                    }
                }
            }

            // Aktivitas conflicts (aktivitas vs aktivitas + vs proker-event sesuai status scopes)
            foreach ($activities as $act) {
                $res = $checker->checkActivity(
                    activity: $act,
                    bufferMinutes: 0,
                    allowedProgramStatuses: $statuses // filter proker-event kandidat berdasarkan status
                );

                foreach (($res['conflicts'] ?? []) as $c) {
                    if (is_array($c)) {
                        $c['activity_id'] = $act->id;
                        $allConflicts[] = $c;
                    }
                }
            }

            $allConflicts = self::dedupConflicts($allConflicts);

            $issues['schedule'] = [
                'has_conflict' => count($allConflicts) > 0,
                'conflicts' => $allConflicts,
            ];

            /**
             * 3) Renstra missing (mengikuti status scopes yang sama)
             */
            $missingRenstra = TujuanStrategis::whereDoesntHave(
                'programKerja',
                fn($q) => $q
                    ->where('id_organization', $organizationId)
                    ->when(!empty($statusValues), fn($qq) => $qq->whereIn('status_approval', $statusValues))
            )
                ->pluck('tujuan_strategis')
                ->unique()
                ->values()
                ->all();

            $issues['renstra'] = $missingRenstra;

            /**
             * 4) Total issues (tanpa budget)
             */
            $total = count($issues['schedule']['conflicts']) + count($issues['renstra']);

            return [
                'total' => $total,
                'issues' => $issues,
            ];
        }, 10080);
    }

    public static function dedupConflicts(array $conflicts): array
    {
        $seen = [];
        $out = [];

        foreach ($conflicts as $c) {
            $key = implode('|', [
                $c['source_type'] ?? '',
                $c['source_id'] ?? '',
                $c['participant_jenjang_id'] ?? '',
                $c['label'] ?? '',
                $c['text'] ?? '',
            ]);

            if (isset($seen[$key])) continue;

            $seen[$key] = true;
            $out[] = $c;
        }

        return $out;
    }

    public static function executePaginatedCached(int $organizationId, StatusApproval|array $status, int $page = 1, int $perPage = 20, int $maxItems = 20, ?int $tahun = null): array
    {
        $raw = self::execute($organizationId, $status, $tahun);

        $issues = $raw['issues'] ?? [];
        $conflicts = $issues['schedule']['conflicts'] ?? [];
        $renstra = $issues['renstra'] ?? [];

        // Group ALL conflicts first by type
        $groups = [
            'holiday' => [],
            'foundation' => [],
            'school_hours' => [],
            'event' => [],
            'other' => [],
        ];

        foreach ($conflicts as $c) {
            $type = $c['source_type'] ?? 'other';
            if (!isset($groups[$type])) $type = 'other';
            $groups[$type][] = $c;
        }

        // Filter out empty groups and create a list of active category pages
        $activeCategories = [];
        $categoryMeta = [
            'holiday'      => ['title' => 'Hari Libur / Cuti Bersama',        'accent' => '#dc2626', 'pillBg' => '#fee2e2', 'text' => '#7f1d1d'],
            'foundation'   => ['title' => 'Agenda Yayasan', 'accent' => '#ea580c', 'pillBg' => '#ffedd5', 'text' => '#7c2d12'],
            'school_hours' => ['title' => 'Jadwal Beririsan dengan Jam Sekolah',              'accent' => '#7c3aed', 'pillBg' => '#f3e8ff', 'text' => '#4c1d95'],
            'event'        => ['title' => 'Konflik Jadwal Event',             'accent' => '#f59e0b', 'pillBg' => '#fef3c7', 'text' => '#78350f'],
            'other'        => ['title' => 'Lainnya',                          'accent' => '#4b5563', 'pillBg' => '#f3f4f6', 'text' => '#374151'],
        ];

        foreach (['holiday', 'foundation', 'school_hours', 'event', 'other'] as $key) {
            $items = $groups[$key] ?? [];
            if (empty($items)) continue;

            $totalCatItems = count($items);
            $pagesInCat = (int) ceil($totalCatItems / $perPage);

            for ($p = 1; $p <= $pagesInCat; $p++) {
                $activeCategories[] = [
                    'key' => $key,
                    'meta' => $categoryMeta[$key],
                    'page' => $p,
                    'sliced_items' => array_slice($items, ($p - 1) * $perPage, $perPage),
                    'total_items_in_category' => $totalCatItems,
                ];
            }
        }

        $totalConflictPages = count($activeCategories);

        if ($totalConflictPages === 0) {
            return [
                'has_conflict' => false,
                'html' => '',
                'total_pages' => 0,
                'total_items' => 0,
                'renstra' => $renstra,
            ];
        }

        // Fetch the specific category page requested
        $targetPageData = $activeCategories[$page - 1] ?? $activeCategories[0];
        $key = $targetPageData['key'];
        $cfg = $targetPageData['meta'];
        $slicedItems = $targetPageData['sliced_items'];
        $catCurrentPage = $targetPageData['page'];
        $catTotalItems = $targetPageData['total_items_in_category'];
        $catTotalPages = (int) ceil($catTotalItems / $perPage);

        $html = "<div style='display:flex;flex-direction:column;gap:18px;padding:8px;'>";

        $html .= '<div style="display:flex;justify-content:center;align-items:center;margin-bottom:12px;background:#f3f4f6;padding:6px 12px;border-radius:8px;border:1px solid #e5e7eb;">';
        if ($catTotalPages > 1) {
            $html .= "<span style=\"font-weight:bold;color:#4b5563;font-size:12px;\">Menampilkan {$cfg['title']} (Halaman {$catCurrentPage} dari {$catTotalPages} — Total {$catTotalItems} Isu)</span>";
        } else {
            $html .= "<span style=\"font-weight:bold;color:#4b5563;font-size:12px;\">Menampilkan {$cfg['title']} (Total {$catTotalItems} Isu)</span>";
        }
        $html .= '</div>';

        $html .= "
            <div style='border-radius:12px;padding:16px;border-left:4px solid {$cfg['accent']};background:linear-gradient(to right,{$cfg['pillBg']},#ffffff);box-shadow:0 1px 3px rgba(0,0,0,0.08);'>
                <div style='display:flex;align-items:center;gap:10px;'>
                    <div style='width:32px;height:32px;border-radius:10px;background:{$cfg['accent']};display:flex;align-items:center;justify-content:center;color:#fff;font-weight:900;'>!</div>
                    <div style='font-size:14px;font-weight:900;color:{$cfg['text']};letter-spacing:0.04em;text-transform:uppercase;'>{$cfg['title']}</div>
                </div>
            </div>
        ";

        $html .= "<div style='display:flex;flex-direction:column;gap:10px;margin-top:10px;'>";

        foreach ($slicedItems as $idx => $c) {
            $label = e($c['label'] ?? '-');
            $text  = e($c['text'] ?? '-');

            $jenjang = $c['participant_jenjang_name'] ?? null;
            $jenjangLine = $jenjang
                ? ("<div style='margin-top:6px;font-size:12px;color:#6b7280;'><b>Jadwal beririsan untuk:</b> " . e($jenjang) . "</div>")
                : "";

            if ($key === 'event') {
                $no = (($catCurrentPage - 1) * $perPage) + $idx + 1;
                $html .= "
                    <div style='background:#fff;border-radius:10px;padding:14px;border:1px solid #fcd34d;box-shadow:0 1px 2px rgba(0,0,0,0.05);'>
                        <div style='display:flex;align-items:center;gap:10px;margin-bottom:10px;'>
                            <div style='width:24px;height:24px;border-radius:999px;background:#fef3c7;color:#b45309;display:flex;align-items:center;justify-content:center;font-size:12px;font-weight:800;'>
                                {$no}
                            </div>
                            <div style='font-weight:800;color:#78350f;'>{$label}</div>
                        </div>
                        <div style='font-size:12px;color:#6b7280;line-height:1.5;'>{$text}</div>
                        {$jenjangLine}
                    </div>
                ";
            } else {
                $border = match ($key) {
                    'holiday' => '1px solid #fca5a5',
                    'foundation' => '1px solid #fdba74',
                    'school_hours' => '1px solid #e9d5ff',
                    default => '1px solid #e5e7eb',
                };

                $pill = match ($key) {
                    'holiday' => "color:#991b1b;background:#fee2e2;",
                    'foundation' => "color:#9a3412;background:#ffedd5;",
                    'school_hours' => "color:#5b21b6;background:#f3e8ff;",
                    default => "color:#374151;background:#f3f4f6;",
                };

                $html .= "
                    <div style='background:#fff;border-radius:10px;padding:14px;border:{$border};box-shadow:0 1px 2px rgba(0,0,0,0.05);'>
                        <span style='display:inline-block;padding:4px 8px;font-size:12px;font-weight:700;border-radius:6px;margin-bottom:6px;{$pill}'>
                            {$label}
                        </span>
                        <div style='font-size:12px;color:#6b7280;line-height:1.5;'>{$text}</div>
                        {$jenjangLine}
                    </div>
                ";
            }
        }

        $html .= "</div></div>";

        return [
            'has_conflict' => true,
            'html' => $html,
            'total_pages' => $totalConflictPages,
            'total_items' => $totalConflictPages, // map 1:1 total pages
            'renstra' => $renstra,
            'active_pages_meta' => array_map(fn($ac) => [
                'key' => $ac['key'],
                'title' => $ac['meta']['title'],
                'page' => $ac['page'],
                'total_pages_in_cat' => (int) ceil($ac['total_items_in_category'] / $perPage),
            ], $activeCategories),
        ];
    }
}
