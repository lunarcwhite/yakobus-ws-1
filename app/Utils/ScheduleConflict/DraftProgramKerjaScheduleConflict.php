<?php

namespace App\Utils\ScheduleConflict;

use App\Enums\StatusApproval;
use App\Models\Jenjang;
use App\Models\ProgramKerja;
use App\Utils\ScheduleConflict\ScheduleConflictChecker;

class DraftProgramKerjaScheduleConflict
{
    protected array $allowed = [
        StatusApproval::DIAJUKAN,
        StatusApproval::DIAPPROVE_KEPALA_UNIT,
        StatusApproval::DIAPPROVE_PLH,
        StatusApproval::DIAJUKAN_KE_PLH,
        StatusApproval::PENDING,
        StatusApproval::DIREJECT_KEPALA_UNIT,
        StatusApproval::DIREJECT_PLH,
    ];

    public function __construct(
        protected ScheduleConflictChecker $checker,
    ) {}


    /**
     * Entry point:
     * - Input: raw state form ProgramKerja (getRawState()).
     * - Output: HTML string jika ada konflik, null jika tidak ada konflik.
     */
    public function execute(array $state, ?int $excludeEventId = null, int $bufferMinutes = 0): ?string
    {
        $raw = $this->executeRaw($state, $excludeEventId, $bufferMinutes);

        if (!($raw['has_conflict'] ?? false)) {
            return null;
        }

        // renderHtml() kamu yang sudah ada
        return $this->renderHtml($raw['grouped'] ?? []);
    }


    /**
     * Builder payload draft untuk 1 item event repeater.
     * Sesuai struktur state kamu (dd):
     * - tanggal_pelaksanaan_kegiatan[$uuid]
     * - sasaran_Peserta[*].id_jenjang
     * - biWeeklyDates.hari1/hari2 jika frekuensi == 4
     */
    public function payload(array $state, string $draftKey, int $priority): array
    {
        $item = $state['tanggal_pelaksanaan_kegiatan'][$draftKey] ?? [];

        // robust key (kadang Filament bisa jadi sasaran_peserta)
        $sasaran = $item['sasaran_Peserta'] ?? $item['sasaran_peserta'] ?? [];

        $participantJenjangIds = collect($sasaran)
            ->pluck('id_jenjang')
            ->filter()
            ->map(fn($v) => (int) $v)
            ->unique()
            ->values()
            ->all();

        $biweeklyDays = null;
        if (($item['frekuensi'] ?? null) == '4') {
            $hari1 = $item['biWeeklyDates']['hari1'] ?? null;
            $hari2 = $item['biWeeklyDates']['hari2'] ?? null;
            $biweeklyDays = array_values(array_filter([$hari1, $hari2])) ?: null;
        }

        return [
            'draft_key' => $draftKey,
            'priority' => $priority,

            'program_name' => $state['nama_program_kerja'] ?? 'Program Kerja',
            'nama_kegiatan' => $item['nama_kegiatan'] ?? 'Kegiatan',

            'tanggal_mulai_kegiatan' => $item['tanggal_mulai_kegiatan'] ?? null,
            'tanggal_selesai_kegiatan' => $item['tanggal_selesai_kegiatan'] ?? null,
            'jam_mulai' => $item['jam_mulai'] ?? null,
            'jam_selesai' => $item['jam_selesai'] ?? null,

            'frekuensi' => (int) ($item['frekuensi'] ?? 0),
            'pelaksanaan_termasuk_hari_weekend' => (bool) ($item['pelaksanaan_termasuk_hari_weekend'] ?? false),

            'participant_jenjang_ids' => $participantJenjangIds,

            // khusus BiWeekly
            'biweekly_days' => $biweeklyDays,
        ];
    }

    protected function buildJenjangMap(array $events): array
    {
        $allJenjangIds = [];

        foreach ($events as $draftKey => $item) {
            $sasaran = $item['sasaran_Peserta'] ?? $item['sasaran_peserta'] ?? [];
            foreach ($sasaran as $sp) {
                if (!empty($sp['id_jenjang'])) {
                    $allJenjangIds[] = (int) $sp['id_jenjang'];
                }
            }
        }

        $allJenjangIds = array_values(array_unique(array_filter($allJenjangIds)));

        if (empty($allJenjangIds)) {
            return [];
        }

        return Jenjang::query()
            ->whereIn('id', $allJenjangIds)
            ->pluck('jenjang', 'id')
            ->toArray();
    }

