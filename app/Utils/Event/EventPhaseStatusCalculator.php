<?php

namespace App\Utils\Event;

use App\Models\TanggalFrekuensiPelaksanaanProject;
use App\Enums\StatusApprovalProposal;
use App\Enums\StatusApprovalPencairanAnggaran;
use App\Enums\StatusApproval;
use App\Enums\StatusPerencanaan;

class EventPhaseStatusCalculator
{
    /**
     * Get the status label for the current phase of the event.
     */
    public static function getPhaseStatusLabel(TanggalFrekuensiPelaksanaanProject $record): string
    {
        $fase = EventProgressCalculator::getFaseBerjalan($record);

        if ($fase === 'Desain') {
            $statusApproval = $record->tanggalPelaksanaanKegiatan?->programKerja?->status_approval;
            return $statusApproval 
                ? 'Program Kerja: ' . $statusApproval->getLabel() 
                : 'Program Kerja: Belum Diajukan';
        }

        if ($fase === 'Perencanaan') {
            $proposal = $record->tanggalPelaksanaanKegiatan?->approvalProposal;
            if ($proposal && $proposal->status_approved instanceof StatusApprovalProposal) {
                return 'Proposal: ' . $proposal->status_approved->getLabel();
            }
            
            if ($record->status_perencanaan === StatusPerencanaan::SUBMITTED) {
                return 'Perencanaan: Diajukan';
            }
            
            return 'Perencanaan: Draft';
        }

        if ($fase === 'Persiapan') {
            $pencairan = $record->pengajuanPencairanAnggaran;
            if ($pencairan && $pencairan->isNotEmpty()) {
                // If any is pending/submitted
                $hasSubmitted = $pencairan->contains(fn($p) => $p->status_approval === StatusApprovalPencairanAnggaran::DIAJUKAN_KE_FINANCE);
                if ($hasSubmitted) {
                    return 'Pencairan: Diajukan ke Finance';
                }

                // If any is rejected
                $hasRejected = $pencairan->contains(fn($p) => $p->status_approval === StatusApprovalPencairanAnggaran::DIREJECT_FINANCE);
                if ($hasRejected) {
                    return 'Pencairan: Direject Finance';
                }

                // If all/latest is approved
                $latest = $pencairan->sortByDesc('created_at')->first();
                return 'Pencairan: ' . $latest->status_approval->getLabel();
            }

            if ($record->status_persiapan !== null) {
                return 'Selesai Persiapan';
            }
            
            $linimasa = $record->linimasaProgramKerja
                ? $record->linimasaProgramKerja->where('input_phase', 'Preparation')
                : collect();

            if ($linimasa->isNotEmpty()) {
                $totalTasks = $linimasa->count();
                $completedTasks = $linimasa->where('status', 1)->count();
                return "Persiapan ({$completedTasks}/{$totalTasks} Selesai)";
            }
            
            return 'Proses Persiapan';
        }

        if ($fase === 'Pelaksanaan') {
            $linimasa = $record->linimasaProgramKerja
                ? $record->linimasaProgramKerja->where('input_phase', 'Implementation and Monitoring')
                : collect();

            if ($linimasa->isNotEmpty()) {
                $totalTasks = $linimasa->count();
                $completedTasks = $linimasa->where('status', 1)->count();
                return "Pelaksanaan ({$completedTasks}/{$totalTasks} Selesai)";
            }

            return 'Sedang Berlangsung';
        }

        if ($fase === 'Evaluasi') {
            $approvalLpj = $record->approvalLpj;
            if ($approvalLpj) {
                $statusLpj = $approvalLpj->status_approved;
                return 'LPJ: ' . ($statusLpj instanceof StatusApproval ? $statusLpj->getLabel() : $statusLpj);
            }

            if ($record->lpj_submitted_at !== null) {
                return 'LPJ: Diajukan';
            }

            return 'LPJ: Belum Dibuat';
        }

        return $fase;
    }

    /**
     * Get the badge color for the status.
     */
    public static function getPhaseStatusColor(TanggalFrekuensiPelaksanaanProject $record): string
    {
        $fase = EventProgressCalculator::getFaseBerjalan($record);

        if ($fase === 'Desain') {
            $statusApproval = $record->tanggalPelaksanaanKegiatan?->programKerja?->status_approval;
            if ($statusApproval) {
                $val = is_object($statusApproval) && method_exists($statusApproval, 'name') 
                    ? $statusApproval->name 
                    : (string) $statusApproval;
                
                return match ($val) {
                    'DIAPPROVE_PLH' => 'success',
                    'DIAPPROVE_KEPALA_UNIT' => 'info',
                    'DIAJUKAN', 'DIAJUKAN_KE_PLH' => 'warning',
                    default => 'gray',
                };
            }
            return 'gray';
        }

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
            
            if ($record->status_perencanaan === StatusPerencanaan::SUBMITTED) {
                return 'warning';
            }
            
            return 'gray';
        }

        if ($fase === 'Persiapan') {
            $pencairan = $record->pengajuanPencairanAnggaran;
            if ($pencairan && $pencairan->isNotEmpty()) {
                $hasSubmitted = $pencairan->contains(fn($p) => $p->status_approval === StatusApprovalPencairanAnggaran::DIAJUKAN_KE_FINANCE);
                if ($hasSubmitted) {
                    return 'warning';
                }

                $hasRejected = $pencairan->contains(fn($p) => $p->status_approval === StatusApprovalPencairanAnggaran::DIREJECT_FINANCE);
                if ($hasRejected) {
                    return 'danger';
                }

                $latest = $pencairan->sortByDesc('created_at')->first();
                if ($latest->status_approval === StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE) {
                    return 'success';
                }
            }

            if ($record->status_persiapan !== null) {
                return 'success';
            }
            return 'warning';
        }

        if ($fase === 'Pelaksanaan') {
            return 'success';
        }

        if ($fase === 'Evaluasi') {
            $approvalLpj = $record->approvalLpj;
            if ($approvalLpj) {
                $val = is_object($approvalLpj->status_approved) && method_exists($approvalLpj->status_approved, 'name') 
                    ? $approvalLpj->status_approved->name 
                    : (string) $approvalLpj->status_approved;

                return match ($val) {
                    'DIAPPROVE_PLH' => 'success',
                    'DIAPPROVE_KEPALA_UNIT' => 'info',
                    'DIAJUKAN', 'DIAJUKAN_KE_PLH' => 'warning',
                    default => 'gray',
                };
            }
            if ($record->lpj_submitted_at !== null) {
                return 'warning';
            }
            return 'danger';
        }

        return 'gray';
    }
}
