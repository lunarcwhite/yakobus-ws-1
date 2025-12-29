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
                $userOrgId = Auth::user()->id_organization;

                if (Auth::user()->hasRole(['PLH', 'SUPER_ADMIN'])) {
                    return $query;
                }

                if (Auth::user()->hasRole('PIC')) {
                    return $query->whereHas('programKerja.aktor.employee', function ($q) {
                        $q->where('user_id', Auth::user()->id);
                    });
                }

                return $query->where(function (Builder $subQuery) use ($userOrgId) {

                    $subQuery->where('created_by', $userOrgId)

                        ->orWhereHas('approvals', function (Builder $approvalQuery) use ($userOrgId) {
                            $approvalQuery->where('unit_id', $userOrgId)
                                ->where('status', 'approved'); // Assuming 'approved' is the value
                        });
                })

                    ->orderByRaw('CASE WHEN created_by = ? THEN 0 ELSE 1 END', [$userOrgId]);
            })
            ->columns([

                TextColumn::make('status_kepemilikan')
                    ->label('Ownership Status')
                    ->badge()
                    ->hidden(Auth::user()->hasRole(['PLH', 'SUPER_ADMIN']))
                    ->getStateUsing(function (PenjadwalanAktivitas $record) {

                        if (! Auth::user()->id_organization) {
                            return 'Connected';
                        }

                        return $record->created_by == Auth::user()->id_organization
                            ? 'Division Project'
                            : 'Invitation';
                    })
                    ->color(fn(string $state): string => match ($state) {
                        'Division Project' => 'success',
                        'Invitation' => 'warning',
                        default => 'gray'
                    })
                    ->icon(fn(string $state): string => match ($state) {
                        'Division Project' => 'heroicon-m-home',
                        'Invitation' => 'heroicon-m-envelope',
                        default => 'heroicon-m-eye'
                    }),

                TextColumn::make('nama')
                    ->label('Event Name')
                    ->searchable(),
                TextColumn::make('organisasi.nama_organization')
                    ->label('Division')
                    ->searchable(),
                TextColumn::make('tanggal')
                    ->label('Date')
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
            ->filters([
                //
            ])
            ->recordActions([
                EditAction::make(),
                ViewAction::make(),
                Action::make('programKerjaSee')
                    ->icon('heroicon-m-link')
                    ->label('View Project')
                    ->visible(function (PenjadwalanAktivitas $record) {
                        return $record->id_program_kerja != null;
                    })
                    ->url(fn(PenjadwalanAktivitas $record): string => route('filament.admin.resources.program-kerjas.view', ['record' => $record->id_program_kerja])),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
