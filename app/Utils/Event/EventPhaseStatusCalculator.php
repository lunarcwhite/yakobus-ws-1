<?php

namespace App\Utils\Event;

use App\Models\TanggalFrekuensiPelaksanaanProject;
use App\Enums\StatusApprovalProposal;

class EventPhaseStatusCalculator
{
    /**
     * Get the status label for the current phase of the event.
     */
    public static function getPhaseStatusLabel(TanggalFrekuensiPelaksanaanProject $record): string
    {
        $fase = EventProgressCalculator::getFaseBerjalan($record);

        if ($fase === 'Perencanaan') {
            $proposal = $record->tanggalPelaksanaanKegiatan?->approvalProposal;
            if ($proposal && $proposal->status_approved instanceof StatusApprovalProposal) {
                return $proposal->status_approved->getLabel();
            }
            return 'Belum Diajukan';
        }

        if ($fase === 'Desain') {
            $statusApproval = $record->tanggalPelaksanaanKegiatan?->programKerja?->status_approval;
            return $statusApproval ? $statusApproval->getLabel() : '-';
        }

        if ($fase === 'Persiapan') {
            return $record->status_persiapan ? 'Selesai Persiapan' : 'Proses Persiapan';
        }

        return $fase;
    }

    /**
     * Get the badge color for the status.
     */
    public static function getPhaseStatusColor(TanggalFrekuensiPelaksanaanProject $record): string
    {
        $fase = EventProgressCalculator::getFaseBerjalan($record);

        if ($fase === 'Perencanaan') {
            $proposal = $record->tanggalPelaksanaanKegiatan?->approvalProposal;
            if ($proposal && $proposal->status_approved instanceof StatusApprovalProposal) {
                return match ($proposal->status_approved) {
                    StatusApprovalProposal::DIAPPROVE_FINANCE,
                    StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT,
                    StatusApprovalProposal::DIAPPROVE_UNIT => 'success',
                    
                    StatusApprovalProposal::DIREJECT_KEPALA_UNIT,
                    StatusApprovalProposal::DIREJECT_FINANCE,
                    StatusApprovalProposal::DIREJECT_EXECUTIVE_DIRECTOR,
                    StatusApprovalProposal::DIREJECT_YAYASAN => 'danger',
                    
                    default => 'warning',
                };
            }
            return 'gray';
        }

        if ($fase === 'Desain') {
            return 'info';
        }

        if ($fase === 'Persiapan') {
            return $record->status_persiapan ? 'success' : 'warning';
        }

        return 'success';
    }
}
