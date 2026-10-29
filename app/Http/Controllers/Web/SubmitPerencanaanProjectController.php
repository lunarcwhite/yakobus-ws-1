<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;

use App\Models\ProgramKerja;
use App\Models\TanggalPelaksanaanKegiatan;
use App\Utils\Database\QueryUtils;
use Carbon\Carbon;
use Illuminate\Http\Request;

class SubmitPerencanaanProjectController extends Controller
{
    public function submitPerencanaan(Request $request)
    {
        // 1. Validate incoming request
        $validated = $request->validate([
            'idProject' => 'required|integer|exists:program_kerja,id',
            'idEvent' => 'required|integer|exists:tanggal_pelaksanaan_kegiatan,id',
        ]);

        // 2. Eager load all necessary relationships with ACL
        $eventQuery = TanggalPelaksanaanKegiatan::with([
            'programKerja.anggaranProgramKerja', // To get project details & budget
            'anggaranProgramKerja',              // To get event specific budget
            'employee',                          // PIC Event
            'sasaranPeserta.jenjang',            // Participants
            'sasaranPeserta.satuanPeserta',
            'daftarMateri',                      // Materials
            'panitiaEvent.aktorPanitiaProgramKerja', // Committee / Panitia
        ]);

        $event = QueryUtils::applyAccessControl($eventQuery, 'programKerja')
            ->where('id_program_kerja', $validated['idProject'])
            ->where('id', $validated['idEvent'])
            ->firstOrFail();

        // 3. Prepare calculated data for the view
        $mulai = Carbon::parse($event->tanggal_mulai_kegiatan);
        $selesai = Carbon::parse($event->tanggal_selesai_kegiatan);

        // Calculate total days (inclusive)
        $jumlahHari = $mulai->startOfDay()->diffInDays($selesai->startOfDay()) + 1;

        // Calculate total panitia (counting all actors assigned to panitia roles for this event)
        $jumlahPanitia = $event->panitiaEvent->sum(function ($panitia) {
            return $panitia->aktorPanitiaProgramKerja->count();
        });

        // Calculate total anggaran (budget) - assuming event level budget here
        $totalAnggaran = $event->anggaranProgramKerja->sum('total_budget_line');

        return view('perencanaan-project.submit-perencanaan', [
            'event' => $event,
            'project' => $event->programKerja,
            'jumlahHari' => $jumlahHari,
            'jumlahPanitia' => $jumlahPanitia,
            'totalAnggaran' => $totalAnggaran,
        ]);
    }

    public function submitPerencanaanBudget(Request $request)
    {
        $projectId = $request->get('projectId');
        $eventId = $request->get('eventId');

        // Fetch the project and event with ACL
        $projectQuery = ProgramKerja::with('organization');
        $project = QueryUtils::applyAccessControl($projectQuery)->where('id', $projectId)->firstOrFail();

        $eventQuery = TanggalPelaksanaanKegiatan::with([
            'employee',
            'approvalProposal',
            'sasaranPeserta.jenjang',
            'sasaranPeserta.satuanPeserta',
            'kegiatanOutputKunci.outputOutcome',
            'tujuanEvent',
            'linimasaProgramKerja',
            'panitiaEvent',
            'karakterSpiritualEvent.tujuanKarakterSpiritual',
            'daftarMateri',
            'daftarSdmNonPanitia',
            'kebutuhanEvent',
            'rundownTanggal',
        ]);

        $event = QueryUtils::applyAccessControl($eventQuery, 'programKerja')
            ->where('id_program_kerja', $projectId)
            ->where('id', $eventId)
            ->firstOrFail();

        // Design uses the same complete snapshot dataset as the Design modal,
        // including snapshots whose original active line has been deleted.
        $isDesign = $request->get('phase') === 'design';
        $hasDesignSnapshot = $isDesign && $event->updateAnggaranProgramKerja()->exists();
        $budgetQuery = $hasDesignSnapshot
            ? $event->updateAnggaranProgramKerja()
            : $event->anggaranProgramKerja();

        // Before a snapshot exists, only original Design lines belong to Design.
        if ($isDesign && ! $hasDesignSnapshot) {
            $budgetQuery->where(function ($query) {
                $query->whereNull('input_phase')->orWhere('input_phase', '!=', 'Planning');
            });
        }

        $anggarans = $budgetQuery->with([
            'itemAnggaran',
            'satuanKuantitas',
            'satuanFrekuensi',
            'satuanVolume',
            'sumberDana',
        ])
            ->where('id_program_kerja', $projectId)
            ->get();

        $filename = preg_replace('/[\\\\\/]/', '-', $event->nama_kegiatan ?? $eventId);
        return \Barryvdh\DomPDF\Facade\Pdf::loadView('perencanaan-project.submit-budget', compact('project', 'event', 'anggarans'))
            ->setPaper('a4', 'landscape')
            ->stream('Budget-' . str_replace(' ', '-', $filename) . '.pdf');
    }
}
