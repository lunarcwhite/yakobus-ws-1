<?php

namespace App\Filament\Resources\PenjadwalanAktivitas\Tables;

use App\Models\PenjadwalanAktivitas;
use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class PenjadwalanAktivitasTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(function (Builder $query) {
                $query->with(['organisasi']);
                $userOrgIds = Auth::user()->organizationIds();
                $defaultOrgId = Auth::user()->organizationId() ?? 0;

                if (Auth::user()->hasRole(['PLH', 'SUPER_ADMIN'])) {
                    return $query;
                }

                if (Auth::user()->hasRole('PIC')) {
                    return $query->whereHas('programKerja.aktor.employee', function ($q) {
                        $q->where('user_id', Auth::user()->id);
                    });
                }

                return $query->where(function (Builder $subQuery) use ($userOrgIds) {

                    $subQuery->whereIn('created_by', $userOrgIds)

                        ->orWhereHas('approvals', function (Builder $approvalQuery) use ($userOrgIds) {
                            $approvalQuery->whereIn('unit_id', $userOrgIds)
                                ->where('status', 'approved'); // Assuming 'approved' is the value
                        });
                })

                    ->orderByRaw('CASE WHEN created_by = ? THEN 0 ELSE 1 END', [$defaultOrgId]);
            })
            ->columns([

                TextColumn::make('status_kepemilikan')
                    ->label('Status kepemilikan')
                    ->badge()
                    ->hidden(Auth::user()->hasRole(['PLH', 'SUPER_ADMIN']))
                    ->getStateUsing(function (PenjadwalanAktivitas $record) {

                        if (! Auth::user()->organizationId()) {
                            return 'Connected';
                        }

                        return in_array($record->created_by, Auth::user()->organizationIds())
                            ? 'Project unit/division'
                            : 'Project undangan';
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'Project unit/division' => 'success',
                        'Project undangan' => 'warning',
                        default => 'gray'
                    })
                    ->icon(fn (string $state): string => match ($state) {
                        'Project unit/division' => 'heroicon-m-home',
                        'Project undangan' => 'heroicon-m-envelope',
                        default => 'heroicon-m-eye'
                    }),

                TextColumn::make('nama')
                    ->label('Nama event')
                    ->searchable(),
                TextColumn::make('organisasi.nama_organization')
                    ->label('Unit/division')
                    ->searchable(),
                TextColumn::make('tanggal')
                    ->label('Tanggal')
                    ->html()
                    ->getStateUsing(function ($record) {

                        $startDate = $record->tanggal_mulai ?? null;
                        $endDate = $record->tanggal_selesai ?? null;

                        if (! $startDate) {
                            return '-';
                        }

                        try {
                            $start = Carbon::parse($startDate)->locale('id')->translatedFormat('d M Y');
                            $end = $endDate
                                ? Carbon::parse($endDate)->locale('id')->translatedFormat('d M Y')
                                : null;
                        } catch (\Exception $e) {
                            return '-';
                        }

                        if ($end && $startDate !== $endDate) {
                            return "<span>{$start} - {$end}</span>";
                        }

                        return "<span>{$start}</span>";
                    })
                    ->sortable('tanggal_mulai'),

                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

            ])
            ->tap(fn (Table $table) => \App\Filament\Tables\TableReadability::apply(
                $table,
                textColumns: ['nama', 'organisasi.nama_organization'],
            ))
            ->filters([
                //
            ])
            ->recordActions([
                EditAction::make(),
                ViewAction::make(),
                Action::make('programKerjaSee')
                    ->icon('heroicon-m-link')
                    ->label('Lihat project')
                    ->visible(function (PenjadwalanAktivitas $record) {
                        return $record->id_program_kerja != null;
                    })
                    ->url(fn (PenjadwalanAktivitas $record): string => route('filament.admin.resources.program-kerjas.view', ['record' => $record->id_program_kerja])),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
