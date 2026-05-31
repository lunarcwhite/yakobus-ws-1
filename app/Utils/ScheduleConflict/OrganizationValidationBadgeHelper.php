<?php

namespace App\Utils\ScheduleConflict;

use App\Enums\StatusApproval;
use App\Models\Organization;
use App\Utils\Budget\PlafonBadgeHelper;
use App\Utils\ScheduleConflict\OrganizationApprovalIssueChecker;
use Illuminate\Support\HtmlString;

class OrganizationValidationBadgeHelper
{
    public static function issuesBadgeHtml(Organization $record): HtmlString|string
    {
        if (($record->belum_diapprove_count ?? 0) == 0) {
            return '<span style="color:#9ca3af;">-</span>';
        }

        $result = OrganizationApprovalIssueChecker::execute(
            organizationId: (int) $record->id,
            status: [
                StatusApproval::DIAJUKAN_KE_PLH,
                StatusApproval::DIAPPROVE_PLH,
            ],
        );


        if (($result['total'] ?? 0) === 0) {
            return new HtmlString(
                "<div style='display:inline-flex;align-items:center;gap:8px;padding:6px 12px;font-size:12px;font-weight:600;color:#15803d;background:#f0fdf4;border:1px solid #86efac;border-radius:8px;'>✅ Semua Aman</div>"
            );
        }

        $total = (int) $result['total'];

        return new HtmlString(
            "<div style='display:inline-flex;align-items:center;gap:8px;padding:6px 12px;font-size:12px;font-weight:600;color:#b91c1c;background:#fef2f2;border:1px solid #fca5a5;border-radius:8px;cursor:pointer;'>
                ⚠️ <span>{$total} Isu Ditemukan <br>(Klik untuk melihat detailnya)</span>
             </div>"
        );
    }

    // plafonBadge($orgId) kamu bisa taruh di sini juga biar konsisten
    public static function plafonBadge(int $organizationId): ?HtmlString
    {
        return PlafonBadgeHelper::make($organizationId);
    }
}
