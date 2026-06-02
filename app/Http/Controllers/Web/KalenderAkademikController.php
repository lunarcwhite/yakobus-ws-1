<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;

use Illuminate\Http\Request;

class KalenderAkademikController extends Controller
{
    public function preview($id)
    {
        $kalender = \App\Models\KalenderAkademik::with(['organization', 'tahunPelajaran', 'programKerja.tanggalPelaksanaanKegiatan.tanggalFrekuensiPelaksanaanProject', 'programKerja.kategoriProgramKerja'])->findOrFail($id);

        if (auth()->user()->id_organization != $kalender->id_organization) {
            abort(403);
        }

        $events = [];
        $detailEventsRaw = [];
        $kategoriAktif = $kalender->kategori_aktif ?? [];

        // Normalize array (sometimes json is casted as string array)
        $kategoriAktif = array_map('strval', $kategoriAktif);

        foreach ($kalender->programKerja as $pk) {
            $kategoriId = (string) $pk->id_kategori_program_kerja;

            if (!empty($kategoriAktif) && !in_array($kategoriId, $kategoriAktif)) {
                continue;
            }

            foreach ($pk->tanggalPelaksanaanKegiatan as $tgl) {
                if ($tgl->tanggal_mulai_kegiatan) {
                    $bulanTahun = \Carbon\Carbon::parse($tgl->tanggal_mulai_kegiatan)->translatedFormat('F Y');
                    $tanggalFormat = \App\Utils\Formater\FormatRangeTanggal::format($tgl->tanggal_mulai_kegiatan, $tgl->tanggal_selesai_kegiatan, false);

                    // Remove year from tanggalFormat for concise display like "11-12"
                    $tanggalSingkat = preg_replace('/\s+\d{4}$/', '', $tanggalFormat);

                    $events[] = [
                        'bulanTahun' => $bulanTahun,
                        'bulanTahunParsed' => \Carbon\Carbon::parse($tgl->tanggal_mulai_kegiatan)->startOfMonth(),
                        'tanggal' => $tanggalSingkat,
                        'tanggalParsed' => \Carbon\Carbon::parse($tgl->tanggal_mulai_kegiatan),
                        'deskripsi' => $tgl->nama_kegiatan ?? $pk->nama_program_kerja,
                        'kategori' => $pk->kategoriProgramKerja ? $pk->kategoriProgramKerja->kategori_program_kerja : '-',
                        'kategori_id' => $kategoriId,
                    ];

                    $hasFreqDates = $tgl->frekuensi && $tgl->frekuensi->value > 0 && $tgl->tanggalFrekuensiPelaksanaanProject && $tgl->tanggalFrekuensiPelaksanaanProject->count() > 0;
                    if ($hasFreqDates) {
                        $groupedByMonth = $tgl->tanggalFrekuensiPelaksanaanProject->groupBy(function ($tf) {
                            return \Carbon\Carbon::parse($tf->tanggal_mulai)->format('Y-m');
                        });

                        foreach ($groupedByMonth as $monthKey => $tfs) {
                            $firstTf = $tfs->sortBy('tanggal_mulai')->first();
                            $lastTf = $tfs->sortByDesc(function ($tf) {
                                return $tf->tanggal_selesai ?: $tf->tanggal_mulai;
                            })->first();

                            $detailBulanTahun = \Carbon\Carbon::parse($firstTf->tanggal_mulai)->translatedFormat('F Y');
                            
                            $endDateToUse = $lastTf->tanggal_selesai ?: $lastTf->tanggal_mulai;
                            $detailTanggalFormat = \App\Utils\Formater\FormatRangeTanggal::format($firstTf->tanggal_mulai, $endDateToUse, false);
                            $detailTanggalSingkat = preg_replace('/\s+\d{4}$/', '', $detailTanggalFormat);
                            
                            $detailBaseDesc = $firstTf->nama_sub_kegiatan ?? ($tgl->nama_kegiatan ?? $pk->nama_program_kerja);
                            
                            $detailEventsRaw[] = [
                                'bulanTahun' => $detailBulanTahun,
                                'bulanTahunParsed' => \Carbon\Carbon::parse($firstTf->tanggal_mulai)->startOfMonth(),
                                'tanggal' => $detailTanggalSingkat,
                                'tanggalParsed' => \Carbon\Carbon::parse($firstTf->tanggal_mulai),
                                'deskripsi' => $detailBaseDesc,
                                'kategori' => $pk->kategoriProgramKerja ? $pk->kategoriProgramKerja->kategori_program_kerja : '-',
                                'kategori_id' => $kategoriId,
                            ];
                        }
                    } else {
                        $detailEventsRaw[] = [
                            'bulanTahun' => $bulanTahun,
                            'bulanTahunParsed' => \Carbon\Carbon::parse($tgl->tanggal_mulai_kegiatan)->startOfMonth(),
                            'tanggal' => $tanggalSingkat,
                            'tanggalParsed' => \Carbon\Carbon::parse($tgl->tanggal_mulai_kegiatan),
                            'deskripsi' => $tgl->nama_kegiatan ?? $pk->nama_program_kerja,
                            'kategori' => $pk->kategoriProgramKerja ? $pk->kategoriProgramKerja->kategori_program_kerja : '-',
                            'kategori_id' => $kategoriId,
                        ];
                    }
                }
            }
        }

        usort($events, function ($a, $b) {
            $monthCmp = $a['bulanTahunParsed'] <=> $b['bulanTahunParsed'];
            if ($monthCmp !== 0) return $monthCmp;
            return $a['tanggalParsed'] <=> $b['tanggalParsed'];
        });

        usort($detailEventsRaw, function ($a, $b) {
            $monthCmp = $a['bulanTahunParsed'] <=> $b['bulanTahunParsed'];
            if ($monthCmp !== 0) return $monthCmp;
            return $a['tanggalParsed'] <=> $b['tanggalParsed'];
        });

        $groupedEvents = collect($events)->groupBy('bulanTahun');
        $groupedDetailEvents = collect($detailEventsRaw)->groupBy('bulanTahun');
        $kategoriList = \App\Models\KategoriProgramKerja::whereIn('id', $kategoriAktif)->get();
        $totalEvents = count($events);

        $conflicts = [];
        if ($kalender->show_conflicts && $kalender->programKerja->count() > 0) {
            $allEvents = $kalender->programKerja->flatMap->tanggalPelaksanaanKegiatan;
            if ($allEvents->count() > 0) {
                $checker = (new \App\Utils\ScheduleConflict\ScheduleConflictChecker())
                    ->setOrganizationId($kalender->id_organization)
                    ->setActivities($allEvents);
                $conflicts = $checker->check();
            }
        }

        return view('kalender-akademik-preview', compact('kalender', 'groupedEvents', 'groupedDetailEvents', 'kategoriList', 'totalEvents', 'conflicts'));
    }
}
