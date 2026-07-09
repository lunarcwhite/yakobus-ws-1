<?php

namespace App\Utils\Event;

use App\Models\TanggalFrekuensiPelaksanaanProject;
use App\Models\TanggalPelaksanaanKegiatan;
use App\Enums\StatusApprovalProposal;
use App\Enums\StatusApprovalPencairanAnggaran;
use App\Enums\StatusApproval;
use App\Enums\StatusPerencanaan;

class EventPhaseStatusCalculator
{
    /**
     * Get the status label for the current phase of the event.
     */
    public static function getPhaseStatusLabel(mixed $record): string
    {
        if ($record instanceof TanggalPelaksanaanKegiatan) {
            $fase = EventProgressCalculator::getFaseBerjalanForEvent($record);
            $eventModel = $record;
        } else {
            $fase = EventProgressCalculator::getFaseBerjalan($record);
            $eventModel = $record->tanggalPelaksanaanKegiatan;
        }

        if ($fase === 'Desain') {
            $statusApproval = $eventModel?->programKerja?->status_approval;
            return $statusApproval 
                ? 'Project: ' . $statusApproval->getLabel() 
                : 'Project: Not Submitted';
        }

        if ($fase === 'Perencanaan') {
            $proposal = $eventModel?->approvalProposal;
            if ($proposal && $proposal->status_approved instanceof StatusApprovalProposal) {
                return 'Proposal: ' . $proposal->status_approved->getLabel();
            }
            
            $statusPerencanaan = $record instanceof TanggalPelaksanaanKegiatan
                ? ($record->tanggalFrekuensiPelaksanaanProject->first()?->status_perencanaan)
                : $record->status_perencanaan;

            if ($statusPerencanaan === StatusPerencanaan::SUBMITTED) {
                return 'Planning: Submitted';
            }
            
            return 'Planning: Draft';
        }

        if ($fase === 'Persiapan') {
            $pencairan = $eventModel?->pengajuanPencairanAnggaran;
            if ($pencairan && $pencairan->isNotEmpty()) {
                $hasSubmitted = $pencairan->contains(fn($p) => $p->status_approval === StatusApprovalPencairanAnggaran::DIAJUKAN_KE_FINANCE);
                if ($hasSubmitted) {
                    return 'Disbursement: Submitted to Finance';
                }

                $hasRejected = $pencairan->contains(fn($p) => $p->status_approval === StatusApprovalPencairanAnggaran::DIREJECT_FINANCE);
                if ($hasRejected) {
                    return 'Disbursement: Rejected by Finance';
                }

                $latest = $pencairan->sortByDesc('created_at')->first();
                return 'Disbursement: ' . $latest->status_approval->getLabel();
            }

            $statusPersiapan = $record instanceof TanggalPelaksanaanKegiatan
                ? ($record->tanggalFrekuensiPelaksanaanProject->every(fn($f) => $f->status_persiapan !== null))
                : ($record->status_persiapan !== null);

            if ($statusPersiapan) {
                return 'Preparation Completed';
            }
            
            $linimasa = $record->linimasaProgramKerja
                ? $record->linimasaProgramKerja->where('input_phase', 'Preparation')
                : collect();

            if ($linimasa->isNotEmpty()) {
                $totalTasks = $linimasa->count();
                $completedTasks = $linimasa->where('status', 1)->count();
                return "Preparation ({$completedTasks}/{$totalTasks} Completed)";
            }
            
            return 'Preparation Process';
        }

        if ($fase === 'Pelaksanaan') {
            $linimasa = $record->linimasaProgramKerja
                ? $record->linimasaProgramKerja->where('input_phase', 'Implementation and Monitoring')
                : collect();

            if ($linimasa->isNotEmpty()) {
                $totalTasks = $linimasa->count();
                $completedTasks = $linimasa->where('status', 1)->count();
                return "Implementation ({$completedTasks}/{$totalTasks} Completed)";
            }

            return 'In Progress';
        }

        if ($fase === 'Evaluasi') {
            $approvalLpj = null;
            if ($record instanceof TanggalPelaksanaanKegiatan) {
                $freqIds = $record->tanggalFrekuensiPelaksanaanProject->pluck('id');
                $approvalLpj = \App\Models\ApprovalLpj::whereIn('id_tgl_frekuensi', $freqIds)->first();
            } else {
                $approvalLpj = $record->approvalLpj;
            }

            if ($approvalLpj) {
                $statusLpj = $approvalLpj->status_approved;
                return 'LPJ: ' . ($statusLpj instanceof StatusApprovalProposal ? $statusLpj->getLabel() : $statusLpj);
            }

            $lpjSubmitted = $record instanceof TanggalPelaksanaanKegiatan
                ? $record->tanggalFrekuensiPelaksanaanProject->contains(fn($f) => $f->lpj_submitted_at !== null)
                : ($record->lpj_submitted_at !== null);

            if ($lpjSubmitted) {
                return 'LPJ: Submitted';
            }

            return 'LPJ: Not Created';
        }

        return $fase;
    }

