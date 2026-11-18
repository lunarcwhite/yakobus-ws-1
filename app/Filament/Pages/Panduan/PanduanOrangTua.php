<?php

namespace App\Filament\Pages\Panduan;

use App\Models\KalenderAkademik as ModelsKalenderAkademik;
use App\Models\KategoriProgramKerja;
use App\Models\ProgramKerja;
use App\Models\TahunPelajaran;
use App\Models\Employee;
use App\Models\PanduanOrangTua as ModelsPanduanOrangTua;
use App\Models\PanduanOrangTuaSnapshot;
use App\Models\BranchKelas as ModelsBranchKelas;
use App\Models\PenjadwalanKelas as ModelsPenjadwalanKelas;
use App\Services\PanduanOrangTuaWordExporter;
use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpSpreadsheet\IOFactory as ExcelIOFactory;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use BackedEnum;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Pages\Page;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Livewire\Attributes\Renderless;
use UnitEnum;

class PanduanOrangTua extends Page
{
    use HasPageShield;
    protected static string|BackedEnum|null $navigationIcon = Heroicon::BookOpen;

    protected static string|UnitEnum|null $navigationGroup = 'Dokumen';

    protected static ?string $navigationLabel = 'Panduan Orang Tua';

    protected static ?string $title = 'Panduan Orang Tua';

    protected ?string $heading = '';

    protected Width|string|null $maxContentWidth = 'full';

    protected string $view = 'filament.pages.panduan.panduan-orang-tua';

    public $calendarData = [];
    public $draftsList = [];
    public $selectedDraftId = null;
    public $initialConfig = [];
    public $savedAt = null;

