<?php

namespace App\Utils\ScheduleConflict;

use App\Models\Jenjang;
use App\Models\PenjadwalanKategori;

class DraftPenjadwalanAktivitasScheduleConflict
{
    public function __construct(
        protected ScheduleConflictChecker $checker,
    ) {}

    public function execute(array $state, ?int $excludeActivityId = null, int $bufferMinutes = 0): ?string
    {
        $raw = $this->executeRaw($state, $excludeActivityId, $bufferMinutes);

        if (!($raw['has_conflict'] ?? false)) {
            return null;
        }

        // kalau kamu mau reuse renderer grouped milik proker, kamu bisa pakai renderer yang sama
        // versi simple: langsung list conflicts -> mapper -> IssuePicker juga bisa
        return $this->renderHtml($raw['grouped'] ?? []);
    }

    public function executeRaw(array $state, ?int $excludeActivityId = null, int $bufferMinutes = 0): array
    {
        $priority = $this->resolvePriorityFromKategoriId((string) ($state['kategori'] ?? ''));

        $payload = $this->payload($state, $priority);

        // build jenjangMap (untuk label bentrok per jenjang)
        $jenjangIds = $payload['participant_jenjang_ids'] ?? [];
        $jenjangMap = empty($jenjangIds)
            ? []
            : Jenjang::query()->whereIn('id', $jenjangIds)->pluck('jenjang', 'id')->toArray();

        $res = $this->checker->checkDraft(
            payload: $payload,
            excludeEventId: null,
            excludeActivityId: $excludeActivityId,
            bufferMinutes: $bufferMinutes
        );

        if (!($res['has_conflict'] ?? false)) {
            return ['has_conflict' => false, 'conflicts' => [], 'grouped' => []];
        }

        // grouped “1 event draft” (karena form aktivitas hanya 1 aktivitas)
        $grouped = [
            'draft_activity' => [
                'title' => 'Aktivitas — ' . ($state['nama'] ?? 'Aktivitas'),
                'meta' => [
                    'tanggal_mulai_kegiatan' => $payload['tanggal_mulai_kegiatan'] ?? null,
                    'tanggal_selesai_kegiatan' => $payload['tanggal_selesai_kegiatan'] ?? null,
                    'jam_mulai' => $payload['jam_mulai'] ?? null,
                    'jam_selesai' => $payload['jam_selesai'] ?? null,
                    'participant_jenjang_names' => collect($jenjangIds)->map(fn($id) => $jenjangMap[(int)$id] ?? null)->filter()->values()->all(),
                ],
                'categories' => [
                    'event' => [],
                    'activity' => [],       // ✅ NEW kategori
                    'school_hours' => [],
                    'holiday' => [],
                    'foundation' => [],
                    'other' => [],
                ],
            ],
        ];

        foreach (($res['conflicts'] ?? []) as $c) {
            $pid = $c['participant_jenjang_id'] ?? null;
            $c['participant_jenjang_name'] = ($pid !== null && $pid !== '')
                ? ($jenjangMap[(int) $pid] ?? null)
                : null;

            $type = $c['source_type'] ?? 'other';
            if (!isset($grouped['draft_activity']['categories'][$type])) {
                $type = 'other';
            }
            $grouped['draft_activity']['categories'][$type][] = $c;
        }

        return [
            'has_conflict' => true,
            'conflicts' => $res['conflicts'] ?? [],
            'grouped' => $grouped,
        ];
    }

    public function payload(array $state, int $priority): array
    {
        $sasaran = $state['sasaranPesertaEvent'] ?? [];

        $participantJenjangIds = collect($sasaran)
            ->pluck('id_jenjang')
            ->filter()
            ->map(fn($v) => (int) $v)
            ->unique()
            ->values()
            ->all();

        $biweeklyDays = null;
        if (($state['frekuensi'] ?? null) == '4') {
            $hari1 = $state['biWeeklyDatesEvent']['hari1'] ?? null;
            $hari2 = $state['biWeeklyDatesEvent']['hari2'] ?? null;
            $biweeklyDays = array_values(array_filter([$hari1, $hari2])) ?: null;
        }

        return [
            'draft_key' => 'draft_activity',
            'priority' => $priority,

            'program_name' => 'Aktivitas',
            'nama_kegiatan' => $state['nama'] ?? 'Aktivitas',

            // pakai key yg sama supaya expander payload bisa reuse
            'tanggal_mulai_kegiatan' => $state['tanggal_mulai'] ?? null,
            'tanggal_selesai_kegiatan' => $state['tanggal_selesai'] ?? null,
            'jam_mulai' => $state['jam_mulai'] ?? null,
            'jam_selesai' => $state['jam_selesai'] ?? null,

            'frekuensi' => (int) ($state['frekuensi'] ?? 0),
            'pelaksanaan_termasuk_hari_weekend' => (bool) ($state['pelaksanaan_termasuk_hari_weekend'] ?? false),

            'participant_jenjang_ids' => $participantJenjangIds,

            'biweekly_days' => $biweeklyDays,
        ];
    }

    protected function resolvePriorityFromKategoriId(string $kategoriId): int
    {
        if ($kategoriId === '') return 999999;

        return (int) PenjadwalanKategori::query()
            ->where('id', $kategoriId)
            ->value('priority') ?? 999999;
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
}
