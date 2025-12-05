<?php

namespace App\Filament\Resources\AnggaranProgramKerjas\Tables;

use App\Models\AnggaranProgramKerja;
use App\Models\ProgramKerja;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class AnggaranProgramKerjasTable
{
    public static function configure(Table $table): Table
    {
        $user = auth()->user();

        return $table
            ->query(
                ProgramKerja::query()
                    ->when(
                        // Keep your existing permission check
                        $user && ! $user->hasRole(['PLH', 'SUPER_ADMIN']),

                        // Updated Filter Logic: Owned OR Invited
                        fn ($query) => $query->where(function ($subQuery) use ($user) {
                            $subQuery
                                // 1. Owned by Unit
                                ->where('id_organization', $user->id_organization)
                                // 2. Invited via Program Activity (Cat-2) & Approved
                                ->orWhereHas('penjadwalanAktivitas', function ($activityQuery) use ($user) {
                                    $activityQuery
                                        ->where('kategori', 'cat-2')
                                        ->whereHas('approvals', function ($approvalQuery) use ($user) {
                                            $approvalQuery
                                                ->where('unit_id', $user->id_organization)
                                                ->where('status', 'approved');
                                        });
                                });
                        })
                    )
                    ->withSum('anggaranProgramKerja', 'total')
            )
            ->columns([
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
                TextColumn::make('nama_program_kerja')
                    ->label('Program Kerja')
                    ->searchable()

                    ->sortable(),
                TextColumn::make('anggaran_program_kerja_sum_total')
                    ->default(0)
                    ->label('Jumlah Total Anggaran')
                    ->money('IDR', true) // optional formatting
                    ->sortable(),

                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                //
            ])
            ->recordUrl(function ($record) {
                $anggaranId = AnggaranProgramKerja::where('id_program_kerja', $record->id)->value('id');

                return $anggaranId ? route('filament.admin.resources.anggaran-program-kerjas.view', ['record' => $anggaranId]) : null;
            })

            ->recordActions([
                ViewAction::make()
                    ->url(
                        fn ($record) => route('filament.admin.resources.anggaran-program-kerjas.view', [
                            'record' => AnggaranProgramKerja::where('id_program_kerja', $record->id)->value('id'),
                        ]),
                    )
                    ->visible(fn ($record) => ! is_null(AnggaranProgramKerja::where('id_program_kerja', $record->id)->value('id'))),

                EditAction::make('editAnggaran') // Good practice to give unique names if multiple EditActions exist
                    ->label('Ubah Anggaran')
                    ->icon('heroicon-m-banknotes')
                    ->url(fn ($record) => route('filament.admin.resources.anggaran-program-kerjas.edit', [
                        'record' => AnggaranProgramKerja::where('id_program_kerja', $record->id)->value('id'),
                    ]))
                    ->visible(fn ($record) =>
                        // 1. OWNERSHIP CHECK: Only the Unit that owns the program can edit
                        $record->id_organization == auth()->user()->id_organization
                        // 2. EXISTING CHECK: Only show if the Anggaran record actually exists
                        && ! is_null(AnggaranProgramKerja::where('id_program_kerja', $record->id)->value('id'))
                    ),
            ])
            ->toolbarActions([
                // BulkActionGroup::make([
                //     DeleteBulkAction::make(),
                // ]),
            ])
            ->allowDuplicates(false);
    }
}