    public function mount()
    {
        $idTahunPelajaran = TahunPelajaran::currentId() ?? TahunPelajaran::orderBy('id', 'desc')->value('id');

        $categories = KategoriProgramKerja::select('id', 'kategori_program_kerja')->get()->toArray();
        $libur = \App\Models\PenjadwalanHariLibur::all()->toArray();
        $pondasi = \App\Models\PenjadwalanHariPondasi::all()->toArray();

        $unitsData = [];
        foreach ([1 => 'TK', 2 => 'SD', 3 => 'SMP', 4 => 'SMA'] as $orgId => $unitCode) {
            $kalender = ModelsKalenderAkademik::where('id_organization', $orgId)
                ->where('id_tahun_pelajaran', $idTahunPelajaran)
                ->first();
                
            $programKerja = ProgramKerja::where('id_organization', $orgId)
                ->with('tanggalPelaksanaanKegiatan.tanggalFrekuensiPelaksanaanProject')
                ->get()
                ->toArray();

            $employees = \App\Models\MppTeacherAssignment::where('id_organization', $orgId)
                ->orderBy('employee_name', 'asc')
                ->get()
                ->map(function ($assignment) {
                    $structuralJobs = collect($assignment->mpp_structurals ?? [])
                        ->pluck('job_structural_name')
                        ->filter()
                        ->implode(', ');

                    return [
                        'nama' => $assignment->employee_name,
                        'job_position' => $assignment->job_position_name,
                        'job_level' => $structuralJobs ?: '-',
                    ];
                })
                ->toArray();

            $branchKelasList = ModelsBranchKelas::whereHas('kelas', function($q) use ($orgId) {
                $q->where('id_organization', $orgId);
            })->with(['kelas', 'employee', 'siswa'])->get();

            $dbWaliKelas = [];
            foreach ($branchKelasList as $bk) {
                $lCount = $bk->siswa->where('jenis_kelamin', 'L')->count();
                $pCount = $bk->siswa->where('jenis_kelamin', 'P')->count();
                $dbWaliKelas[] = [
                    'kelas' => $bk->nama_branch ?? '',
                    'l' => $lCount,
                    'p' => $pCount,
                    'jml' => $lCount + $pCount,
                    'wali' => $bk->employee ? $bk->employee->nama : '',
                ];
            }

            $selectedProgramKerja = [];
            $eventConfig = [];
            $showConflicts = true;
            $kategoriEnabled = [];
            
            if ($kalender) {
                $showConflicts = $kalender->show_conflicts;
                $kategoriAktif = $kalender->kategori_aktif ?? [];
                foreach ($categories as $opt) {
                    $kategoriEnabled[$opt['id']] = in_array((string)$opt['id'], array_map('strval', $kategoriAktif));
                }
                $kategoriEnabled['none'] = in_array('none', array_map('strval', $kategoriAktif));
                $selectedProgramKerja = $kalender->programKerja->pluck('id')->toArray();
                $eventConfig = $kalender->programKerja->mapWithKeys(function ($pk) {
                    return [$pk->id => [
                        'custom_name' => $pk->pivot->custom_name,
                        'hidden_events' => is_string($pk->pivot->hidden_events) ? json_decode($pk->pivot->hidden_events, true) : ($pk->pivot->hidden_events ?? []),
                        'custom_child_names' => is_string($pk->pivot->custom_child_names) ? json_decode($pk->pivot->custom_child_names, true) : ($pk->pivot->custom_child_names ?? []),
                    ]];
                })->toArray();
            } else {
                foreach ($categories as $opt) {
                    $kategoriEnabled[$opt['id']] = true;
                }
                $kategoriEnabled['none'] = true;
            }

            $classes = \App\Models\Kelas::where('id_organization', $orgId)
                ->orderBy('id', 'asc')
                ->get()
                ->map(function($c) {
                    return [
                        'id' => $c->id,
                        'nama_kelas' => trim(str_ireplace('Peserta didik', '', $c->nama_kelas))
                    ];
                })->toArray();

            $penjadwalanList = ModelsPenjadwalanKelas::whereHas('kelas', function($q) use ($orgId) {
                $q->where('id_organization', $orgId);
            })->with(['kelas', 'jamIstirahat'])->get();

            $dbJamBelajar = [];
            foreach ($penjadwalanList as $pk) {
                $cleansedClassName = $pk->kelas ? trim(str_ireplace('Peserta didik', '', $pk->kelas->nama_kelas)) : 'Umum';
                
                $istirahatList = [];
                foreach ($pk->jamIstirahat as $ji) {
                    $start = substr($ji->jam_mulai, 0, 5);
                    $end = substr($ji->jam_selesai, 0, 5);
                    $istirahatList[] = "$start - $end";
                }
                
                $dbJamBelajar[] = [
                    'hari' => $pk->nama_hari,
                    'kelas' => $cleansedClassName,
                    'masuk' => substr($pk->jam_mulai_sekolah, 0, 5),
                    'pulang' => substr($pk->jam_selesai_sekolah, 0, 5),
                    'efektif_mulai' => substr($pk->jam_efektif_mulai_pembelajaran, 0, 5),
                    'efektif_selesai' => substr($pk->jam_efektif_selesai_pembelajaran, 0, 5),
                    'istirahat' => implode(', ', $istirahatList) ?: 'Tidak ada',
                ];
            }

            $ekskulList = \App\Models\EkstrakurikulerWs4::where('id_organization', $orgId)
              ->select('extracurricular_name', 'employee_name', 'position')
              ->get()
              ->map(function ($e) {
                  return [
                      'extracurricular_name' => $e->extracurricular_name,
                      'employee_name' => $e->employee_name,
                      'position' => $e->position,
                  ];
              })->toArray();

            $unitsData[$unitCode] = [
                'selectedProgramKerja' => $selectedProgramKerja,
                'programKerjaOptions' => $programKerja,
                'eventConfig' => $eventConfig,
                'showConflicts' => $showConflicts,
                'kategoriEnabled' => $kategoriEnabled,
                'employeeList' => $employees,
                'dbWaliKelas' => $dbWaliKelas,
                'classes' => $classes,
                'dbJamBelajar' => $dbJamBelajar,
                'dbEkskul' => $ekskulList,
            ];
        }

        $this->calendarData = [
            'unitsData' => $unitsData,
            'kategoriOptions' => $categories,
            'liburOptions' => $libur,
            'pondasiOptions' => $pondasi,
            'tahunPelajaranLabel' => TahunPelajaran::find($idTahunPelajaran)?->tahun_pelajaran ?? '',
            'employeeNames' => Employee::orderBy('nama', 'asc')->pluck('nama')->toArray(),
        ];

        // Load drafts list for initial unit 'SMA'
        $this->loadDraftsList('SMA');
        if (empty($this->draftsList)) {
            $defaultDraft = ModelsPanduanOrangTua::create([
                'id_organization' => 4,
                'id_tahun_pelajaran' => $idTahunPelajaran,
                'nama_versi' => 'Draf Utama',
                'konten_json' => [],
                'is_active' => true,
            ]);
            $this->selectedDraftId = $defaultDraft->id;
            $this->loadDraftsList('SMA');
            $activeDraftModel = $defaultDraft;
        } else {
            $activeDraft = collect($this->draftsList)->firstWhere('is_active', true);
            if ($activeDraft) {
                $this->selectedDraftId = $activeDraft['id'];
            } else {
                $this->selectedDraftId = $this->draftsList[0]['id'];
            }
            $activeDraftModel = ModelsPanduanOrangTua::find($this->selectedDraftId);
        }

        $this->initialConfig = $activeDraftModel ? $activeDraftModel->konten_json : [];
        $this->savedAt = $activeDraftModel && $activeDraftModel->updated_at ? $activeDraftModel->updated_at->toISOString() : null;
    }

