<?php

namespace App\Filament\Pages\Penjadwalan;

use App\Models\KalenderAkademik as ModelsKalenderAkademik;
use App\Models\KategoriProgramKerja;
use App\Models\ProgramKerja;
use App\Models\TahunPelajaran;
use BackedEnum;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Notifications\Notification;
use Filament\Pages\Page;

use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Override;
use UnitEnum;

class KalenderAkademik extends Page
{
    // use HasPageShield;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::CalendarDays;

    protected static string|UnitEnum|null $navigationGroup = 'Dokumen';

    protected static ?string $navigationLabel = 'Kalender Pendidikan';

    protected static ?string $title = 'Kalender Pendidikan';

    protected ?string $heading = '';

    protected Width|string|null $maxContentWidth = 'full';

    protected string $view = 'filament.pages.penjadwalan.kalender-akademik';

    public static function shouldRegisterNavigation(): bool
    {
        return (auth()->user()?->hasRole([
            'SUPER_ADMIN', 'PLH', 'YAYASAN', 'PENGURUS_YAYASAN', 'KEPALA_UNIT',
            'UNIT', 'MANAJEMEN', 'PURCHASING', 'PIC', 'PIC_EVENT', 'PIC_LINIMASA',
        ]) ?? false) && parent::shouldRegisterNavigation();
    }

    public $tahunPelajaranOptions = [];
    public $kategoriOptions = [];
    public $programKerjaOptions = [];
    public $liburOptions = [];
    public $pondasiOptions = [];

    public $selectedTahunPelajaran = null;
    public $kategoriEnabled = [];
    public $selectedProgramKerja = [];
    public $eventConfig = [];
    public $showConflicts = true;
    public $schoolInfo = [
        'name' => '',
        'yayasan' => '',
    ];

    public function mount()
    {
        $this->tahunPelajaranOptions = TahunPelajaran::withoutGlobalScopes()->pluck('tahun_pelajaran', 'id')->toArray();
        $this->kategoriOptions = KategoriProgramKerja::select('id', 'kategori_program_kerja')->get()->toArray();

        $this->liburOptions = \App\Models\PenjadwalanHariLibur::all()->toArray();
        $this->pondasiOptions = \App\Models\PenjadwalanHariPondasi::all()->toArray();

        // Default select current/active tahun pelajaran if available
        $this->selectedTahunPelajaran = session('tahun_pelajaran_aktif') ?? TahunPelajaran::currentId() ?? TahunPelajaran::withoutGlobalScopes()->orderBy('id', 'desc')->value('id');

        $this->loadKalender();
    }

    public function updatedSelectedTahunPelajaran()
    {
        $this->loadKalender();
    }

