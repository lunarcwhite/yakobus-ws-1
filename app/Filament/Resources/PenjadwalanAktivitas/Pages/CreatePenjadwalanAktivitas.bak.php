<?php

namespace App\Filament\Resources\PenjadwalanAktivitas\Pages;

use App\Filament\Resources\PenjadwalanAktivitas\PenjadwalanAktivitasResource;
use App\Models\PenjadwalanAktivitasApproval;
use App\Models\PenjadwalanAktivitasUnit;
use App\Utils\ScheduleConflict\ScheduleConflictChecker;
use Filament\Actions\Action;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\HtmlString;

class CreatePenjadwalanAktivitasBak extends CreateRecord
{
    protected static string $resource = PenjadwalanAktivitasResource::class;

    public bool $ignoreConflicts = false;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl("index");
    }

    public function getHeading(): string|Htmlable
    {
        return "Tambah Event";
    }

    public function openConflictConfirmationAction(): Action
    {
        return Action::make("openConflictConfirmation")
            ->requiresConfirmation()
            ->modalHeading("Konflik Jadwal Terdeteksi")
            ->modalDescription(
                fn(array $arguments) => new HtmlString(
                    $arguments["message"] ?? "",
                ),
            )
            ->modalSubmitActionLabel("Tetap Buat (Abaikan Konflik)")
            ->color("warning")
            ->action(function () {
                $this->ignoreConflicts = true;
                $this->create();
            });
    }

    protected function beforeCreate(): void
    {
        if ($this->ignoreConflicts) {
            return;
        }

        $data = $this->data;

        $tglMulai = $data["tanggal_mulai"] ?? null;
        $jamMulai = $data["jam_mulai"] ?? "00:00:00";
        $tglSelesai = $data["tanggal_selesai"] ?? null;
        $jamSelesai = $data["jam_selesai"] ?? "23:59:59";
        $kategoriId = $data["kategori"] ?? null;

        if (!$tglMulai || !$tglSelesai) {
            return;
        }

        $checker = new ScheduleConflictChecker();

        $htmlResult = $checker
            ->setOrganizationId(Auth::user()->id_organization)
            ->setKategoriBakuId($kategoriId)
            ->setActivities([
                [
                    "tanggal_mulai_kegiatan" => "$tglMulai $jamMulai",
                    "tanggal_selesai_kegiatan" => "$tglSelesai $jamSelesai",
                ],
            ])
            ->getFormattedHtmlResult();

        if (!empty($htmlResult)) {
            $this->mountAction("openConflictConfirmation", [
                "message" => $htmlResult,
            ]);

            $this->halt();
        }
    }

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data["created_by"] = Auth::user()->id_organization;

        // Ensure id_program_kerja is explicitly null (optional, depending on DB default)
        $data["id_program_kerja"] = null;

        return $data;
    }

    protected function afterCreate(): void
    {
        $attachedUnits = $this->record->organisasi;
        $currentUserOrgId = Auth::user()->id_organization;

        foreach ($attachedUnits as $unit) {
            $status = $unit->id == $currentUserOrgId ? "approved" : "pending";

            PenjadwalanAktivitasApproval::create([
                "activity_id" => $this->record->id,
                "unit_id" => $unit->id,
                "status" => $status,
            ]);

            if ($status == "approved") {
                PenjadwalanAktivitasUnit::create([
                    "activity_id" => $this->record->id,
                    "unit_id" => $unit->id,
                ]);
            }
        }
    }
}