    public function loadDraftsList($unitCode)
    {
        $orgMap = ['TK' => 1, 'SD' => 2, 'SMP' => 3, 'SMA' => 4];
        $orgId = $orgMap[$unitCode] ?? 4;
        
        $latestTp = TahunPelajaran::orderBy('id', 'desc')->first();
        $idTahunPelajaran = $latestTp ? $latestTp->id : null;

        $this->draftsList = ModelsPanduanOrangTua::where('id_organization', $orgId)
            ->where('id_tahun_pelajaran', $idTahunPelajaran)
            ->select('id', 'nama_versi', 'is_active')
            ->orderBy('created_at', 'desc')
            ->get()
            ->toArray();
    }

    public function changeUnitAction($unitCode)
    {
        $this->loadDraftsList($unitCode);
        $latestTp = TahunPelajaran::orderBy('id', 'desc')->first();
        $idTahunPelajaran = $latestTp ? $latestTp->id : null;
        
        if (empty($this->draftsList)) {
            $orgMap = ['TK' => 1, 'SD' => 2, 'SMP' => 3, 'SMA' => 4];
            $orgId = $orgMap[$unitCode] ?? 4;
            
            $defaultDraft = ModelsPanduanOrangTua::create([
                'id_organization' => $orgId,
                'id_tahun_pelajaran' => $idTahunPelajaran,
                'nama_versi' => 'Draf Utama',
                'konten_json' => [],
                'is_active' => true,
            ]);
            $this->selectedDraftId = $defaultDraft->id;
            $this->loadDraftsList($unitCode);
            $activeDraft = $defaultDraft;
        } else {
            $activeDraftInfo = collect($this->draftsList)->firstWhere('is_active', true);
            if ($activeDraftInfo) {
                $this->selectedDraftId = $activeDraftInfo['id'];
            } else {
                $this->selectedDraftId = $this->draftsList[0]['id'];
            }
            $activeDraft = ModelsPanduanOrangTua::find($this->selectedDraftId);
        }

        return [
            'selectedDraftId' => $this->selectedDraftId,
            'draftsList' => $this->draftsList,
            'config' => $activeDraft ? $activeDraft->konten_json : [],
            'savedAt' => $activeDraft && $activeDraft->updated_at ? $activeDraft->updated_at->toISOString() : null,
        ];
    }

    public function loadDraft($draftId)
    {
        $draft = ModelsPanduanOrangTua::find($draftId);
        if ($draft) {
            $this->selectedDraftId = $draft->id;
            
            // Mark it as active and others as inactive
            ModelsPanduanOrangTua::where('id_organization', $draft->id_organization)
                ->where('id_tahun_pelajaran', $draft->id_tahun_pelajaran)
                ->update(['is_active' => false]);
            $draft->update(['is_active' => true]);

            // reload list to update active badges
            $orgMap = [1 => 'TK', 2 => 'SD', 3 => 'SMP', 4 => 'SMA'];
            $unitCode = $orgMap[$draft->id_organization] ?? 'SMA';
            $this->loadDraftsList($unitCode);

            return [
                'success' => true,
                'config' => $draft->konten_json,
                'savedAt' => $draft->updated_at->toISOString(),
                'draftsList' => $this->draftsList,
            ];
        }
        return ['success' => false, 'message' => 'Draf tidak ditemukan.'];
    }