    /**
     * Output format:
     * [
     *   $draftKey => [
     *     'title' => 'Program — Kegiatan',
     *     'meta' => [...],
     *     'categories' => [
     *       'event' => [...],
     *       'school_hours' => [...],
     *         'activity' => [], 
     *       'holiday' => [...],
     *       'foundation' => [...],
     *       'other' => [...],
     *     ],
     *   ],
     * ]
     */
    public function buildGroupedConflicts(
        array $state,
        array $events,
        int $priority,
        array $jenjangMap,
        ?int $excludeEventId,
        int $bufferMinutes,
    ): array {
        $grouped = [];

        foreach ($events as $draftKey => $item) {
            $payload = $this->payload($state, (string) $draftKey, $priority);

            // ✅ exclude per item (edit-safe)
            $excludeForThisItem = $this->resolveExcludeEventId($draftKey, $item, $excludeEventId);

            $result = $this->checker->checkDraft(
                payload: $payload,
                excludeEventId: $excludeForThisItem,
                bufferMinutes: $bufferMinutes,
                allowedProgramStatuses: $this->allowed
            );


            if (!($result['has_conflict'] ?? false)) {
                continue;
            }

            $title = ($payload['program_name'] ?? 'Program Kerja') . ' — ' . ($payload['nama_kegiatan'] ?? 'Kegiatan');

            $jenjangNames = collect($payload['participant_jenjang_ids'] ?? [])
                ->map(fn($id) => $jenjangMap[(int) $id] ?? null)
                ->filter()
                ->unique()
                ->values()
                ->all();

            $grouped[$draftKey] ??= [
                'title' => $title,
                'meta' => [
                    'tanggal_mulai_kegiatan' => $payload['tanggal_mulai_kegiatan'] ?? null,
                    'tanggal_selesai_kegiatan' => $payload['tanggal_selesai_kegiatan'] ?? null,
                    'jam_mulai' => $payload['jam_mulai'] ?? null,
                    'jam_selesai' => $payload['jam_selesai'] ?? null,
                    'participant_jenjang_names' => $jenjangNames,
                ],
                'categories' => [
                    'event' => [],
                    'activity' => [],
                    'school_hours' => [],
                    'holiday' => [],
                    'foundation' => [],
                    'other' => [],
                ],
            ];

            foreach (($result['conflicts'] ?? []) as $c) {
                // Map jenjang yang bentrok (kalau ada)
                $pid = $c['participant_jenjang_id'] ?? null;
                $c['participant_jenjang_name'] = ($pid !== null && $pid !== '')
                    ? ($jenjangMap[(int) $pid] ?? null)
                    : null;

                // Kategori berdasarkan source_type
                $type = $c['source_type'] ?? 'other';
                if (!isset($grouped[$draftKey]['categories'][$type])) {
                    $type = 'other';
                }

                $grouped[$draftKey]['categories'][$type][] = $c;
            }
        }

        return $grouped;
    }