    /**
     * Get the badge color for the status.
     */
    public static function getPhaseStatusColor(mixed $record): string
    {
        if ($record instanceof TanggalPelaksanaanKegiatan) {
            $fase = EventProgressCalculator::getFaseBerjalanForEvent($record);
            $eventModel = $record;
        } else {
            $fase = EventProgressCalculator::getFaseBerjalan($record);
            $eventModel = $record->tanggalPelaksanaanKegiatan;
        }

        if ($fase === 'Desain') {
            $statusApproval = $eventModel?->programKerja?->status_approval;
            if ($statusApproval) {
                $val = $statusApproval instanceof \UnitEnum 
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
            $proposal = $eventModel?->approvalProposal;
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
            
            $statusPerencanaan = $record instanceof TanggalPelaksanaanKegiatan
                ? ($record->tanggalFrekuensiPelaksanaanProject->first()?->status_perencanaan)
                : $record->status_perencanaan;

            if ($statusPerencanaan === StatusPerencanaan::SUBMITTED) {
                return 'warning';
            }
            
            return 'gray';
        }

        if ($fase === 'Persiapan') {
            $pencairan = $eventModel?->pengajuanPencairanAnggaran;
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

            $statusPersiapan = $record instanceof TanggalPelaksanaanKegiatan
                ? ($record->tanggalFrekuensiPelaksanaanProject->every(fn($f) => $f->status_persiapan !== null))
                : ($record->status_persiapan !== null);

            if ($statusPersiapan) {
                return 'success';
            }
            return 'warning';
        }

        if ($fase === 'Pelaksanaan') {
            return 'success';
        }

        if ($fase === 'Evaluasi') {
            $approvalLpj = null;
            if ($record instanceof TanggalPelaksanaanKegiatan) {
                $freqIds = $record->tanggalFrekuensiPelaksanaanProject->pluck('id');
                $approvalLpj = \App\Models\ApprovalLpj::whereIn('id_tgl_frekuensi', $freqIds)->first();
            } else {
                $approvalLpj = $record->approvalLpj;
            }

            if ($approvalLpj) {
                $val = $approvalLpj->status_approved instanceof \UnitEnum 
                    ? $approvalLpj->status_approved->name 
                    : (string) $approvalLpj->status_approved;

                return match ($val) {
                    'DIAPPROVE_PLH' => 'success',
                    'DIAPPROVE_KEPALA_UNIT' => 'info',
                    'DIAJUKAN', 'DIAJUKAN_KE_PLH' => 'warning',
                    default => 'gray',
                };
            }

            $lpjSubmitted = $record instanceof TanggalPelaksanaanKegiatan
                ? $record->tanggalFrekuensiPelaksanaanProject->contains(fn($f) => $f->lpj_submitted_at !== null)
                : ($record->lpj_submitted_at !== null);

            if ($lpjSubmitted) {
                return 'warning';
            }
            return 'danger';
        }

        return 'gray';
    }
}