    #[Renderless]
    public function saveDraftAction($draftId, $config)
    {
        $draft = ModelsPanduanOrangTua::find($draftId);
        if (!$draft) {
            return ['success' => false, 'message' => 'Draf tidak ditemukan.'];
        }

        $config = $this->normalizeConfig($config);
        $draft->update(['konten_json' => $config]);
        $this->createSnapshot($draft, $config, 'Simpan manual ' . now()->format('d/m/Y H:i'), 'manual');

        $this->initialConfig = $config;
        $this->savedAt = $draft->updated_at->toISOString();

        return [
            'success' => true,
            'message' => 'Draf berhasil disimpan ke database!',
            'savedAt' => $this->savedAt,
        ];
    }

    #[Renderless]
    public function getSnapshotsAction($draftId)
    {
        $draft = ModelsPanduanOrangTua::find($draftId);
        if (!$draft) {
            return ['success' => false, 'message' => 'Draf tidak ditemukan.', 'snapshots' => []];
        }

        $snapshots = $draft->snapshots()
            ->latest()
            ->limit(15)
            ->get(['id', 'label', 'tipe', 'created_at'])
            ->map(fn ($snapshot) => [
                'id' => $snapshot->id,
                'label' => $snapshot->label,
                'tipe' => $snapshot->tipe,
                'createdAt' => $snapshot->created_at->toISOString(),
            ])
            ->values()
            ->toArray();

        return ['success' => true, 'snapshots' => $snapshots];
    }

    #[Renderless]
    public function restoreSnapshotAction($draftId, $snapshotId)
    {
        $draft = ModelsPanduanOrangTua::find($draftId);
        if (!$draft) {
            return ['success' => false, 'message' => 'Draf tidak ditemukan.'];
        }

        $snapshot = $draft->snapshots()->find($snapshotId);
        if (!$snapshot) {
            return ['success' => false, 'message' => 'Riwayat versi tidak ditemukan.'];
        }

        $currentConfig = $this->normalizeConfig($draft->konten_json ?? []);
        $this->createSnapshot(
            $draft,
            $currentConfig,
            'Sebelum pemulihan ' . now()->format('d/m/Y H:i'),
            'restore_backup'
        );

        $restoredConfig = $this->normalizeConfig($snapshot->konten_json);
        $draft->update(['konten_json' => $restoredConfig]);

        $this->initialConfig = $restoredConfig;
        $this->savedAt = $draft->updated_at->toISOString();

        return [
            'success' => true,
            'message' => 'Draf berhasil dipulihkan ke ' . $snapshot->label . '.',
            'config' => $restoredConfig,
            'savedAt' => $this->savedAt,
        ];
    }

    public function createNewVersionAction($unitCode, $name, $config)
    {
        $latestTp = TahunPelajaran::orderBy('id', 'desc')->first();
        if (!$latestTp) {
            return ['success' => false, 'message' => 'Tahun pelajaran tidak ditemukan.'];
        }

        $orgMap = ['TK' => 1, 'SD' => 2, 'SMP' => 3, 'SMA' => 4];
        $orgId = $orgMap[$unitCode] ?? 4;

        // Defensive: ensure $config is an array before passing to the model
        // so the 'array' cast stores it as a proper JSON object.
        $config = $this->normalizeConfig($config);

        ModelsPanduanOrangTua::where('id_organization', $orgId)
            ->where('id_tahun_pelajaran', $latestTp->id)
            ->update(['is_active' => false]);

        $draft = ModelsPanduanOrangTua::create([
            'id_organization' => $orgId,
            'id_tahun_pelajaran' => $latestTp->id,
            'nama_versi' => $name,
            'konten_json' => $config,
            'is_active' => true,
        ]);

        $this->loadDraftsList($unitCode);
        $this->selectedDraftId = $draft->id;

        return [
            'success' => true,
            'message' => 'Versi baru berhasil dibuat!',
            'draftId' => $draft->id,
            'draftsList' => $this->draftsList,
            'savedAt' => $draft->updated_at->toISOString(),
        ];
    }

