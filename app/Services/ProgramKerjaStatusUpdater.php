<?php

namespace App\Services;

use App\Enums\StatusApproval;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Auth\Authenticatable;

class ProgramKerjaStatusUpdater
{
    private const ALLOWED_TRANSITIONS = [
        StatusApproval::PENDING->value => [
            StatusApproval::DIAJUKAN->value,
        ],

        StatusApproval::DIAJUKAN->value => [
            StatusApproval::DIAPPROVE_KEPALA_UNIT->value,
            StatusApproval::DIREJECT_KEPALA_UNIT->value,
        ],

        StatusApproval::DIAPPROVE_KEPALA_UNIT->value => [
            StatusApproval::DIAJUKAN_KE_PLH->value,
        ],

        StatusApproval::DIAJUKAN_KE_PLH->value => [
            StatusApproval::DIAPPROVE_PLH->value,
            StatusApproval::DIREJECT_PLH->value,
        ],

        // Resubmit rule: setelah reject, user harus ajukan kembali
        StatusApproval::DIREJECT_KEPALA_UNIT->value => [
            StatusApproval::DIAJUKAN->value,
        ],
        StatusApproval::DIREJECT_PLH->value => [
            StatusApproval::DIAJUKAN->value,
            StatusApproval::DIAJUKAN_KE_PLH->value,
        ],

        StatusApproval::DIAPPROVE_PLH->value => [
            // final
        ],
    ];

    public function canTransition(StatusApproval $from, StatusApproval $to): bool
    {
        $allowed = self::ALLOWED_TRANSITIONS[$from->value] ?? [];
        return in_array($to->value, $allowed, true);
    }

    public function assertCanTransition(StatusApproval $from, StatusApproval $to): void
    {
        if (! $this->canTransition($from, $to)) {
            throw new AuthorizationException("Transisi status tidak valid: {$from->name} → {$to->name}");
        }
    }

    /**
     * Untuk update per-record (strict, bisa enforce transition).
     */
    public function update(
        $record,
        StatusApproval $toStatus,
        ?string $phase = null,
        ?Authenticatable $actor = null,
        bool $enforceTransition = true,
    ): void {
        $actor ??= auth()->user();

        $fromStatus = $record->status_approval instanceof StatusApproval
            ? $record->status_approval
            : StatusApproval::from((int) $record->status_approval);

        if ($enforceTransition) {
            $this->assertCanTransition($fromStatus, $toStatus);
        }

        $record->update($this->payload(
            toStatus: $toStatus,
            actor: $actor,
            phase: $phase,
        ));

        if (in_array($toStatus, [StatusApproval::DIAPPROVE_KEPALA_UNIT, StatusApproval::DIAPPROVE_PLH])) {
            if ($record instanceof \Illuminate\Database\Eloquent\Model && $record->getKey()) {
                app(\App\Services\ReviewNotes\ReviewNoteService::class)->autoResolveOnApproval($record);
            }
        }
    }

    /**
     * Untuk bulk update: menghasilkan array update yang konsisten.
     * (Transisi valid biasanya sudah dijaga oleh where('status_approval', ...))
     */
    public function payload(
        StatusApproval $toStatus,
        ?Authenticatable $actor = null,
        ?string $phase = null,
        ?string $forceChangedBy = null, // kalau kamu mau hardcode 'Kepala Unit' / 'PLH' seperti kode asli
    ): array {
        $actor ??= auth()->user();

        $roleName = $forceChangedBy ?: (
            $actor?->hasRole('KEPALA_UNIT')
            ? 'Kepala Unit'
            : ($actor?->hasRole('PLH') ? 'PLH' : 'Unit')
        );

        $updateData = [
            'status_approval' => $toStatus,
            'status_changed_by' => $roleName,
        ];

        if ($phase !== null) {
            $updateData['status_phase'] = $phase;
        }

        $timestampFields = [
            StatusApproval::DIAJUKAN->value => 'stamps_diajukan',
            StatusApproval::DIAPPROVE_KEPALA_UNIT->value => 'stamps_diapprove_kepala_unit',
            StatusApproval::DIAJUKAN_KE_PLH->value => 'stamps_diajukan_ke_plh',
            StatusApproval::DIAPPROVE_PLH->value => 'stamps_diapprove_plh',
        ];

        if (isset($timestampFields[$toStatus->value])) {
            $updateData[$timestampFields[$toStatus->value]] = now();
        }

        if ($toStatus === StatusApproval::DIAJUKAN) {
            $updateData['batas_waktu_diapprove'] = now()->addWeekdays(5);
        }

        return $updateData;
    }
}
