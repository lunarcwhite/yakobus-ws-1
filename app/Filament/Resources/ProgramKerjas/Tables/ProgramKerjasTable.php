<?php

namespace App\Filament\Resources\ProgramKerjas\Tables;

use App\Filament\Resources\AnggaranProgramKerjas\AnggaranProgramKerjaResource;
use App\Filament\Resources\ProgramKerjas\ProgramKerjaResource;
use App\Models\AnggaranProgramKerja;
use App\Models\CatatanProgramKerja;
use App\Models\ProgramKerja;
use App\Models\RevisiProgramKerja;
use App\Enums\StatusApproval;
use App\Utils\QueryUtils;
use App\Utils\ScheduleConflictChecker;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Textarea;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\HtmlString;
use Illuminate\View\View;

class ProgramKerjasTable
{
    public static function configure(Table $table): Table
    {
        $user = Auth::user();
        // 1. Hitung Total Budget sesuai hak akses user (Unit atau Global)
        $totalBudget = QueryUtils::getGrandTotal();
        $formattedTotal = 'Rp ' . number_format($totalBudget, 0, ',', '.');

        // 2. Tentukan teks deskripsi berdasarkan Role
        $scopeText = $user->hasRole(['PLH', 'SUPER_ADMIN'])
            ? "Total Budget Seluruh Unit/division"
            : "Total Budget " . ($user->organization->nama_organization ?? 'Unit/division');

        $headerText = "
    <div style='display: flex; flex-direction: column; gap: 4px; margin-bottom: 8px;'>
        <span style='font-size: 0.875rem; color: #6b7280; line-height: 1.25rem;'>
            {$scopeText}: 
            <strong style='color: #0284c7; font-weight: 700; font-size: 1rem;'>
                {$formattedTotal}
            </strong>
        </span>
    </div>
";

        return $table
            ->description(new HtmlString($headerText))

            ->modifyQueryUsing(function (Builder $query) {
                return QueryUtils::applyAccessControl($query);
            })
            // Optional: Sort so "Owned" programs appear first
            ->defaultSort(function (Builder $query) use ($user) {
                // Determine sort logic based on ownership
                if ($user && $user->id_organization) {
                    return $query->orderByRaw('CASE WHEN id_organization = ? THEN 0 ELSE 1 END', [$user->id_organization]);
                }

                return $query;
            })
            ->columns([
                // 3. BADGE: Status Kepemilikan (Visual Separation)
                TextColumn::make('status_kepemilikan')
                    ->label('Status Kepemilikan')
                    ->hidden(function () use ($user) {
                        if ($user->hasRole(['PLH', 'SUPER_ADMIN'])) {
                            return true;
                        }
                    })
                    ->badge()
                    ->getStateUsing(function (ProgramKerja $record) use ($user) {
                        // Safe check for PLH who might not have organization

                        if (! $user->id_organization) {
                            return 'Connected';
                        }

                        return $record->id_organization == $user->id_organization
                            ? 'Project Internal'
                            : 'Project Undangan';
                    })
                    ->color(fn(string $state): string => match ($state) {
                        'Project Internal' => 'success',
                        'Project Undangan' => 'warning',
                        default => 'gray',
                    })
                    ->icon(fn(string $state): string => match ($state) {
                        'Project Internal' => 'heroicon-m-home',
                        'Project Undangan' => 'heroicon-m-user-group',
                        default => 'heroicon-m-eye',
                    }),

                // TextColumn::make('kode_program_kerja')->label('Kode Project')->searchable()->toggleable(),
                TextColumn::make('nama_program_kerja')->label('Nama Project')
                    ->searchable()->wrap(), // Wrap long names
                TextColumn::make('kriteria_sasaran_peserta')
                    ->label('Sasaran Peserta')
                    ->state(function ($record) {
                        return $record->sasaranPeserta
                            ->map(function ($sasaran) {
                                return trim(
                                    $sasaran->jumlah_peserta . ' ' .
                                        ($sasaran->satuanPeserta->satuan_peserta ?? '') . ' ' .
                                        ($sasaran->jenjang->jenjang ?? '')
                                );
                            })
                            ->implode(', ');
                    }),
                TextColumn::make('tahunPelajaran.tahun_pelajaran')
                    ->label('Tahun Ajaran')
                    ->searchable()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('organization.nama_organization')
                    ->label('Unit/Division') // Renamed for clarity
                    ->searchable()
                    ->sortable(),
                TextColumn::make('anggaran_project')
                    ->getStateUsing(fn(ProgramKerja $record) => QueryUtils::getGrandTotal(['id_program_kerja' => $record->id]))
                    ->money('IDR')
                    ->label('Budget')
                    ->default(0)
                    ->description(function (ProgramKerja $record) {
                        $label = $record->anggaranProgramKerja ? ' Lihat Budget' : '+ Input Budget';

                        // Sembunyikan link input jika bukan role yang berhak
                        if (!$record->anggaranProgramKerja && !$record->canInputBudget()) {
                            return null;
                        }

                        return new HtmlString("
            <a href='{$record->getAnggaranUrl()}' 
               style='color: #d97706; text-decoration: none; font-weight: 500;'
               onmouseover='this.style.textDecoration=\"underline\"' 
               onmouseout='this.style.textDecoration=\"none\"'>
               {$label}
            </a>
        ");
                    }),
                TextColumn::make('status_approval')
                    ->label('Status approval')
                    ->badge() // Made this a badge too for consistency
                    ->sortable(),

                TextColumn::make('kelengkapan_data')
                    ->label('Status Draft Project')
                    ->badge()
                    ->getStateUsing(fn($record) => $record->isComplete() ? 'Lengkap' : 'Belum Lengkap')
                    ->color(fn($record) => $record->isComplete() ? 'success' : 'warning')
                    ->icon(fn($record) => $record->isComplete() ? 'heroicon-m-check-badge' : 'heroicon-m-exclamation-triangle')
                    ->tooltip(fn($record) => $record->getIncompleteTooltip()),
            ])
            ->headerActions([
                Action::make('executive_director_notes')
                    ->label('Catatan dari Executive Director')
                    ->icon('heroicon-m-clipboard-document-list')
                    ->color('danger')
                    ->visible(function (): bool {
                        $organizationId = auth()->user()->id_organization;

                        return RevisiProgramKerja::query()
                            ->where('bagian_yang_perlu_direvisi', 'catatan dari Executive Director')
                            ->whereHas('programKerja', function ($q) use ($organizationId) {
                                $q->where('id_organization', $organizationId);
                            })
                            ->exists();
                    })
                    ->modalHeading('Catatan dari Executive Director')
                    ->modalSubmitAction(false)
                    ->modalCancelAction(fn($action) => $action->label('Tutup'))
                    ->modalContent(function (): View {
                        $organizationId = auth()->user()->id_organization;

                        $revisions = RevisiProgramKerja::query()
                            ->with('user')
                            ->where('bagian_yang_perlu_direvisi', 'catatan dari Executive Director')
                            ->whereHas('programKerja', function ($q) use ($organizationId) {
                                $q->where('id_organization', $organizationId);
                            })
                            ->latest()
                            ->get()
                            ->unique('keterangan_revisi');

                        return view('filament.components.project-executive-notes', [
                            'revisions' => $revisions,
                        ]);
                    }),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make()
                    // Logic: You can only edit if you OWN it
                    ->visible(fn($record) => $record->id_organization == $user->id_organization)
                    ->hidden(
                        fn($record) => in_array($record->status_approval, [StatusApproval::DIAJUKAN, StatusApproval::DIAJUKAN_KE_PLH, StatusApproval::DIAPPROVE_KEPALA_UNIT, StatusApproval::DIAPPROVE_PLH])
                    ),

                Action::make('ajukanProgram')
                    ->label('Ajukan')
                    ->icon('heroicon-o-paper-airplane') // Changed icon to represent sending
                    ->color('info')
                    // Logic: Can only Ajukan if you OWN it
                    ->visible(
                        fn($record) => $record->id_organization == $user->id_organization &&
                            (in_array($record->status_approval, [StatusApproval::PENDING, StatusApproval::DIREJECT_KEPALA_UNIT, StatusApproval::DIREJECT_PLH])) &&
                            ! $user->hasRole('PLH') && $record->isComplete()
                    )
                    ->requiresConfirmation()
                    ->modalHeading('Ajukan Project?')
                    ->schema(function (ProgramKerja $record) {
                        // $checker = new ScheduleConflictChecker;

                        // $conflictHTML = $checker
                        //     ->setActivities($record->tanggalPelaksanaanKegiatan)
                        //     ->setOrganizationId($record->id_organization)
                        //     ->ignoreRecordId($record->id)
                        //     ->getFormattedHtmlResult();

                        // Ambil HTML bentrok dari Model Program Kerja
                        $conflictHTML = $record->getScheduleConflictAlert();
                        $hasConflict = !empty($conflictHTML);

                        return [
                            // Flag to tell the action a conflict exists
                            // Hidden::make('has_conflict')
                            //     ->default(! empty($conflictHTML)),
                            Hidden::make('has_conflict')->default($hasConflict),

                            // The Warning UI
                            // Tampilkan alert hanya jika ada bentrok
                            TextEntry::make('conflict_alert')
                                ->hiddenLabel()
                                ->visible($hasConflict)
                                ->state(new HtmlString("
                    <div style='margin-bottom: 15px;'>
                        <p style='font-size: 0.875rem; color: #b45309; background-color: #fffbeb; padding: 10px; border-radius: 6px; border: 1px solid #fcd34d;'>
                            <strong>⚠️ Perhatian:</strong> Ditemukan jadwal yang bersamaan pada rentang waktu ini. Anda tetap dapat mengajukan, namun wajib memberikan alasan.
                        </p>
                        {$conflictHTML}
                    </div>
                ")),

                            Textarea::make('catatan_bentrok')
                                ->label('Alasan/Catatan Pengajuan')
                                ->placeholder('Contoh: Event tetap dilaksanakan karena ruang lingkup berbeda...')
                                ->required($hasConflict) // Wajib diisi jika ada bentrok
                                ->visible($hasConflict)
                                ->rows(3),
                        ];
                    })
                    // ->modalSubheading('Ajukan project untuk diapprove?')
                    ->action(function ($record, array $data) use ($user) {

                        // Simpan catatan jika ada bentrok
                        if (!empty($data['has_conflict']) && !empty($data['catatan_bentrok'])) {
                            $record->catatanProgramKerja()->create([
                                'catatan' => $data['catatan_bentrok'],
                                'created_by' => $user->id,
                            ]);
                        }

                        $record->update([
                            'status_approval' => StatusApproval::DIAJUKAN,
                            'status_changed_by' => $user->hasRole('KEPALA_UNIT') ? 'Kepala Unit' : 'Unit',
                            'status_phase' => 'Diajukan',
                            'stamps_diajukan' => now(),
                            'batas_waktu_diapprove' => now()->addWeekdays(5),
                        ]); // ubah ke 3

                        Notification::make()
                            ->title('Project diajukan')
                            ->success()
                            ->send();
                    })->successRedirectUrl(ProgramKerjaResource::getUrl('index')),
            ])
            ->defaultSort('created_at', 'desc')
            ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])]);
    }
}