    public function deleteVersionAction($unitCode, $draftId)
    {
        $draft = ModelsPanduanOrangTua::find($draftId);
        if ($draft) {
            $draft->delete();
            $this->loadDraftsList($unitCode);
            
            $latestTp = TahunPelajaran::orderBy('id', 'desc')->first();
            $idTahunPelajaran = $latestTp ? $latestTp->id : null;
            
            if (empty($this->draftsList)) {
                $orgMap = ['TK' => 1, 'SD' => 2, 'SMP' => 3, 'SMA' => 4];
                $orgId = $orgMap[$unitCode] ?? 4;
                
                $defaultDraft = ModelsPanduanOrangTua::create([
                    'id_organization' => $orgId,
                    'id_tahun_pelajaran' => $idTahunPelajaran,
                    'nama_versi' => 'Draf Utama',
                    'konten_json' => [],
                    'is_active' => true,
                ]);
                $this->selectedDraftId = $defaultDraft->id;
                $this->loadDraftsList($unitCode);
                $newActiveDraft = $defaultDraft;
            } else {
                $this->selectedDraftId = $this->draftsList[0]['id'];
                $newActiveDraft = ModelsPanduanOrangTua::find($this->selectedDraftId);
                if ($newActiveDraft) {
                    $newActiveDraft->update(['is_active' => true]);
                }
            }
            
            $this->loadDraftsList($unitCode);
            
            return [
                'success' => true,
                'message' => 'Versi berhasil dihapus!',
                'draftsList' => $this->draftsList,
                'selectedDraftId' => $this->selectedDraftId,
                'config' => $newActiveDraft ? $newActiveDraft->konten_json : [],
                'savedAt' => $newActiveDraft && $newActiveDraft->updated_at ? $newActiveDraft->updated_at->toISOString() : null,
            ];
        }
        return ['success' => false, 'message' => 'Draf tidak ditemukan.'];
    }

    public function generateWordDocx($draftId)
    {
        $draft = ModelsPanduanOrangTua::find($draftId);
        if (!$draft) {
            return ['success' => false, 'message' => 'Draf tidak ditemukan.'];
        }

        $orgMap = [1 => 'TK', 2 => 'SD', 3 => 'SMP', 4 => 'SMA'];
        $unitCode = $orgMap[$draft->id_organization] ?? 'SMA';

        $config = $draft->konten_json;

        // Build the Word document
        $phpWord = PanduanOrangTuaWordExporter::export($config, $unitCode);
        $writer = IOFactory::createWriter($phpWord, 'Word2007');

        $filename = "Panduan_Orang_Tua_{$unitCode}.docx";
        $publicPath = public_path("Panduan/{$filename}");

        $dir = dirname($publicPath);
        if (!file_exists($dir)) {
            mkdir($dir, 0777, true);
        }
        $writer->save($publicPath);

        return [
            'success' => true,
            'filename' => $filename,
            'url' => asset("Panduan/{$filename}") . '?t=' . time(),
        ];
    }

    private function createSnapshot(ModelsPanduanOrangTua $draft, array $config, string $label, string $type): void
    {
        PanduanOrangTuaSnapshot::create([
            'panduan_orang_tua_id' => $draft->id,
            'konten_json' => $config,
            'label' => $label,
            'tipe' => $type,
        ]);

        $snapshotIdsToDelete = $draft->snapshots()
            ->latest()
            ->pluck('id')
            ->slice(15);

        if ($snapshotIdsToDelete->isNotEmpty()) {
            PanduanOrangTuaSnapshot::whereIn('id', $snapshotIdsToDelete)->delete();
        }
    }