    protected function renderHtml(array $draftConflicts): string
    {
        $wrapStyle = 'font-family:Arial,sans-serif;font-size:13px;line-height:1.4;';
        $cardStyle = 'border:1px solid #e5e7eb;border-radius:10px;padding:12px;margin-bottom:14px;';
        $titleStyle = 'font-size:14px;font-weight:700;margin:0;';
        $subStyle = 'font-size:12px;color:#6b7280;margin-top:6px;';
        $badgeStyle = 'display:inline-block;border:1px solid #e5e7eb;border-radius:999px;padding:4px 8px;font-size:12px;font-weight:700;';

        $categoryMeta = [
            'event' => ['label' => 'Event', 'accent' => '#1d4ed8'],
            'activity' => ['label' => 'Aktivitas', 'accent' => '#0f766e'],
            'school_hours' => ['label' => 'Jam Sekolah', 'accent' => '#7c3aed'],
            'holiday' => ['label' => 'Hari Libur', 'accent' => '#dc2626'],
            'foundation' => ['label' => 'Agenda Yayasan', 'accent' => '#ea580c'],
            'other' => ['label' => 'Lainnya', 'accent' => '#4b5563'],
        ];

        $html = "<div style=\"{$wrapStyle}\">";

        foreach ($draftConflicts as $draftKey => $group) {
            $title = e($group['title'] ?? 'Event');
            $meta = $group['meta'] ?? [];

            $tglMulai = e($meta['tanggal_mulai_kegiatan'] ?? '-');
            $tglSelesai = e($meta['tanggal_selesai_kegiatan'] ?? '-');
            $jamMulai = e($meta['jam_mulai'] ?? '-');
            $jamSelesai = e($meta['jam_selesai'] ?? '-');

            $jenjangNames = $meta['participant_jenjang_names'] ?? [];
            $jenjangLine = '-';
            if (is_array($jenjangNames) && count($jenjangNames) > 0) {
                $jenjangLine = e(implode(', ', $jenjangNames));
            }

            $categories = $group['categories'] ?? [];
            $totalCount = 0;
            foreach ($categories as $arr) {
                $totalCount += is_array($arr) ? count($arr) : 0;
            }

            $html .= "<div style=\"{$cardStyle}\">";
            $html .= "<div style=\"display:flex;justify-content:space-between;gap:12px;align-items:flex-start;\">";
            $html .= "<div style=\"min-width:0;\">";
            $html .= "<div style=\"{$titleStyle}\">{$title}</div>";
            $html .= "<div style=\"{$subStyle}\">{$tglMulai} {$jamMulai} — {$tglSelesai} {$jamSelesai}</div>";
            $html .= "<div style=\"{$subStyle}\">Peserta: {$jenjangLine}</div>";
            $html .= "</div>";
            $html .= "<div style=\"{$badgeStyle}\">{$totalCount} konflik</div>";
            $html .= "</div>";

            $orderedKeys = ['event', 'activity', 'school_hours', 'holiday', 'foundation', 'other'];

            foreach ($orderedKeys as $key) {
                $items = $categories[$key] ?? [];
                if (!is_array($items) || count($items) === 0) continue;

                $catLabel = $categoryMeta[$key]['label'] ?? ucfirst($key);
                $accent = $categoryMeta[$key]['accent'] ?? '#4b5563';

                $sectionStyle = 'margin-top:12px;border-top:1px dashed #e5e7eb;padding-top:10px;';
                $chipStyle = "display:inline-block;background:{$accent};color:#fff;border-radius:999px;padding:3px 8px;font-size:12px;font-weight:700;";
                $countStyle = 'margin-left:8px;font-size:12px;color:#6b7280;';

                $html .= "<div style=\"{$sectionStyle}\">";
                $html .= "<div style=\"display:flex;align-items:center;gap:8px;\">";
                $html .= "<span style=\"{$chipStyle}\">{$catLabel}</span>";
                $html .= "<span style=\"{$countStyle}\">" . count($items) . " item</span>";
                $html .= "</div>";

                foreach ($items as $c) {
                    $label = e($c['label'] ?? '-');
                    $text  = e($c['text'] ?? '-');

                    $jenjangBentrok = $c['participant_jenjang_name'] ?? null;
                    $jenjangBentrokLine = $jenjangBentrok
                        ? ('<div style="margin-top:4px;font-size:12px;color:#6b7280;"><b>Jadwal beririsan untuk:</b> ' . e($jenjangBentrok) . '</div>')
                        : '';

                    $itemStyle = 'margin-top:8px;border:1px solid #eef2f7;border-radius:10px;padding:10px;background:#f9fafb;';
                    $labelStyle = 'font-size:13px;font-weight:700;margin:0;';
                    $textStyle = 'margin-top:4px;font-size:12px;color:#6b7280;';

                    $html .= "<div style=\"{$itemStyle}\">";
                    $html .= "<div style=\"{$labelStyle}\">{$label}</div>";
                    $html .= "<div style=\"{$textStyle}\">{$text}</div>";
                    $html .= $jenjangBentrokLine;
                    $html .= "</div>";
                }

                $html .= "</div>";
            }

            $html .= "</div>";
        }

        $html .= "</div>";

        return $html;
    }

