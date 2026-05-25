<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class KalenderAkademikController extends Controller
{
    public function preview($id)
    {
        $kalender = \App\Models\KalenderAkademik::with(['organization', 'tahunPelajaran', 'programKerja.tanggalPelaksanaanKegiatan', 'programKerja.kategoriProgramKerja'])->findOrFail($id);

        if (auth()->user()->id_organization != $kalender->id_organization) {
            abort(403);
        }

        $events = [];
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
                    $tanggalFormat = \App\Utils\FormatRangeTanggal::format($tgl->tanggal_mulai_kegiatan, $tgl->tanggal_selesai_kegiatan, false);
                    
                    // Remove year from tanggalFormat for concise display like "11-12"
                    $tanggalSingkat = preg_replace('/\s+\d{4}$/', '', $tanggalFormat);
                    
                    $events[] = [
                        'bulanTahun' => $bulanTahun,
                        'bulanTahunParsed' => \Carbon\Carbon::parse($tgl->tanggal_mulai_kegiatan)->startOfMonth(),
                        'tanggal' => $tanggalSingkat,
                        'deskripsi' => $tgl->nama_kegiatan ?? $pk->nama_program_kerja,
                        'kategori' => $pk->kategoriProgramKerja ? $pk->kategoriProgramKerja->kategori_program_kerja : '-',
                        'kategori_id' => $kategoriId,
                    ];
                }
            }
        }
        
        usort($events, function($a, $b) {
            return $a['bulanTahunParsed'] <=> $b['bulanTahunParsed'];
        });

        $groupedEvents = collect($events)->groupBy('bulanTahun');
        $kategoriList = \App\Models\KategoriProgramKerja::whereIn('id', $kategoriAktif)->get();
        $totalEvents = count($events);

        $conflicts = [];
        if ($kalender->show_conflicts && $kalender->programKerja->count() > 0) {
            $allEvents = $kalender->programKerja->flatMap->tanggalPelaksanaanKegiatan;
            if ($allEvents->count() > 0) {
                $checker = (new \App\Utils\ScheduleConflictChecker())
                    ->setOrganizationId($kalender->id_organization)
                    ->setActivities($allEvents);
                $conflicts = $checker->check();
            }
        }
        
        return view('kalender-akademik-preview', compact('kalender', 'groupedEvents', 'kategoriList', 'totalEvents', 'conflicts'));
    }
