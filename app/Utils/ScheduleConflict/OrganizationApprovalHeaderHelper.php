<?php

namespace App\Utils\ScheduleConflict;

use App\Models\TanggalTerakhirApprovalPlh;
use Carbon\Carbon;

class OrganizationApprovalHeaderHelper
{
    public static function deadlineHtml(): string
    {
        $approvalDeadline = TanggalTerakhirApprovalPlh::first();

        if ($approvalDeadline && ! empty($approvalDeadline->tanggal)) {
            $formatted = Carbon::parse($approvalDeadline->tanggal)->translatedFormat('d F Y  H:i');
            return "Tanggal terakhir approval: <span class='font-bold text-danger-600'>{$formatted}</span>";
        }

        return "Tanggal terakhir approval: <span class='text-gray-500'>Belum diatur</span>";
    }
}
