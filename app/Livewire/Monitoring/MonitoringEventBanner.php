<?php

namespace App\Livewire\Monitoring;

use App\Models\TanggalPelaksanaanKegiatan;
use App\Models\TanggalFrekuensiPelaksanaanProject;
use App\Enums\StatusFrekuensi;
use App\Utils\Database\QueryUtils;
use App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\TanggalFrekuensiPelaksanaanProjectResource;
use App\Filament\Resources\TanggalPelaksanaanKegiatans\TanggalPelaksanaanKegiatanResource;
use App\Utils\Formater\ProgramKerjaPicPicker;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class MonitoringEventBanner extends Component
{
    public bool $isVisible = false;

    public function mount()
    {
        $user = Auth::user();
        $isDashboard = request()->path() === 'admin' || request()->routeIs('filament.admin.pages.dashboard');

        if ($user && $user->hasRole(['PIC', 'PIC_EVENT']) && $isDashboard) {
            $this->isVisible = true;
        }
    }

    public function getEventsProperty()
    {
        $user = Auth::user();
        if (!$user || !$user->hasRole(['PIC', 'PIC_EVENT'])) {
            return collect();
        }

        $eventQuery = TanggalPelaksanaanKegiatan::query();
        QueryUtils::applyAccessControl($eventQuery, 'programKerja');
        $eventIds = $eventQuery->pluck('id');

        $freqQuery = TanggalFrekuensiPelaksanaanProject::query()
            ->whereIn('id_tanggal_pelaksanaan_kegiatan', $eventIds)
            ->with([
                'tanggalPelaksanaanKegiatan.programKerja',
                'tanggalPelaksanaanKegiatan.employee',
                'linimasaProgramKerja'
            ])
            ->where(function ($q) {
                $q->whereHas('tanggalPelaksanaanKegiatan', function ($sq) {
                    $sq->whereIn('frekuensi', [
                        StatusFrekuensi::Bulanan,
                        StatusFrekuensi::Bulan2,
                        StatusFrekuensi::Kuartal,
                    ]);
                })
                    ->orWhere(function ($sq) {
                        $sq->where(function ($ssq) {
                            $ssq->whereHas('tanggalPelaksanaanKegiatan', function ($sssq) {
                                $sssq->whereNotIn('frekuensi', [
                                    StatusFrekuensi::Bulanan,
                                    StatusFrekuensi::Bulan2,
                                    StatusFrekuensi::Kuartal,
                                ])->orWhereNull('frekuensi');
                            });
                        })
                            ->whereRaw('id = (
                                SELECT t2.id 
                                FROM tanggal_frekuensi_pelaksanaan_projects t2 
                                WHERE t2.id_tanggal_pelaksanaan_kegiatan = tanggal_frekuensi_pelaksanaan_projects.id_tanggal_pelaksanaan_kegiatan
                                ORDER BY t2.tanggal_mulai ASC, t2.id ASC
                                LIMIT 1
                            )');
                    });
            })
            ->orderBy('tanggal_mulai', 'asc')
            ->limit(3);

        return $freqQuery->get();
    }

    public function getFaseBerjalan(TanggalFrekuensiPelaksanaanProject $record): string
    {
        return \App\Utils\Event\EventProgressCalculator::getFaseBerjalan($record);
    }

    public function getFaseColor(string $fase): string
    {
        return \App\Utils\Event\EventProgressCalculator::getFaseColor($fase);
    }

    public function getStatusEvent(TanggalFrekuensiPelaksanaanProject $record): string
    {
        return \App\Utils\Event\EventStatusCalculator::calculatePlanningStatus($record->linimasaProgramKerja());
    }

    public function getStatusColor(string $status): string
    {
        return \App\Utils\Event\EventStatusCalculator::getStatusColor($status);
    }

    public function getPic(TanggalFrekuensiPelaksanaanProject $record): string
    {
        if (!Auth::user()->hasRole('PIC')) {
            $programKerja = $record->tanggalPelaksanaanKegiatan?->programKerja ?? null;
            if ($programKerja) {
                return ProgramKerjaPicPicker::get($programKerja) ?? '-';
            }
        }

        return $record->tanggalPelaksanaanKegiatan?->employee?->nama ?? '-';
    }

    public function getTanggalPelaksanaan(TanggalFrekuensiPelaksanaanProject $record): string
    {
        $parentRecord = $record->tanggalPelaksanaanKegiatan;
        if (!$parentRecord) return '-';
        $frekuensi = $parentRecord->frekuensi;
        $formatDate = fn($date) => $date ? Carbon::parse($date)->translatedFormat('d M Y') : '?';

        if (StatusFrekuensi::isSingleTanggalValue($frekuensi)) {
            $relasiDates = $parentRecord->tanggalFrekuensiPelaksanaanProject;
            $minDate = $relasiDates->min('tanggal_mulai');
            $maxDate = $relasiDates->max('tanggal_selesai');

            $textHari = '';
            if ($frekuensi === StatusFrekuensi::BiWeekly && $parentRecord->biWeeklyDates) {
                $textHari = " ({$parentRecord->biWeeklyDates->hari1}, {$parentRecord->biWeeklyDates->hari2})";
            }

            return $formatDate($minDate) . ' - ' . $formatDate($maxDate) . $textHari;
        }

        return $formatDate($record->tanggal_mulai) . ' - ' . $formatDate($record->tanggal_selesai);
    }

    public function getUrl(TanggalFrekuensiPelaksanaanProject $record): string
    {
        $fase = $this->getFaseBerjalan($record);
        if (in_array($fase, ['Desain', 'Perencanaan'])) {
            return TanggalPelaksanaanKegiatanResource::getUrl('view', ['record' => $record->id_tanggal_pelaksanaan_kegiatan]);
        } else {
            return TanggalFrekuensiPelaksanaanProjectResource::getUrl('view-persiapan', ['record' => $record->id]);
        }
    }

    public function render()
    {
        return view('livewire.monitoring.monitoring-event-banner');
    }
}
