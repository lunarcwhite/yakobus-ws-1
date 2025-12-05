<?php

namespace App\Filament\Resources\ProgramKerjas\Tables;

use App\Models\ProgramKerja;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class ProgramKerjasTable
{
    public static function configure(Table $table): Table
    {
        $user = Auth::user();
        $level = $user->level;

        return $table
            ->modifyQueryUsing(function (Builder $query) use ($user) {
                // 1. PLH & Super Admin Bypass (See Everything)
                if ($user->hasRole('PLH') || $user->hasRole('SUPER_ADMIN')) {
                    return $query;
                }

                $userOrgId = $user->id_organization;

                // 2. Complex Filter: (Owned by Unit) OR (Invited via Program Activity)
                return $query->where(function (Builder $groupQuery) use ($userOrgId) {

                    // Condition A: Standard Ownership
                    $groupQuery->where(function ($q) use ($userOrgId) {
                        $q->where('id_organization', $userOrgId);
                    })

                    // Condition B: Invited via Activity (Cat-2 "Program")
                        ->orWhereHas('penjadwalanAktivitas', function (Builder $activityQuery) use ($userOrgId) {
                            $activityQuery
                                ->where('kategori', 'cat-2') // Specifically 'Program' category
                                ->whereHas('approvals', function (Builder $approvalQuery) use ($userOrgId) {
                                    $approvalQuery
                                        ->where('unit_id', $userOrgId)
                                        ->where('status', 'approved');
                                });
                        });
                });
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
                            return 'Admin View';
                        }

                        return $record->id_organization == $user->id_organization
                            ? 'Milik Unit'
                            : 'Program Undangan';
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'Milik Unit' => 'success',
                        'Program Undangan' => 'warning',
                        default => 'gray',
                    })
                    ->icon(fn (string $state): string => match ($state) {
                        'Milik Unit' => 'heroicon-m-home',
                        'Program Undangan' => 'heroicon-m-user-group',
                        default => 'heroicon-m-eye',
                    }),

                TextColumn::make('kode_program_kerja')->label('Kode')->searchable()->toggleable(),
                TextColumn::make('nama_program_kerja')->label('Nama Program')->searchable()->wrap(), // Wrap long names

                TextColumn::make('tahunPelajaran.tahun_pelajaran')
                    ->label('Tahun')
                    ->searchable()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('organization.nama_organization')
                    ->label('Unit Pemilik') // Renamed for clarity
                    ->searchable()
                    ->sortable(),

                TextColumn::make('status_approval')
                    ->label('Status')
                    ->badge() // Made this a badge too for consistency
                    ->sortable()
                    ->formatStateUsing(fn ($state) => match ($state) {
                        0 => 'Pending',
                        1 => 'Approved',
                        2 => 'Butuh Revisi',
                        3 => 'Diajukan',
                        default => '-',
                    })
                    ->color(fn ($state) => match ($state) {
                        0 => 'gray',
                        1 => 'success',
                        2 => 'danger',
                        3 => 'info',
                        default => 'gray',
                    }),

                TextColumn::make('status_changed_by')
                    ->label('Diubah Oleh'),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make()
                    // Logic: You can only edit if you OWN it
                    ->visible(fn ($record) => $record->id_organization == $user->id_organization)
                    ->hidden(fn ($record) => in_array($record->status_approval, [3])
                        || ($record->status_approval == 1 && $record->status_changed_by != 'PLH')
                    ),

                Action::make('ajukanProgram')
                    ->label('Ajukan')
                    ->icon('heroicon-o-paper-airplane') // Changed icon to represent sending
                    ->color('info')
                    // Logic: Can only Ajukan if you OWN it
                    ->visible(fn ($record) => $record->id_organization == $user->id_organization &&
                        ($record->status_approval == 0 || $record->status_approval == 2) &&
                        $level != 'plh'
                    )
                    ->requiresConfirmation()
                    ->modalHeading('Ajukan Program?')
                    ->modalSubheading('Yakin ingin mengajukan program ini untuk mendapatkan persetujuan?')
                    ->action(function ($record) {
                        $record->update([
                            'status_approval' => 3,
                            'status_changed_by' => auth()->user()->level == 'kepala_unit' ? 'Kepala Unit' : 'Unit',
                            'status_phase' => 'Diajukan',
                        ]);

                        Notification::make()
                            ->title('Program berhasil diajukan')
                            ->success()
                            ->send();
                    }),
            ])
            ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])]);
    }
}