    protected function resolveExcludeEventId($draftKey, array $item, ?int $fallbackExcludeEventId): ?int
    {
        // kalau caller sudah kasih exclude global, pakai itu
        if ($fallbackExcludeEventId) {
            return $fallbackExcludeEventId;
        }

        // 1) key repeater numeric => itu biasanya ID record event
        if (is_numeric($draftKey)) {
            return (int) $draftKey;
        }

        // 2) kadang item punya field id
        if (!empty($item['id']) && is_numeric($item['id'])) {
            return (int) $item['id'];
        }

        return null;
    }

    public function executeRaw(array $state, ?int $excludeEventId = null, int $bufferMinutes = 0, bool $normalize = false): array
    {
        $events = $state['tanggal_pelaksanaan_kegiatan'] ?? [];
        if (empty($events) || !is_array($events)) {
            return [
                'has_conflict' => false,
                'conflicts' => [],
                'grouped' => [],
            ];
        }

        $priority = $this->checker->resolvePriorityFromKategoriOutcomeId(
            (int) ($state['id_kategori_outcome'] ?? 0)
        );

        $jenjangMap = $this->buildJenjangMap($events);

        $grouped = $this->buildGroupedConflicts(
            state: $state,
            events: $events,
            priority: $priority,
            jenjangMap: $jenjangMap,
            excludeEventId: $excludeEventId,
            bufferMinutes: $bufferMinutes,
        );

        if (empty($grouped)) {
            return [
                'has_conflict' => false,
                'conflicts' => [],
                'grouped' => [],
            ];
        }

        if ($normalize) {

            $normalized = [];

            foreach ($grouped ?? [] as $g) {
                $cats = $g['categories'] ?? [];

                $catList = [];
                foreach (['event', 'activity', 'school_hours', 'holiday', 'foundation', 'other'] as $k) {
                    $items = $cats[$k] ?? [];
                    if (!empty($items)) {
                        $catList[] = ['key' => $k, 'items' => array_values($items)];
                    }
                }

                $normalized[] = [
                    'title' => $g['title'] ?? '-',
                    'meta' => $g['meta'] ?? [],
                    'categories' => $catList,
                ];
            }

            return $normalized;
        }

        // flatten semua kategori jadi 1 list conflicts (buat tooltip/helper)
        $flat = [];
        foreach ($grouped as $draftKey => $g) {
            $cats = $g['categories'] ?? [];
            foreach ($cats as $items) {
                if (!is_array($items)) continue;
                foreach ($items as $c) {
                    if (is_array($c)) {
                        $c['draft_key'] = $draftKey;
                        $c['event_title'] = str_contains($g['title'] ?? '', ' — ') ? explode(' — ', $g['title'], 2)[1] : ($g['title'] ?? '');
                        $flat[] = $c;
                    }
                }
            }
        }

        return [
            'has_conflict' => count($flat) > 0,
            'conflicts' => $flat,
            'grouped' => $grouped, // tetap disediakan kalau nanti butuh (opsional)
        ];
    }

    public function executePaginated(array $state, int $page = 1, int $perPage = 1, ?int $excludeEventId = null, int $bufferMinutes = 0, int $maxItems = 10): array
    {
        $raw = $this->executeRaw($state, $excludeEventId, $bufferMinutes);

        if (!($raw['has_conflict'] ?? false)) {
            return [
                'has_conflict' => false,
                'html' => '',
                'total_pages' => 0,
                'total_items' => 0,
            ];
        }

        $grouped = $raw['grouped'] ?? [];
        $totalItems = count($grouped);

        // Paginate the grouped array
        $sliced = array_slice($grouped, ($page - 1) * $perPage, $perPage, true);

        // Render the sliced page
        $html = $this->renderHtmlPage($sliced, $maxItems, $page, $totalItems);

        return [
            'has_conflict' => true,
            'html' => $html,
            'total_pages' => (int) ceil($totalItems / $perPage),
            'total_items' => $totalItems,
        ];
    }

