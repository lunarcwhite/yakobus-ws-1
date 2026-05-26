<?php

namespace App\Filament\Pages;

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
    use HasPageShield;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::CalendarDays;
    
    protected static string|UnitEnum|null $navigationGroup = 'Dokumen';
    
    protected static ?string $navigationLabel = 'Kalender Pendidikan';
    
    protected static ?string $title = 'Kalender Pendidikan';

    protected ?string $heading = '';

    protected Width|string|null $maxContentWidth = 'full';
    
    protected string $view = 'filament.pages.kalender-akademik';

    public $tahunPelajaranOptions = [];
    public $kategoriOptions = [];
    public $programKerjaOptions = [];

    public $selectedTahunPelajaran = null;
    public $kategoriEnabled = [];
    public $selectedProgramKerja = [];
    public $showConflicts = true;
    public $schoolInfo = [
        'name' => '',
        'yayasan' => '',
    ];

    public function mount()
    {
        $user = auth()->user();
        
        $this->tahunPelajaranOptions = TahunPelajaran::pluck('tahun_pelajaran', 'id')->toArray();
        $this->kategoriOptions = KategoriProgramKerja::select('id', 'kategori_program_kerja')->get()->toArray();
        $this->programKerjaOptions = ProgramKerja::where('id_organization', $user->id_organization)
            ->with('tanggalPelaksanaanKegiatan.tanggalFrekuensiPelaksanaanProject') // include to pass event dates and frequency to JS
            ->get()
            ->toArray();

        // Default select latest tahun pelajaran if available
        $latestTp = TahunPelajaran::orderBy('id', 'desc')->first();
        if ($latestTp) {
            $this->selectedTahunPelajaran = $latestTp->id;
        }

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
            return;
        }

        $user = auth()->user();
        $kalender = ModelsKalenderAkademik::where('id_organization', $user->id_organization)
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

            $this->selectedProgramKerja = $kalender->programKerja->pluck('id')->toArray();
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

        // Convert assoc array of enabled back to simple array of IDs
        $kategoriAktif = [];
        foreach ($this->kategoriEnabled as $id => $enabled) {
            if ($enabled) {
                $kategoriAktif[] = (string)$id;
            }
        }

        $kalender = ModelsKalenderAkademik::updateOrCreate(
            [
                'id_organization' => $user->id_organization,
                'id_tahun_pelajaran' => $this->selectedTahunPelajaran,
            ],
            [
                'nama_sekolah' => $this->schoolInfo['name'] ?? '',
                'yayasan' => $this->schoolInfo['yayasan'] ?? '',
                'kategori_aktif' => $kategoriAktif,
                'show_conflicts' => $this->showConflicts,
            ]
        );

        $kalender->programKerja()->sync($this->selectedProgramKerja);

        return ['success' => true, 'message' => 'Kalender berhasil disimpan!'];
    }
}
