<?php

namespace App\Services\ProgramKerja;

use App\Enums\StatusApproval;
use App\Jobs\OccuranceDatesProjectJob;
use App\Models\Darci;
use App\Models\KepalaUnit;
use App\Models\Organization;
use App\Models\ProgramKerja;
use App\Models\Scopes\ActiveTahunPelajaranScope;
use App\Models\TahunPelajaran;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class DuplicateProjectService
{
    /**
     * Replicate a single ProgramKerja strictly up to Design Phase.
     * Subsequent phases (Planning, Preparation, LPJ) are not copied.
     *
     * @param ProgramKerja $source
     * @param int $targetTahunPelajaranId
     * @param array $options
     * @return ProgramKerja|null Returns null if project already registered in target academic year.
     */
    public function duplicate(ProgramKerja $source, int $targetTahunPelajaranId, array $options = []): ?ProgramKerja
    {
        $targetProjectName = $options['nama_program_kerja'] ?? $source->nama_program_kerja;

        // Guard against duplicate duplication: check if already registered in target year (excluding soft-deleted)
        $alreadyExists = ProgramKerja::withoutGlobalScope(ActiveTahunPelajaranScope::class)
            ->where('id_tahun_pelajaran', $targetTahunPelajaranId)
            ->where('id_organization', $source->id_organization)
            ->where('nama_program_kerja', $targetProjectName)
            ->exists();

        if ($alreadyExists) {
            return null;
        }

        return DB::transaction(function () use ($source, $targetTahunPelajaranId, $targetProjectName, $options) {
            $targetYear = TahunPelajaran::withoutGlobalScopes()->find($targetTahunPelajaranId);
            $sourceYear = $source->tahunPelajaran ?? TahunPelajaran::withoutGlobalScopes()->find($source->id_tahun_pelajaran);

            $yearOffset = 1;
            if ($targetYear && $sourceYear) {
                $yearOffset = $targetYear->getStartYear() - $sourceYear->getStartYear();
            }
            if ($yearOffset < 0) {
                $yearOffset = 0;
            }

            $shouldShiftDates = $options['shift_dates'] ?? true;

            // 1. Replicate ProgramKerja header
            $newProject = $source->replicate([
                'stamps_diajukan',
                'stamps_diapprove_kepala_unit',
                'stamps_diapprove_plh',
                'batas_waktu_diapprove',
                'status_changed_by',
            ]);

            $newProject->id_tahun_pelajaran = $targetTahunPelajaranId;
            $newProject->nama_program_kerja = $targetProjectName;
            $newProject->status_approval = StatusApproval::PENDING;
            $newProject->status_phase = 'Design';
            $newProject->stamps_diajukan = null;
            $newProject->stamps_diapprove_kepala_unit = null;
            $newProject->stamps_diapprove_plh = null;
            $newProject->batas_waktu_diapprove = null;
            $newProject->status_changed_by = null;

            if ($shouldShiftDates && $yearOffset > 0) {
                if ($newProject->tanggal_mulai_rentang_program) {
                    $newProject->tanggal_mulai_rentang_program = Carbon::parse($newProject->tanggal_mulai_rentang_program)
                        ->addYears($yearOffset)->format('Y-m-d');
                }
                if ($newProject->tanggal_selesai_rentang_program) {
                    $newProject->tanggal_selesai_rentang_program = Carbon::parse($newProject->tanggal_selesai_rentang_program)
                        ->addYears($yearOffset)->format('Y-m-d');
                }
            }

            $newProject->save();

            // 2. Replicate Pivot: programOrganization
            $orgIds = $source->programOrganization()->allRelatedIds();
            if ($orgIds->isNotEmpty()) {
                $newProject->programOrganization()->sync($orgIds);
            }

            // 3. Replicate prokerPengembanganPembinaanHR
            if ($source->prokerPengembanganPembinaanHR()->withoutGlobalScopes()->exists()) {
                $newProject->prokerPengembanganPembinaanHR()->updateOrCreate([], ['id_program_kerja' => $newProject->id]);
            }

            // 4. Replicate programKerjaInvestasi
            if ($source->programKerjaInvestasi()->withoutGlobalScopes()->exists()) {
                $newProject->programKerjaInvestasi()->updateOrCreate([], ['id_program_kerja' => $newProject->id]);
            }

            // 5. Replicate Outcome -> IndikatorOutcome & OutputOutcome
            $sourceOutcomes = $source->outcome()->withoutGlobalScopes()
                ->with([
                    'indikatorOutcome' => fn($q) => $q->withoutGlobalScopes(),
                    'outputOutcome' => fn($q) => $q->withoutGlobalScopes(),
                ])->get();
            foreach ($sourceOutcomes as $outcome) {
                $newOutcome = $outcome->replicate();
                $newOutcome->id_program_kerja = $newProject->id;
                $newOutcome->save();

                foreach ($outcome->indikatorOutcome as $indikator) {
                    $newIndikator = $indikator->replicate(['aktual', 'attachment']);
                    $newIndikator->id_outcome = $newOutcome->id;
                    $newIndikator->aktual = null;
                    $newIndikator->attachment = null;
                    $newIndikator->save();
                }

                foreach ($outcome->outputOutcome as $output) {
                    $newOutput = $output->replicate();
                    $newOutput->id_outcome = $newOutcome->id;
                    $newOutput->save();
                }
            }

            // 6. Replicate 5 Fase & Aktivitas Kunci
            $sourceFases = $source->faseProgramKerja()->withoutGlobalScopes()
                ->with(['aktivitasKunci' => fn($q) => $q->withoutGlobalScopes()])->get();
            foreach ($sourceFases as $fase) {
                $newFase = $fase->replicate();
                $newFase->id_program_kerja = $newProject->id;
                $newFase->save();

                foreach ($fase->aktivitasKunci as $aktivitas) {
                    $newAktivitas = $aktivitas->replicate();
                    $newAktivitas->id_fase_program_kerja = $newFase->id;
                    $newAktivitas->save();
                }
            }

            // 7. Replicate Events (TanggalPelaksanaanKegiatan) - using active event data
            $sourceEvents = $source->tanggalPelaksanaanKegiatan()->withoutGlobalScopes()
                ->with([
                    'sasaranPeserta' => fn($q) => $q->withoutGlobalScopes(),
                    'biWeeklyDates' => fn($q) => $q->withoutGlobalScopes(),
                ])->get();

            $eventMap = [];
            foreach ($sourceEvents as $event) {
                $newEvent = $event->replicate(['is_event_tambahan']);
                $newEvent->id_program_kerja = $newProject->id;
                $newEvent->is_event_tambahan = false;

                if ($shouldShiftDates && $yearOffset > 0) {
                    if ($newEvent->tanggal_mulai_kegiatan) {
                        $newEvent->tanggal_mulai_kegiatan = Carbon::parse($newEvent->tanggal_mulai_kegiatan)
                            ->addYears($yearOffset)->format('Y-m-d');
                    }
                    if ($newEvent->tanggal_selesai_kegiatan) {
                        $newEvent->tanggal_selesai_kegiatan = Carbon::parse($newEvent->tanggal_selesai_kegiatan)
                            ->addYears($yearOffset)->format('Y-m-d');
                    }
                }

                $newEvent->save();
                $eventMap[$event->id] = $newEvent->id;

                foreach ($event->sasaranPeserta as $sasaran) {
                    $newSasaran = $sasaran->replicate();
                    $newSasaran->id_tgl_event = $newEvent->id;
                    $newSasaran->save();
                }

                if ($event->biWeeklyDates) {
                    $newBiweekly = $event->biWeeklyDates->replicate();
                    $newBiweekly->id_tgl_event = $newEvent->id;
                    $newBiweekly->save();
                }

                // Dispatch OccuranceDatesProjectJob to schedule occurrences in the new calendar year
                OccuranceDatesProjectJob::dispatch($newEvent);
            }

            // 8. Replicate Anggaran (RAB Desain) - using active/latest budget data from anggaran_program_kerja (not snapshot)
            $sourceAnggarans = $source->anggaranProgramKerja()->withoutGlobalScopes()->get();

            foreach ($sourceAnggarans as $anggaran) {
                $newAnggaran = $anggaran->replicate();
                $newAnggaran->id_program_kerja = $newProject->id;
                $newAnggaran->input_phase = $anggaran->input_phase ?? 'Desain';

                if ($anggaran->id_tanggal_pelaksanaan_kegiatan && isset($eventMap[$anggaran->id_tanggal_pelaksanaan_kegiatan])) {
                    $newAnggaran->id_tanggal_pelaksanaan_kegiatan = $eventMap[$anggaran->id_tanggal_pelaksanaan_kegiatan];
                } else {
                    $newAnggaran->id_tanggal_pelaksanaan_kegiatan = null;
                }

                $newAnggaran->save();
            }

            // 9. Replicate Aktor (RACI)
            $accountableDarciId = Darci::where('darci', 'Accountable')->value('id');
            $currentKepalaUnitEmployeeId = KepalaUnit::where('id_organization', $newProject->id_organization)->value('id_employee');
            $currentOrgName = Organization::find($newProject->id_organization)?->nama_organization;

            $sourceAktors = $source->aktor()->withoutGlobalScopes()->get();
            foreach ($sourceAktors as $aktor) {
                $newAktor = $aktor->replicate();
                $newAktor->id_program_kerja = $newProject->id;

                if ($accountableDarciId && $aktor->id_darci == $accountableDarciId) {
                    if ($currentKepalaUnitEmployeeId) {
                        $newAktor->id_employee = $currentKepalaUnitEmployeeId;
                    }
                    if ($currentOrgName) {
                        $newAktor->unit_bagian_terkait = $currentOrgName;
                    }
                }

                $newAktor->save();
            }

            return $newProject;
        });
    }
}
