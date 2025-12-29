<?php

namespace App\Filament\Resources\ProgramKerjas\Pages;

use App\Filament\Resources\ProgramKerjas\ProgramKerjaResource;
use App\Models\AktivitasOrganisasi;
use App\Models\Employee;
use App\Models\Organization;
use App\Models\PenjadwalanAktivitas;
use App\Models\PenjadwalanAktivitasApproval;
use App\Models\PenjadwalanHariLibur;
use App\Models\PenjadwalanHariPondasi;
use App\Models\ProgramKerja;
use App\Models\TanggalPelaksanaanKegiatan;
use App\Models\User;
use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

class CreateProgramKerja extends CreateRecord
{
    protected static string $resource = ProgramKerjaResource::class;

    protected static ?string $title = 'Create Project Desain';

    public $ignoreConflicts = false;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $user = auth()->user();

        // Use user's organization if available
        if ($user && $user->id_organization) {
            $data['id_organization'] = $user->id_organization;
        } else {
            // Fallback: find the SUPER_ADMIN organization, or pick a random one if not found
            $data['id_organization'] = Organization::where('nama_organization', 'SUPER_ADMIN')->value('id')
                ?? Organization::inRandomOrder()->value('id');
        }

        return $data;
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('view', ['record' => $this->getRecord()]);
    }

    protected function beforeCreate(): void
    {
        if ($this->ignoreConflicts) {
            return;
        }

        $data = $this->data;
        $tglKegiatan = $data['tanggal_pelaksanaan_kegiatan'];
        foreach ($tglKegiatan as $item) {
            if ($item['tanggal_mulai_kegiatan'] == null) {
                Notification::make()
                    ->warning()
                    ->title('Tanggal pelaksanaan kegiatan belum diisi.')
                    ->persistent()
                    ->send();

                return;
            }
        }
        $organizationId = auth()->user()->id_organization;
        $activities = $data['tanggal_pelaksanaan_kegiatan'] ?? [];

        if (empty($activities)) {
            return;
        }

        $startDates = array_map(fn($a) => Carbon::parse($a['tanggal_mulai_kegiatan']), $activities);
        $endDates = array_map(fn($a) => Carbon::parse($a['tanggal_selesai_kegiatan']), $activities);

        if (empty($startDates) || empty($endDates)) {
            return;
        }

        $minDate = min($startDates); // Carbon object
        $maxDate = max($endDates);   // Carbon object

        $readableMin = $minDate->translatedFormat('d F Y H:i');
        $readableMax = $maxDate->translatedFormat('d F Y H:i');

        $conflictHTML = '';

        // Styles
        $boxStyle = 'background-color: #fefaf2; border: 1px solid #FECACA; padding: 10px; border-radius: 6px; margin-bottom: 10px; margin-top: 10px;';
        $titleStyle = 'font-weight: bold; color: #997e1b; margin-bottom: 5px; display: block;';
        $listStyle = 'list-style-type: disc; padding-left: 20px; color: #4B5563; margin: 0; text-align: start;';
        $dateStyle = 'font-size: 0.85em; color: #9CA3AF; margin-left: 6px; margin-bottom: 4px; display: block;';

        $formatDate = function ($start, $end) {
            $s = Carbon::parse($start)->translatedFormat('d M H:i');
            $e = Carbon::parse($end)->translatedFormat('d M Y H:i');

            return "{$s} - {$e}";
        };

        $formatDateOnly = function ($start, $end) {
            $s = Carbon::parse($start);
            $e = Carbon::parse($end);

            // If same date → show one formatted date
            if ($s->isSameDay($e)) {
                return $s->translatedFormat('d M Y');
            }

            // If different → show range
            $startFormatted = $s->translatedFormat('d M');
            $endFormatted = $e->translatedFormat('d M Y');

            return "{$startFormatted} - {$endFormatted}";
        };

        // --- CHECK 1: Foundation Days (PenjadwalanHariPondasi) - HIGHEST PRIORITY ---
        // Logic: (DB_Start < Input_End) AND (DB_End > Input_Start)
        $conflictingFoundations = PenjadwalanHariPondasi::query()
            ->where('start_date', '<=', $maxDate)
            ->where('end_date', '>=', $minDate)
            ->get();

        if ($conflictingFoundations->isNotEmpty()) {
            $items = $conflictingFoundations->map(function ($item) use ($dateStyle, $formatDateOnly) {
                $dateString = $formatDateOnly($item->start_date, $item->end_date);

                return "<li style='white-space: nowrap;'>
                <span>{$item->name}</span>
                <span style='{$dateStyle}'>{$dateString}</span>
            </li>";
            })->implode('');

            $conflictHTML .= "
        <div style='{$boxStyle}'>
            <span style='{$titleStyle}'>Tanggal Penting Yayasan:</span>
            <ul style='{$listStyle}'>$items</ul>
        </div>";
        }

        // --- CHECK 2: Program Kerja Conflicts (Owned OR Invited) ---
        $conflictingPrograms = ProgramKerja::query()
            ->select('program_kerja.*')
            // Keeping so the html loop aint gonna broke
            ->addSelect([
                'real_start_date' => TanggalPelaksanaanKegiatan::selectRaw('min(tanggal_mulai_kegiatan)')
                    ->whereColumn('id_program_kerja', 'program_kerja.id'),
                'real_end_date' => TanggalPelaksanaanKegiatan::selectRaw('max(tanggal_selesai_kegiatan)')
                    ->whereColumn('id_program_kerja', 'program_kerja.id'),
            ])
            ->whereHas('tanggalPelaksanaanKegiatan', function ($q) use ($activities) {
                $q->where(function ($sub) use ($activities) {
                    foreach ($activities as $activity) {
                        $myStart = $activity['tanggal_mulai_kegiatan'];
                        $myEnd = $activity['tanggal_selesai_kegiatan'];

                        // Logic: (DB_Start <= My_End) AND (DB_End >= My_Start)
                        $sub->orWhere(function ($s) use ($myStart, $myEnd) {
                            $s->where('tanggal_mulai_kegiatan', '<=', $myEnd)
                                ->where('tanggal_selesai_kegiatan', '>=', $myStart);
                        });
                    }
                });
            })
            ->where(function ($query) use ($organizationId) {
                $query->where('id_organization', $organizationId)
                    ->orWhereHas('programOrganization', function ($q) use ($organizationId) {
                        $q->where('id_organization', $organizationId);
                    });
            })
            ->get();

        if ($conflictingPrograms->isNotEmpty()) {
            $items = $conflictingPrograms->map(function ($item) use ($dateStyle, $formatDate) {
                $dateString = $formatDate($item->real_start_date, $item->real_end_date);

                return "<li style='white-space: nowrap;'>
                <span>{$item->nama_program_kerja}</span>
                <span style='{$dateStyle}'>{$dateString}</span>
            </li>";
            })->implode('');

            $conflictHTML .= "
        <div style='{$boxStyle}'>
            <span style='{$titleStyle}'>Program Kerja:</span>
            <ul style='{$listStyle}'>$items</ul>
        </div>";
        }

        // --- CHECK 3: Activity Conflicts (Pembelajaran Efektif - cat-1) ---
        // $conflictingActivities = PenjadwalanAktivitas::where('kategori', 'cat-1')
        //     ->where(function ($query) use ($minDate, $maxDate) {
        //         $query->whereRaw('TIMESTAMP(tanggal_mulai, jam_mulai) < ?', [$maxDate])
        //             ->whereRaw('TIMESTAMP(tanggal_selesai, jam_selesai) > ?', [$minDate]);
        //     })
        //     ->where(function ($query) use ($organizationId) {
        //         $query->where('created_by', $organizationId)
        //             ->orWhereHas('approvals', function ($q) use ($organizationId) {
        //                 $q->where('unit_id', $organizationId)->where('status', 'approved');
        //             });
        //     })
        //     ->get(['nama', 'tanggal_mulai', 'jam_mulai', 'tanggal_selesai', 'jam_selesai']);

        // if ($conflictingActivities->isNotEmpty()) {
        //     $items = $conflictingActivities->map(function ($item) use ($dateStyle, $formatDate) {
        //         $tglMulai = Carbon::parse($item->tanggal_mulai)->format('Y-m-d');
        //         $tglSelesai = Carbon::parse($item->tanggal_selesai)->format('Y-m-d');
        //         $start = $tglMulai.' '.$item->jam_mulai;
        //         $end = $tglSelesai.' '.$item->jam_selesai;
        //         $dateString = $formatDate($start, $end);

        //         return "<li>
        //         <span>{$item->nama}</span>
        //         <span style='{$dateStyle}'>{$dateString}</span>
        //     </li>";
        //     })->implode('');

        //     $conflictHTML .= "
        // <div style='{$boxStyle}'>
        //     <span style='{$titleStyle}'>Pembelajaran Efektif:</span>
        //     <ul style='{$listStyle}'>$items</ul>
        // </div>";
        // }

        $conflictingHolidays = PenjadwalanHariLibur::query()
            ->where('start_date', '<=', $maxDate->format('Y-m-d'))
            ->where('end_date', '>=', $minDate->format('Y-m-d'))
            ->get();

        if ($conflictingHolidays->isNotEmpty()) {
            $items = $conflictingHolidays->map(function ($item) use ($dateStyle, $formatDateOnly) {
                $dateString = $formatDateOnly($item->start_date, $item->end_date);

                return "<li style='white-space: nowrap;'>
                    <span>{$item->name}</span>
                    <span style='{$dateStyle}'>{$dateString}</span>
                </li>";
            })->implode('');

            $conflictHTML .= "
        <div style='{$boxStyle}'>
            <span style='{$titleStyle}'>Hari Libur / Cuti Bersama:</span>
            <ul style='{$listStyle}'>$items</ul>
        </div>";
        }

        if (! empty($conflictHTML)) {
            $header = "<p class='mb-4'>Pada rentang tanggal <strong>$readableMin</strong> s/d <strong>$readableMax</strong> terdapat bentrok jadwal:</p>";

            $this->mountAction('openConflictConfirmation', [
                'message' => $header . $conflictHTML,
            ]);

            $this->halt();
        }
    }

    public function openConflictConfirmationAction(): Action
    {
        return Action::make('openConflictConfirmation')
            ->requiresConfirmation()
            ->modalHeading('Konflik Jadwal Terdeteksi')
            ->modalDescription(fn(array $arguments) => new HtmlString($arguments['message'] ?? ''))
            ->modalSubmitActionLabel('Tetap Buat (Abaikan Konflik)')
            ->color('warning')
            ->action(function () {
                $this->ignoreConflicts = true;
                $this->create(); // Re-run the creation process
            });
    }

    protected function afterCreate(): void
    {
        $data = $this->data;

        $faseProgramId = $this->form->getRawState();
        $userId = auth()->id();

        // Dispatch event untuk clear draft
        $this->dispatch('clear-draft');

        // Backup: Clear via JavaScript langsung
        $this->js(<<<JS
            try {
                const storageKey = 'program_kerja_draft_{$userId}';
                const expiryKey = 'program_kerja_draft_expiry_{$userId}';
                
                // Hapus draft
                localStorage.removeItem(storageKey);
                localStorage.removeItem(expiryKey);
                
                console.log('✅ Draft cleared after successful submit');
                
                // Dispatch custom event
                window.dispatchEvent(new CustomEvent('clear-draft'));
            } catch (e) {
                console.error('❌ Error clearing draft:', e);
            }
        JS);

        Log::info('Draft cleared after submit', [
            'user_id' => $userId,
            'program_kerja_id' => $this->record->id ?? null
        ]);

        $record = $this->record; // Ini adalah model utama (misal: ProgramKerja)
        foreach ($faseProgramId as $key => $items) {
            // Pastikan pengecekan sesuai dengan nama di schema: 'aktivitas_fase_'
            if (str_starts_with($key, 'aktivitas_fase_')) {

                // Ambil ID Fase dari nama key (misal: aktivitas_fase_1 -> jadi 1)
                $faseId = str_replace('aktivitas_fase_', '', $key);

                // Jika dalam satu fase ada beberapa aktivitas (repeater)
                if (is_array($items)) {
                    foreach ($items as $item) {
                        // 1. Simpan/Hubungkan ke FaseProgramKerja
                        // Gunakan updateOrCreate untuk mencegah duplikasi jika terpanggil dua kali
                        $faseProgram = $record->faseProgramKerja()->updateOrCreate([
                            'id_fase_aktifitas' => $faseId,
                        ]);

                        // 2. Simpan detail Aktivitas-nya
                        $faseProgram->aktivitasKunci()->updateOrCreate([
                            'aktivitas_kunci' => $item['aktivitas_kunci'],
                            'output_kunci' => $item['output_kunci'],
                        ]);
                    }
                }
            }
        }

        if (! empty($data['aktor']) && is_array($data['aktor'])) {

            foreach ($data['aktor'] as $item) {

                if (isset($item['is_locked2']) && $item['is_locked2']) {

                    $employeeId = $item['id_employee'] ?? null;

                    if ($employeeId) {
                        $this->createUserForEmployee($employeeId);
                    }
                }
            }
        }

        $dates = $this->record->tanggalPelaksanaanKegiatan;

        if ($dates->isNotEmpty()) {

            // 1. Get the values (Carbon objects)
            $minCarbon = Carbon::parse($dates->min('tanggal_mulai_kegiatan'));
            $maxCarbon = Carbon::parse($dates->max('tanggal_selesai_kegiatan'));

            $userUnit = auth()->user()->id_organization;

            // 2. Insert with Split Columns
            $pj_activity = PenjadwalanAktivitas::create([
                'nama' => $this->record->nama_program_kerja,
                'kategori' => 'cat-2',
                'created_by' => $userUnit,
                'id_program_kerja' => $this->record->id,

                // Split Start
                'tanggal_mulai' => $minCarbon->format('Y-m-d'),
                'jam_mulai' => $minCarbon->format('H:i:s'),

                // Split End
                'tanggal_selesai' => $maxCarbon->format('Y-m-d'),
                'jam_selesai' => $maxCarbon->format('H:i:s'),
            ]);

            $involvedUnitIds = $this->record->programOrganization()->pluck('organization.id')->toArray();

            foreach ($involvedUnitIds as $unitId) {
                // Safety check to ensure we don't insert if ID is null
                if (! $unitId) {
                    continue;
                }

                $status = ($unitId == $userUnit) ? 'approved' : 'pending';

                AktivitasOrganisasi::create([
                    'id_aktivitas' => $pj_activity->id,
                    'id_organization' => $unitId,
                ]);

                PenjadwalanAktivitasApproval::create([
                    'activity_id' => $pj_activity->id,
                    'unit_id' => $unitId,
                    'status' => $status,
                ]);
            }

            Notification::make()
                ->success()
                ->title('Penjadwalan Aktivitas Dibuat')
                ->body('Jadwal otomatis ditambahkan ke kalender aktivitas.')
                ->send();
        }

        if ($data['proker_pembinaan']) {
            // Jika checkbox true, buat atau update relasi
            $record->prokerPengembanganPembinaanHR()->updateOrCreate(
                [], // hasOne -> kosongkan kondisi
                ['id_program_kerja' => $record->id]
            );
        } else {
            // Jika checkbox false, hapus relasinya jika ada
            $record->prokerPengembanganPembinaanHR()?->delete();
        }
    }

    protected function createUserForEmployee($employeeId)
    {
        $employee = Employee::find($employeeId);

        if ($employee && ! $employee->user_id) {

            $cleanName = Str::lower($employee->nama);
            $email = str_replace(' ', '_', $cleanName) . '@mail.com';

            $existingUser = User::where('email', $email)->first();

            if (! $existingUser) {

                $user = User::create([
                    'name' => $employee->nama,
                    'email' => $email,
                    'password' => Hash::make('12345678'),

                ]);

                $user->assignRole('PIC');

                $employee->update([
                    'user_id' => $user->id,
                ]);
            } else {

                $employee->update([
                    'user_id' => $existingUser->id,
                ]);
            }
        }
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('clear_draft')
                ->label('Hapus Draft')
                ->icon('heroicon-o-trash')
                ->color('danger')
                ->requiresConfirmation()
                ->modalHeading('Hapus Draft?')
                ->modalDescription('Apakah Anda yakin ingin menghapus draft ini? Semua data yang belum disimpan akan hilang dan tidak dapat dikembalikan.')
                ->modalSubmitActionLabel('Ya, Hapus Draft')
                ->modalCancelActionLabel('Batal')
                ->modalIcon('heroicon-o-exclamation-triangle')
                ->action(function () {
                    $userId = auth()->id();

                    // Dispatch event untuk clear draft
                    $this->dispatch('clear-draft');

                    // Clear via JavaScript
                    $this->js(<<<JS
                        try {
                            const storageKey = 'program_kerja_draft_{$userId}';
                            const expiryKey = 'program_kerja_draft_expiry_{$userId}';

                            localStorage.removeItem(storageKey);
                            localStorage.removeItem(expiryKey);

                            console.log('✅ Draft cleared manually');

                            // Dispatch event
                            window.dispatchEvent(new CustomEvent('clear-draft'));
                        } catch (e) {
                            console.error('❌ Error clearing draft:', e);
                        }
                    JS);

                    Notification::make()
                        ->success()
                        ->title('Draft Berhasil Dihapus')
                        ->body('Form telah dikosongkan dan draft dihapus.')
                        ->duration(5000)
                        ->send();

                    // Redirect untuk refresh halaman
                    return redirect()->to($this->getResource()::getUrl('create'));
                })
                // Visible hanya jika ada draft (akan dicek via JS di frontend)
                ->extraAttributes([
                    'x-data' => '{ hasDraft: false }',
                    'x-init' => "hasDraft = localStorage.getItem('program_kerja_draft_" . auth()->id() . "') !== null",
                    'x-show' => 'hasDraft',
                    'x-on:draft-saved.window' => "hasDraft = true",
                    'x-on:draft-cleared.window' => "hasDraft = false",
                ]),
        ];
    }
}
