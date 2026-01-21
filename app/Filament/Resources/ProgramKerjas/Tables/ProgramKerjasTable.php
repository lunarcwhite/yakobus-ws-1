<?php

namespace App\Filament\Resources\ProgramKerjas\Tables;

use App\Filament\Resources\AnggaranProgramKerjas\AnggaranProgramKerjaResource;
use App\Filament\Resources\ProgramKerjas\ProgramKerjaResource;
use App\Models\AnggaranProgramKerja;
use App\Models\CatatanProgramKerja;
use App\Models\ProgramKerja;
use App\Models\RevisiProgramKerja;
use App\Models\StatusApproval;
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
        $level = $user->level;

        return $table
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
                    ->money('IDR')
                    ->label('Budget')
                    ->default(0)
                    ->description(function ($state, $record) {
                        $user = auth()->user();

                        // 1. Cek apakah user memiliki role KEPALA_UNIT atau Unit
                        $hasRightRole = $user && $user->hasRole(['KEPALA_UNIT', 'UNIT']);

                        // 2. Tampilkan hanya jika role sesuai DAN budget 0
                        if ($hasRightRole && $state == 0) {
                            return new HtmlString(
                                '<a href="' . AnggaranProgramKerjaResource::getUrl('create', ['record' => $record->id]) . '" 
                style="color: #d97706; text-decoration: none; font-weight: 500;"
                onmouseover="this.style.textDecoration=\'underline\'" 
                onmouseout="this.style.textDecoration=\'none\'">
                + Input Budget
            </a>'
                            );
                        }
                        $idAnggaran = AnggaranProgramKerja::where('id_program_kerja', $record->id)->first();
                        if (! $idAnggaran) {
                            return null;
                        }
                        return new HtmlString(
                            '<a href="' . AnggaranProgramKerjaResource::getUrl('view', [
                                'record' => $idAnggaran->id,
                            ]) . '" 
                style="color: #d97706; text-decoration: none; font-weight: 500;"
                onmouseover="this.style.textDecoration=\'underline\'" 
                onmouseout="this.style.textDecoration=\'none\'">
                + Lihat Budget
            </a>'
                        );
                    }),
                TextColumn::make('status_approval')
                    ->label('Status approval')
                    ->badge() // Made this a badge too for consistency
                    ->sortable()
                    ->formatStateUsing(fn($state) => match ($state) {
                        StatusApproval::PENDING => 'Pending',
                        StatusApproval::DIAPPROVE_KEPALA_UNIT => 'Approved oleh Kepala Unit',
                        StatusApproval::DIREJECT_KEPALA_UNIT => 'Perlu revisi dari Kepala Unit',
                        StatusApproval::DIAJUKAN => 'Diajukan',
                        StatusApproval::DIAJUKAN_KE_PLH => 'Diajukan ke Executive Director',
                        StatusApproval::DIREJECT_PLH => 'Ditolak oleh Executive Director',
                        StatusApproval::DIAPPROVE_PLH => 'Approved oleh Executive Director',
                        default => '-',
                    })

                    ->color(fn($state) => match ($state) {
                        StatusApproval::PENDING => 'gray',
                        StatusApproval::DIAPPROVE_KEPALA_UNIT => 'success',
                        StatusApproval::DIREJECT_KEPALA_UNIT => 'danger',
                        StatusApproval::DIAJUKAN => 'info',
                        StatusApproval::DIAJUKAN_KE_PLH => 'info',
                        StatusApproval::DIREJECT_PLH => 'danger',
                        StatusApproval::DIAPPROVE_PLH => 'success',
                        default => 'gray',
                    }),

                TextColumn::make('kelengkapan_data')
                    ->label('Status Draft Project')
                    ->badge()
                    ->getStateUsing(fn($record) => $record->isComplete() ? 'Lengkap' : 'Belum lengkap')
                    ->color(fn(string $state): string => $state === 'Lengkap' ? 'success' : 'warning')
                    ->icon(fn(string $state): string => $state === 'Lengkap' ? 'heroicon-m-check-badge' : 'heroicon-m-exclamation-triangle')
                    ->tooltip(function ($record): ?string {
                        $missing = $record->getIncompleteFields();

                        if (empty($missing)) {
                            return '✓ Data sudah lengkap';
                        }

                        // Header dengan pembatas visual
                        $header = '⚠ Data yang belum terisi (' . count($missing) . ' data)';
                        $divider = str_repeat('─', 30); // Garis horizontal sederhana

                        // Format setiap item dengan bullet point unicode
                        $list = collect($missing)
                            ->map(fn($item) => '• ' . trim($item))
                            ->implode("\n");

                        return "{$header}\n{$divider}\n{$list}";
                    }),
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
                        $checker = new ScheduleConflictChecker;

                        $conflictHTML = $checker
                            ->setActivities($record->tanggalPelaksanaanKegiatan)
                            ->setOrganizationId($record->id_organization)
                            ->ignoreRecordId($record->id)
                            ->getFormattedHtmlResult();

                        return [
                            // Flag to tell the action a conflict exists
                            Hidden::make('has_conflict')
                                ->default(! empty($conflictHTML)),

                            // The Warning UI
                            TextEntry::make('conflict_alert')
                                ->hiddenLabel()
                                ->color('warning')
                                ->icon('heroicon-o-exclamation-triangle')
                                ->state(new HtmlString("<p style='font-size: 0.875rem; color: #6b7280; margin-bottom: 0.5rem;'>Terdapat bentrok jadwal. Jika ingin melanjutkan, mohon isi catatan di bawah ini.</p>" . $conflictHTML))
                                ->visible(! empty($conflictHTML)),

                            // The Note Input
                            Textarea::make('catatan_bentrok')
                                ->label('Catatan Pengajuan (Wajib)')
                                ->placeholder('Jelaskan alasan pengajuan meskipun jadwal bentrok...')
                                ->rows(3)
                                ->required(fn() => ! empty($conflictHTML))
                                ->visible(fn() => ! empty($conflictHTML)),
                        ];
                    })
                    // ->modalSubheading('Ajukan project untuk diapprove?')
                    ->action(function ($record, array $data) use ($user) {

                        if (! empty($data['has_conflict']) && ! empty($data['catatan_bentrok'])) {
                            CatatanProgramKerja::create([
                                'id_program_kerja' => $record->id,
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