    /**
     Ensure the config payload is always a PHP array before persisting via the
     'array' cast. Livewire can hand method parameters to us as a JSON string
     (when the JS side passes a plain object via @this.<method>(...)). If we
     forward a string to Eloquent's array cast, json_encode wraps it in quotes
     and corrupts the JSON column — which is why edits to bab/sub-bab names
     (customSectionTitles) coming from the system template were not being saved.
     */
    private function normalizeConfig($config)
    {
        if (is_string($config)) {
            $decoded = json_decode($config, true);
            if (is_array($decoded)) {
                $config = $decoded;
            } else {
                $config = [];
            }
        } elseif (is_object($config)) {
            $config = json_decode(json_encode($config), true) ?: [];
        } elseif (!is_array($config)) {
            $config = [];
        }

        // Ensure customSectionTitles is always serialized as an object {} instead of an array []
        if (!isset($config['customSectionTitles']) || (is_array($config['customSectionTitles']) && empty($config['customSectionTitles']))) {
            $config['customSectionTitles'] = new \stdClass();
        }

        return $config;
    }

    #[Renderless]
    public function parseExcelAction($base64Data)
    {
        try {
            // Remove the data URI scheme prefix if present
            if (str_contains($base64Data, ',')) {
                $base64Data = explode(',', $base64Data)[1];
            }
            
            $fileData = base64_decode($base64Data);
            if ($fileData === false) {
                return ['success' => false, 'message' => 'Format file tidak valid (Base64 decode gagal).'];
            }

            $tempFileName = 'temp_excel_' . Str::random(10) . '.xlsx';
            Storage::disk('local')->put($tempFileName, $fileData);
            $filePath = Storage::disk('local')->path($tempFileName);

            $spreadsheet = ExcelIOFactory::load($filePath);
            $worksheet = $spreadsheet->getActiveSheet();
            $rows = $worksheet->toArray();

            Storage::disk('local')->delete($tempFileName);

            if (empty($rows) || count($rows) < 2) {
                return ['success' => false, 'message' => 'File Excel kosong atau tidak memiliki baris data.'];
            }

            $header = array_map('strtolower', array_map('trim', $rows[0]));
            
            $colMulai = array_search('tanggal_mulai', $header);
            $colSelesai = array_search('tanggal_selesai', $header);
            $colNama = array_search('nama_kegiatan', $header);

            if ($colMulai === false || $colNama === false) {
                return ['success' => false, 'message' => 'Kolom tanggal_mulai dan nama_kegiatan wajib ada.'];
            }

            $events = [];
            for ($i = 1; $i < count($rows); $i++) {
                $row = $rows[$i];
                // Skip completely empty rows
                if (empty(array_filter($row))) {
                    continue;
                }

                $tglMulaiRaw = $row[$colMulai] ?? null;
                $tglSelesaiRaw = $colSelesai !== false ? ($row[$colSelesai] ?? null) : null;
                $namaKegiatan = $row[$colNama] ?? null;

                if (empty($tglMulaiRaw) || empty($namaKegiatan)) {
                    continue; // Skip invalid rows
                }

                // Try to parse excel date if it's numeric (Excel serialized date)
                $parseDate = function ($value) {
                    if (is_numeric($value)) {
                        return \PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject($value)->format('Y-m-d');
                    }
                    // Try to format standard string date
                    $time = strtotime($value);
                    if ($time !== false) {
                        return date('Y-m-d', $time);
                    }
                    return $value; // Fallback
                };

                $events[] = [
                    'id' => 'excel_' . Str::random(8),
                    'tanggal_mulai' => $parseDate($tglMulaiRaw),
                    'tanggal_selesai' => !empty($tglSelesaiRaw) ? $parseDate($tglSelesaiRaw) : $parseDate($tglMulaiRaw),
                    'nama_kegiatan' => trim($namaKegiatan),
                    'kategori' => 'none'
                ];
            }

            return ['success' => true, 'events' => $events, 'message' => 'Berhasil memproses ' . count($events) . ' kegiatan.'];
        } catch (\Exception $e) {
            if (isset($tempFileName)) {
                Storage::disk('local')->delete($tempFileName);
            }
            return ['success' => false, 'message' => 'Terjadi kesalahan saat membaca Excel: ' . $e->getMessage()];
        }
    }
}
