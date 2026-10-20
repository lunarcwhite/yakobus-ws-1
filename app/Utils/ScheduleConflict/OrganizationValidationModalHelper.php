<?php

namespace App\Utils\ScheduleConflict;

use App\Enums\StatusApproval;
use App\Models\Organization;
use App\Utils\ScheduleConflict\OrganizationApprovalIssueChecker;
use Illuminate\Support\HtmlString;

class OrganizationValidationModalHelper
{
    public static function heading(Organization $record): HtmlString
    {
        $name = e($record->nama_organization);

        return new HtmlString("
            <div style='display:flex;align-items:center;gap:12px;'>
                <div style='display:flex;align-items:center;justify-content:center;width:48px;height:48px;background-color:#fee2e2;border-radius:50%;'>
                    <span style='font-size:22px;'>⚠️</span>
                </div>
                <div>
                    <h3 style='font-size:20px;font-weight:700;color:#111827;margin:0;'>Detail Validasi Aturan Bisnis</h3>
                    <p style='font-size:14px;color:#6b7280;margin:2px 0 0 0;'>{$name}</p>
                </div>
            </div>
        ");
    }

    public static function content(Organization $record): HtmlString
    {
        $result = OrganizationApprovalIssueChecker::execute(
            organizationId: (int) $record->id,
            status: [StatusApproval::DIAJUKAN_KE_PLH, StatusApproval::DIAPPROVE_PLH]
        );

        $issues = $result['issues'] ?? [];
        $conflicts = $issues['schedule']['conflicts'] ?? [];
        $renstra   = $issues['renstra'] ?? [];

        // Kalau kosong, tampilkan aman
        if ((int) ($result['total'] ?? 0) === 0) {
            return new HtmlString("
            <div style='padding:14px;border:1px solid #86efac;background:#f0fdf4;border-radius:12px;color:#166534;font-weight:700;'>
                ✅ Semua aman, tidak ada isu terdeteksi.
            </div>
        ");
        }

        // Group konflik by source_type (v2)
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

        $meta = [
            'holiday'      => ['title' => 'Hari Libur / Cuti Bersama',        'accent' => '#dc2626', 'pillBg' => '#fee2e2', 'text' => '#7f1d1d'],
            'foundation'   => ['title' => 'Agenda Yayasan', 'accent' => '#ea580c', 'pillBg' => '#ffedd5', 'text' => '#7c2d12'],
            'school_hours' => ['title' => 'Jadwal Beririsan dengan Jam Sekolah',              'accent' => '#7c3aed', 'pillBg' => '#f3e8ff', 'text' => '#4c1d95'],
            'event'        => ['title' => 'Konflik Jadwal Event',             'accent' => '#f59e0b', 'pillBg' => '#fef3c7', 'text' => '#78350f'],
            'other'        => ['title' => 'Lainnya',                          'accent' => '#4b5563', 'pillBg' => '#f3f4f6', 'text' => '#374151'],
        ];

        $html = "<div style='display:flex;flex-direction:column;gap:18px;padding:8px;'>";

        // A) Schedule conflicts (grouped)
        foreach (['holiday', 'foundation', 'school_hours', 'event', 'other'] as $key) {
            $items = $groups[$key] ?? [];
            if (empty($items)) continue;

            $cfg = $meta[$key];

            $html .= self::sectionHeader(
                $cfg['title'],
                count($items),
                $cfg['accent'],
                $cfg['pillBg'],
                $cfg['text'],
            );

            $html .= "<div style='display:flex;flex-direction:column;gap:10px;'>";

            foreach ($items as $idx => $c) {
                $label = e($c['label'] ?? '-');
                $text  = e($c['text'] ?? '-');

                $jenjang = $c['participant_jenjang_name'] ?? null;
                $jenjangLine = $jenjang
                    ? ("<div style='margin-top:6px;font-size:12px;color:#6b7280;'><b>Jadwal beririsan untuk:</b> " . e($jenjang) . "</div>")
                    : "";

                // Layout khusus untuk konflik EVENT (biar mirip “Project A vs Project B” versi kamu)
                if ($key === 'event') {
                    $no = $idx + 1;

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
                    continue;
                }

                // Default card (holiday/foundation/school_hours/other)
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

            $html .= "</div>";
        }

        // B) Renstra missing
        if (!empty($renstra)) {
            $html .= self::sectionHeader(
                'Strategic objectives yang belum memiliki project',
                count($renstra),
                '#f97316',
                '#ffedd5',
                '#7c2d12'
            );

            $html .= "<div style='display:flex;flex-direction:column;gap:8px;'>";
            foreach ($renstra as $idx => $item) {
                $val = e($item);
                $no = $idx + 1;

                $html .= "
                <div style='background:#fff;border-radius:10px;padding:12px;border:1px solid #fdba74;box-shadow:0 1px 2px rgba(0,0,0,0.05);display:flex;gap:10px;align-items:flex-start;'>
                    <div style='width:24px;height:24px;border-radius:999px;background:#ffedd5;color:#c2410c;display:flex;align-items:center;justify-content:center;font-size:12px;font-weight:800;flex:0 0 auto;'>
                        {$no}
                    </div>
                    <div style='font-size:14px;color:#111827;font-weight:600;line-height:1.4;'>{$val}</div>
                </div>
            ";
            }
            $html .= "</div>";
        }

        // Summary
        $total = (int) ($result['total'] ?? 0);
        $html .= "
        <div style='background:linear-gradient(to right,#f3f4f6,#e5e7eb);border-radius:12px;padding:14px;border:1px solid #d1d5db;display:flex;align-items:center;justify-content:space-between;'>
            <div style='font-size:14px;font-weight:800;color:#374151;'>Total Isu yang Perlu Ditangani</div>
            <div style='background:#111827;color:#fff;padding:8px 14px;border-radius:10px;font-size:18px;font-weight:900;'>{$total}</div>
        </div>
    ";

        $html .= "</div>";

        return new HtmlString($html);
    }


    // public static function content(Organization $record): HtmlString
    // {
    //     $result = OrganizationApprovalIssueChecker::execute(
    //         organizationId: (int) $record->id,
    //         status: StatusApproval::DIAJUKAN_KE_PLH
    //     );

    //     $issues = $result['issues'] ?? ['global' => [], 'conflicts' => [], 'renstra' => []];

    //     // Kalau kosong, tampilkan aman
    //     if (($result['total'] ?? 0) === 0) {
    //         return new HtmlString("
    //             <div style='padding:14px;border:1px solid #86efac;background:#f0fdf4;border-radius:12px;color:#166534;font-weight:700;'>
    //                 ✅ Semua aman, tidak ada isu terdeteksi.
    //             </div>
    //         ");
    //     }

    //     $html = "<div style='display:flex;flex-direction:column;gap:18px;padding:8px;'>";


    //     // A) Global issues (foundation + holiday) + tampilkan program terdampak
    //     $foundationItems = $issues['global']['foundation'] ?? [];
    //     $holidayItems    = $issues['global']['holiday'] ?? [];

    //     $globalCount = count($foundationItems) + count($holidayItems);

    //     if ($globalCount > 0) {
    //         $html .= self::sectionHeader('Tanggal Bentrok', $globalCount, '#ef4444', '#fee2e2', '#7f1d1d');

    //         $html .= "<div style='display:flex;flex-direction:column;gap:10px;'>";

    //         // 1) Foundation
    //         foreach ($foundationItems as $item) {
    //             $label = 'Tanggal Penting Foundation Board';
    //             $name = e(($item['name'] ?? '-') . " ({$item['start']} sampai {$item['end']})");

    //             $programs = $item['programs'] ?? [];

    //             $html .= "
    //         <div style='background:#fff;border-radius:10px;padding:14px;border:1px solid #fca5a5;box-shadow:0 1px 2px rgba(0,0,0,0.05);'>
    //             <span style='display:inline-block;padding:4px 8px;font-size:12px;font-weight:700;color:#991b1b;background:#fee2e2;border-radius:6px;margin-bottom:6px;'>
    //                 {$label}
    //             </span>
    //             <div style='font-size:14px;color:#111827;font-weight:700;margin-bottom:10px;'>{$name}</div>
    //             " . self::renderAffectedPrograms($programs) . "
    //         </div>
    //     ";
    //         }

    //         // 2) Holiday
    //         foreach ($holidayItems as $item) {
    //             $label = 'Hari Libur / Cuti Bersama';
    //             $name = e(($item['name'] ?? '-') . " ({$item['start']} sampai {$item['end']})");

    //             $programs = $item['programs'] ?? [];

    //             $html .= "
    //         <div style='background:#fff;border-radius:10px;padding:14px;border:1px solid #fdba74;box-shadow:0 1px 2px rgba(0,0,0,0.05);'>
    //             <span style='display:inline-block;padding:4px 8px;font-size:12px;font-weight:700;color:#9a3412;background:#ffedd5;border-radius:6px;margin-bottom:6px;'>
    //                 {$label}
    //             </span>
    //             <div style='font-size:14px;color:#111827;font-weight:700;margin-bottom:10px;'>{$name}</div>
    //             " . self::renderAffectedPrograms($programs) . "
    //         </div>
    //     ";
    //         }

    //         $html .= "</div>";
    //     }

    //     // B) Renstra missing
    //     if (!empty($issues['renstra'])) {
    //         $html .= self::sectionHeader('Strategic objectives yang belum memiliki project', count($issues['renstra']), '#f97316', '#ffedd5', '#7c2d12');

    //         $html .= "<div style='display:flex;flex-direction:column;gap:8px;'>";
    //         foreach ($issues['renstra'] as $idx => $item) {
    //             $val = e($item);
    //             $no = $idx + 1;

    //             $html .= "
    //                 <div style='background:#fff;border-radius:10px;padding:12px;border:1px solid #fdba74;box-shadow:0 1px 2px rgba(0,0,0,0.05);display:flex;gap:10px;align-items:flex-start;'>
    //                     <div style='width:24px;height:24px;border-radius:999px;background:#ffedd5;color:#c2410c;display:flex;align-items:center;justify-content:center;font-size:12px;font-weight:800;flex:0 0 auto;'>
    //                         {$no}
    //                     </div>
    //                     <div style='font-size:14px;color:#111827;font-weight:600;line-height:1.4;'>{$val}</div>
    //                 </div>
    //             ";
    //         }
    //         $html .= "</div>";
    //     }

    //     // C) Conflicts (proker vs proker)
    //     if (!empty($issues['conflicts'])) {
    //         $html .= self::sectionHeader('Konflik Jadwal Project', count($issues['conflicts']), '#f59e0b', '#fef3c7', '#78350f');

    //         $html .= "<div style='display:flex;flex-direction:column;gap:10px;'>";
    //         foreach ($issues['conflicts'] as $idx => $c) {
    //             $no = $idx + 1;
    //             $a = e($c['proker1'] ?? '-');
    //             $b = e($c['proker2'] ?? '-');

    //             $html .= "
    //                 <div style='background:#fff;border-radius:10px;padding:14px;border:1px solid #fcd34d;box-shadow:0 1px 2px rgba(0,0,0,0.05);'>
    //                     <div style='display:flex;align-items:center;gap:10px;margin-bottom:10px;'>
    //                         <div style='width:24px;height:24px;border-radius:999px;background:#fef3c7;color:#b45309;display:flex;align-items:center;justify-content:center;font-size:12px;font-weight:800;'>
    //                             {$no}
    //                         </div>
    //                         <div style='font-weight:800;color:#78350f;'>Bentrok Internal</div>
    //                     </div>

    //                     <div style='display:grid;grid-template-columns:1fr auto 1fr;gap:10px;align-items:center;'>
    //                         <div style='padding:10px 12px;border-radius:10px;border:1px solid #bfdbfe;background:#dbeafe;'>
    //                             <div style='font-size:11px;font-weight:800;color:#1e40af;margin-bottom:4px;'>Project A</div>
    //                             <div style='font-size:14px;font-weight:700;color:#111827;'>{$a}</div>
    //                         </div>

    //                         <div style='width:34px;height:34px;border-radius:999px;background:#fee2e2;display:flex;align-items:center;justify-content:center;'>
    //                             <span style='font-size:16px;color:#dc2626;'>✖</span>
    //                         </div>

    //                         <div style='padding:10px 12px;border-radius:10px;border:1px solid #e9d5ff;background:#f3e8ff;'>
    //                             <div style='font-size:11px;font-weight:800;color:#7c3aed;margin-bottom:4px;'>Project B</div>
    //                             <div style='font-size:14px;font-weight:700;color:#111827;'>{$b}</div>
    //                         </div>
    //                     </div>
    //                 </div>
    //             ";
    //         }
    //         $html .= "</div>";
    //     }

    //     // Summary
    //     $total = (int) ($result['total'] ?? 0);
    //     $html .= "
    //         <div style='background:linear-gradient(to right,#f3f4f6,#e5e7eb);border-radius:12px;padding:14px;border:1px solid #d1d5db;display:flex;align-items:center;justify-content:space-between;'>
    //             <div style='font-size:14px;font-weight:800;color:#374151;'>Total Isu yang Perlu Ditangani</div>
    //             <div style='background:#111827;color:#fff;padding:8px 14px;border-radius:10px;font-size:18px;font-weight:900;'>{$total}</div>
    //         </div>
    //     ";

    //     $html .= "</div>";

    //     return new HtmlString($html);
    // }

    private static function sectionHeader(
        string $title,
        int $count,
        string $accent,
        string $pillBg,
        string $textColor,
    ): string {
        $title = e($title);

        return "
            <div style='border-radius:12px;padding:16px;border-left:4px solid {$accent};background:linear-gradient(to right,{$pillBg},#ffffff);box-shadow:0 1px 3px rgba(0,0,0,0.08);'>
                <div style='display:flex;align-items:center;gap:10px;'>
                    <div style='width:32px;height:32px;border-radius:10px;background:{$accent};display:flex;align-items:center;justify-content:center;color:#fff;font-weight:900;'>!</div>
                    <div style='font-size:14px;font-weight:900;color:{$textColor};letter-spacing:0.04em;text-transform:uppercase;'>{$title}</div>
                    <div style='margin-left:auto;background:{$pillBg};color:{$textColor};font-size:12px;font-weight:900;padding:2px 10px;border-radius:999px;border:1px solid rgba(0,0,0,0.06);'>
                        {$count} Item
                    </div>
                </div>
            </div>
        ";
    }

    // private static function renderAffectedPrograms(array $programs): string
    // {
    //     if (empty($programs)) {
    //         return "<div style='font-size:12px;color:#6b7280;'>Tidak ada project terdampak.</div>";
    //     }

    //     $chips = '';
    //     foreach ($programs as $p) {
    //         $pName = e($p['name'] ?? '-');
    //         $chips .= "<span style='display:inline-flex;align-items:center;padding:4px 8px;border-radius:999px;border:1px solid #e5e7eb;background:#f9fafb;color:#374151;font-size:12px;font-weight:700;'>
    //         {$pName}
    //     </span>";
    //     }

    //     return "
    //     <div style='margin-top:8px;'>
    //         <div style='font-size:12px;font-weight:900;color:#374151;margin-bottom:6px;'>Project yang bentrok:</div>
    //         <div style='display:flex;flex-wrap:wrap;gap:6px;'>{$chips}</div>
    //     </div>
    // ";
    // }
}