    protected function renderHtmlPage(array $draftConflicts, int $maxItems = 10, int $currentPage = 1, int $totalItems = 1): string
    {
        $wrapStyle = 'font-family:Arial,sans-serif;font-size:13px;line-height:1.4;';
        $cardStyle = 'border:1px solid #e5e7eb;border-radius:10px;padding:12px;margin-bottom:14px;';
        $titleStyle = 'font-size:14px;font-weight:700;margin:0;';
        $subStyle = 'font-size:12px;color:#6b7280;margin-top:6px;';
        $badgeStyle = 'display:inline-block;border:1px solid #e5e7eb;border-radius:999px;padding:4px 8px;font-size:12px;font-weight:700;';

        $categoryMeta = [
            'event' => ['label' => 'Event', 'accent' => '#1d4ed8'],
            'activity' => ['label' => 'Aktivitas', 'accent' => '#0f766e'],
            'school_hours' => ['label' => 'Jam Sekolah', 'accent' => '#7c3aed'],
            'holiday' => ['label' => 'Hari Libur', 'accent' => '#dc2626'],
            'foundation' => ['label' => 'Agenda Yayasan', 'accent' => '#ea580c'],
            'other' => ['label' => 'Lainnya', 'accent' => '#4b5563'],
        ];

        $html = "<div style=\"{$wrapStyle}\">";

        if ($totalItems > 1) {
            $html .= '<div style="display:flex;justify-content:center;align-items:center;margin-bottom:12px;background:#f3f4f6;padding:6px 12px;border-radius:8px;border:1px solid #e5e7eb;">';
            $html .= "<span style=\"font-weight:bold;color:#4b5563;font-size:12px;\">Menampilkan Kegiatan {$currentPage} dari {$totalItems}</span>";
            $html .= '</div>';
        }

        foreach ($draftConflicts as $draftKey => $group) {
            $title = e($group['title'] ?? 'Event');
            $meta = $group['meta'] ?? [];

            $tglMulai = e($meta['tanggal_mulai_kegiatan'] ?? '-');
            $tglSelesai = e($meta['tanggal_selesai_kegiatan'] ?? '-');
            $jamMulai = e($meta['jam_mulai'] ?? '-');
            $jamSelesai = e($meta['jam_selesai'] ?? '-');

            $jenjangNames = $meta['participant_jenjang_names'] ?? [];
            $jenjangLine = '-';
            if (is_array($jenjangNames) && count($jenjangNames) > 0) {
                $jenjangLine = e(implode(', ', $jenjangNames));
            }

            $categories = $group['categories'] ?? [];
            $totalCount = 0;
            foreach ($categories as $arr) {
                $totalCount += is_array($arr) ? count($arr) : 0;
            }

            $html .= "<div class=\"conflict-card-item\" style=\"{$cardStyle}\">";
            $html .= "<div style=\"display:flex;justify-content:space-between;gap:12px;align-items:flex-start;\">";
            $html .= "<div style=\"min-width:0;\">";
            $html .= "<div style=\"{$titleStyle}\">{$title}</div>";
            $html .= "<div style=\"{$subStyle}\">{$tglMulai} {$jamMulai} — {$tglSelesai} {$jamSelesai}</div>";
            $html .= "<div style=\"{$subStyle}\">Peserta: {$jenjangLine}</div>";
            $html .= "</div>";
            $html .= "<div style=\"{$badgeStyle}\">{$totalCount} konflik</div>";
            $html .= "</div>";

            $orderedKeys = ['event', 'activity', 'school_hours', 'holiday', 'foundation', 'other'];

            $renderedItemsCount = 0;
            $hasMore = false;

            foreach ($orderedKeys as $key) {
                $items = $categories[$key] ?? [];
                if (!is_array($items) || count($items) === 0) continue;

                $catLabel = $categoryMeta[$key]['label'] ?? ucfirst($key);
                $accent = $categoryMeta[$key]['accent'] ?? '#4b5563';

                $sectionStyle = 'margin-top:12px;border-top:1px dashed #e5e7eb;padding-top:10px;';
                $chipStyle = "display:inline-block;background:{$accent};color:#fff;border-radius:999px;padding:3px 8px;font-size:12px;font-weight:700;";
                $countStyle = 'margin-left:8px;font-size:12px;color:#6b7280;';

                // Apply limit of 10 per category so large categories do not crowd out smaller ones
                $itemsToRender = [];
                $categoryRenderedCount = 0;
                $categoryHasMore = false;

                foreach ($items as $c) {
                    if ($categoryRenderedCount < $maxItems) {
                        $itemsToRender[] = $c;
                        $categoryRenderedCount++;
                        $renderedItemsCount++;
                    } else {
                        $categoryHasMore = true;
                        $hasMore = true;
                    }
                }

                if (empty($itemsToRender)) {
                    continue;
                }

                $html .= "<div style=\"{$sectionStyle}\">";
                $html .= "<div style=\"display:flex;align-items:center;gap:8px;\">";
                $html .= "<span style=\"{$chipStyle}\">{$catLabel}</span>";
                $html .= "<span style=\"{$countStyle}\">" . count($itemsToRender) . " item</span>";
                $html .= "</div>";

                foreach ($itemsToRender as $c) {
                    $label = e($c['label'] ?? '-');
                    $text  = e($c['text'] ?? '-');

                    $jenjangBentrok = $c['participant_jenjang_name'] ?? null;
                    $jenjangBentrokLine = $jenjangBentrok
                        ? ('<div style="margin-top:4px;font-size:12px;color:#6b7280;"><b>Jadwal beririsan untuk:</b> ' . e($jenjangBentrok) . '</div>')
                        : '';

                    $itemStyle = 'margin-top:8px;border:1px solid #eef2f7;border-radius:10px;padding:10px;background:#f9fafb;';
                    $labelStyle = 'font-size:13px;font-weight:700;margin:0;';
                    $textStyle = 'margin-top:4px;font-size:12px;color:#6b7280;';

                    $html .= "<div style=\"{$itemStyle}\">";
                    $html .= "<div style=\"{$labelStyle}\">{$label}</div>";
                    $html .= "<div style=\"{$textStyle}\">{$text}</div>";
                    $html .= $jenjangBentrokLine;
                    $html .= "</div>";
                }

                if ($categoryHasMore) {
                    $remainingInCat = count($items) - $categoryRenderedCount;
                    $html .= "<div style=\"margin-top: 8px; padding: 6px 10px; background: #fffbeb; border: 1px solid #fef3c7; border-radius: 6px; font-size: 11px; color: #b45309; font-weight: 600;\">";
                    $html .= "Dan {$remainingInCat} item {$catLabel} lainnya tidak ditampilkan karena batasan limit 10 record per kategori.";
                    $html .= "</div>";
                }

                $html .= "</div>";
            }

            if ($hasMore || ($totalCount > $renderedItemsCount)) {
                $html .= "<div style=\"margin-top: 12px; padding: 8px 12px; background: #fffbeb; border: 1px solid #fef3c7; border-radius: 8px; font-size: 12px; color: #b45309; font-weight: 600; text-align: center;\">";
                $html .= "Beberapa kategori di atas dibatasi maksimal 10 data untuk menjaga performa antarmuka.";
                $html .= "</div>";
            }

            $html .= "</div>";
        }

        $html .= "</div>";

        return $html;
    }