    public function loadKalender()
    {
        if (!$this->selectedTahunPelajaran) {
            $this->schoolInfo = ['name' => '', 'yayasan' => ''];
            $this->showConflicts = true;
            $this->kategoriEnabled = [];
            foreach ($this->kategoriOptions as $opt) {
                $this->kategoriEnabled[$opt['id']] = true;
            }
            $this->kategoriEnabled['none'] = true;
            $this->selectedProgramKerja = [];
            $this->eventConfig = [];
            $this->programKerjaOptions = [];
            return;
        }

        $user = auth()->user();
        $this->programKerjaOptions = ProgramKerja::withoutGlobalScope(\App\Models\Scopes\ActiveTahunPelajaranScope::class)
            ->whereIn('id_organization', $user->organizationIds())
            ->where('id_tahun_pelajaran', $this->selectedTahunPelajaran)
            ->with(['tanggalPelaksanaanKegiatan' => function ($q) {
                $q->withoutGlobalScope(\App\Models\Scopes\ActiveTahunPelajaranScope::class)
                  ->with(['tanggalFrekuensiPelaksanaanProject' => function ($fq) {
                      $fq->withoutGlobalScope(\App\Models\Scopes\ActiveTahunPelajaranScope::class);
                  }]);
            }])
            ->get()
            ->toArray();

        $kalender = ModelsKalenderAkademik::withoutGlobalScope(\App\Models\Scopes\ActiveTahunPelajaranScope::class)
            ->whereIn('id_organization', $user->organizationIds())
            ->where('id_tahun_pelajaran', $this->selectedTahunPelajaran)
            ->first();

        if ($kalender) {
            $this->schoolInfo = [
                'name' => $kalender->nama_sekolah ?? '',
                'yayasan' => $kalender->yayasan ?? '',
            ];
            $this->showConflicts = $kalender->show_conflicts;

            // Map kategori_aktif array to boolean assoc array for JS
            $kategoriAktif = $kalender->kategori_aktif ?? [];
            $this->kategoriEnabled = [];
            foreach ($this->kategoriOptions as $opt) {
                $this->kategoriEnabled[$opt['id']] = in_array((string)$opt['id'], array_map('strval', $kategoriAktif));
            }
            $this->kategoriEnabled['none'] = in_array('none', array_map('strval', $kategoriAktif));

            $programKerjas = $kalender->programKerja()->withoutGlobalScope(\App\Models\Scopes\ActiveTahunPelajaranScope::class)->get();
            $this->selectedProgramKerja = $programKerjas->pluck('id')->toArray();
            $this->eventConfig = $programKerjas->mapWithKeys(function ($pk) {
                return [$pk->id => [
                    'custom_name' => $pk->pivot->custom_name,
                    'hidden_events' => is_string($pk->pivot->hidden_events) ? json_decode($pk->pivot->hidden_events, true) : ($pk->pivot->hidden_events ?? []),
                    'custom_child_names' => is_string($pk->pivot->custom_child_names) ? json_decode($pk->pivot->custom_child_names, true) : ($pk->pivot->custom_child_names ?? []),
                ]];
            })->toArray();
        } else {
            // Default empty state
            $this->schoolInfo = ['name' => '', 'yayasan' => ''];
            $this->showConflicts = true;
            $this->kategoriEnabled = [];
            foreach ($this->kategoriOptions as $opt) {
                $this->kategoriEnabled[$opt['id']] = true;
            }
            $this->kategoriEnabled['none'] = true;
            $this->selectedProgramKerja = [];
            $this->eventConfig = [];
        }
    }

    public function saveKalender($data)
    {
        $user = auth()->user();

        if (!$this->selectedTahunPelajaran) {
            return ['success' => false, 'message' => 'Pilih Tahun Pelajaran terlebih dahulu.'];
        }

        // JS will pass the data
        $this->schoolInfo = $data['schoolInfo'] ?? $this->schoolInfo;
        $this->showConflicts = $data['showConflicts'] ?? true;
        $this->kategoriEnabled = $data['kategoriEnabled'] ?? [];
        $this->selectedProgramKerja = $data['selectedProgramKerja'] ?? [];
        $this->eventConfig = $data['eventConfig'] ?? [];

        // Convert assoc array of enabled back to simple array of IDs
        $kategoriAktif = [];
        foreach ($this->kategoriEnabled as $id => $enabled) {
            if ($enabled) {
                $kategoriAktif[] = (string)$id;
            }
        }

        $kalender = ModelsKalenderAkademik::withoutGlobalScope(\App\Models\Scopes\ActiveTahunPelajaranScope::class)->updateOrCreate(
            [
                'id_organization' => $user->organizationId(),
                'id_tahun_pelajaran' => $this->selectedTahunPelajaran,
            ],
            [
                'nama_sekolah' => $this->schoolInfo['name'] ?? '',
                'yayasan' => $this->schoolInfo['yayasan'] ?? '',
                'kategori_aktif' => $kategoriAktif,
                'show_conflicts' => $this->showConflicts,
            ]
        );

        $syncData = [];
        foreach ($this->selectedProgramKerja as $id) {
            $config = $this->eventConfig[$id] ?? [];
            $syncData[$id] = [
                'custom_name' => $config['custom_name'] ?? null,
                'hidden_events' => !empty($config['hidden_events']) ? json_encode($config['hidden_events']) : null,
                'custom_child_names' => !empty($config['custom_child_names']) ? json_encode($config['custom_child_names']) : null,
            ];
        }

        $kalender->programKerja()->sync($syncData);

        return ['success' => true, 'message' => 'Kalender berhasil disimpan!'];
    }
}