    public function getCachedConflicts(ProgramKerja $record): array
    {
        return \App\Utils\Cache\CacheStd::rememberById('program_kerja', $record->id, 'schedule_conflicts', function () use ($record) {
            $state = $record->toScheduleConflictState();
            return $this->executeRaw(state: $state, excludeEventId: null, bufferMinutes: 0);
        }, 1440 * 7);
    }

    public function getCachedNormalizedConflicts(ProgramKerja $record): array
    {
        return \App\Utils\Cache\CacheStd::rememberById('program_kerja', $record->id, 'overlap_date', function () use ($record) {
            $state = $record->toScheduleConflictState();
            return $this->executeRaw(state: $state, excludeEventId: null, bufferMinutes: 0, normalize: true);
        }, 1440 * 7);
    }

    public function executePaginatedCached(ProgramKerja $record, int $page = 1, int $perPage = 1, int $maxItems = 10): array
    {
        $raw = $this->getCachedConflicts($record);

        if (!($raw['has_conflict'] ?? false)) {
            return [
                'has_conflict' => false,
                'html' => '',
                'total_pages' => 0,
                'total_items' => 0,
            ];
        }

        $grouped = $raw['grouped'] ?? [];
        $totalItems = count($grouped);

        // Paginate the grouped array
        $sliced = array_slice($grouped, ($page - 1) * $perPage, $perPage, true);

        // Render the sliced page
        $html = $this->renderHtmlPage($sliced, $maxItems, $page, $totalItems);

        return [
            'has_conflict' => true,
            'html' => $html,
            'total_pages' => (int) ceil($totalItems / $perPage),
            'total_items' => $totalItems,
        ];
    }
}
