<?php

namespace App\Filament\Resources\UndanganKegiatans\Tables;

use App\Filament\Resources\UndanganKegiatans\UndanganKegiatanResource;
use App\Models\PenjadwalanAktivitas;
use App\Models\PenjadwalanAktivitasUnit;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class UndanganKegiatansTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->query(
                function () {
                    $userOrgIds = Auth::user()->organizationIds();

                    if (Auth::user()->hasRole(['PLH', 'SUPER_ADMIN'])) {
                        return PenjadwalanAktivitas::query()
                            ->with(['unit', 'organisasi'])
                            ->whereHas('approvals', function (Builder $query) {
                                $query->where('status', 'pending');
                            });
                    }

                    return PenjadwalanAktivitas::query()
                        ->with(['unit', 'organisasi'])
                        ->whereHas('approvals', function (Builder $query) use ($userOrgIds) {
                            $query->whereIn('unit_id', $userOrgIds)
                                ->where('status', 'pending');
                        });
                }
            )
            ->columns([
                TextColumn::make('nama')
                    ->label('Nama event')
                    ->searchable(),
                TextColumn::make('unit.nama_organization') // Assuming relationship exists
                    ->label('Dibuat oleh:'),
                TextColumn::make('organisasi.nama_organization') // Assuming relationship exists
                    ->label('Unit/division yang terlibat'),
                TextColumn::make('tanggal_mulai')
                    ->label('Tanggal mulai')
                    ->date(),
                TextColumn::make('tanggal_selesai')
                    ->label('Tanggal selesai')
                    ->date(),
            ])
            ->filters([
                //
            ])

            ->recordActions([
                ViewAction::make()->modalHeading('Lihat undangan event')
                    ->modalActions([
                        Action::make('approve')
                            ->label('Approve')
                            ->disabled(function () {
                                $user = Auth::user();

                                return $user->hasRole(['PLH', 'SUPER_ADMIN']);
                            })
                            ->icon('heroicon-m-check')
                            ->color('success')
                            ->requiresConfirmation()
                            ->action(function (PenjadwalanAktivitas $record) {
                                $userOrgIds = Auth::user()->organizationIds();

                                $approval = $record->approvals()
                                    ->whereIn('unit_id', $userOrgIds)
                                    ->first();

                                if ($approval) {
                                    $approval->update(['status' => 'approved']);

                                    PenjadwalanAktivitasUnit::create([
                                        'activity_id' => $record->id,
                                        'unit_id' => $approval->unit_id,
                                    ]);

                                    Notification::make()
                                        ->title('Undangan event berhasil di approve')
                                        ->success()
                                        ->send();
                                }
                            })->successRedirectUrl(UndanganKegiatanResource::getUrl('index')),

                        // 3. REJECT ACTION
                        Action::make('reject')
                            ->label('Reject')
                            ->disabled(function () {
                                $user = Auth::user();

                                return $user->hasRole(['PLH', 'SUPER_ADMIN']);
                            })
                            ->icon('heroicon-m-x-mark')
                            ->color('danger')
                            ->requiresConfirmation()
                            ->action(function (PenjadwalanAktivitas $record) {
                                $userOrgIds = Auth::user()->organizationIds();

                                $approval = $record->approvals()
                                    ->whereIn('unit_id', $userOrgIds)
                                    ->first();

                                if ($approval) {
                                    $approval->update(['status' => 'rejected']);

                                    Notification::make()
                                        ->title('Undangan event berhasil di reject')
                                        ->danger()
                                        ->send();
                                }
                            })->successRedirectUrl(UndanganKegiatanResource::getUrl('index')),

                        Action::make('programKerjaSee')
                            ->icon('heroicon-m-link')
                            ->label('Lihat project')
                            ->visible(function (PenjadwalanAktivitas $record) {
                                return $record->id_program_kerja != null;
                            })
                            ->url(fn(PenjadwalanAktivitas $record): string => route('filament.admin.resources.program-kerjas.view', ['record' => $record->id_program_kerja])),
                    ]),
                Action::make('approve')
                    ->label('Approve')
                    ->icon('heroicon-m-check')
                    ->disabled(function () {
                        $user = Auth::user();

                        return $user->hasRole(['PLH', 'SUPER_ADMIN']);
                    })
                    ->color('success')
                    ->requiresConfirmation()
                    ->action(function (PenjadwalanAktivitas $record) {
                        $userOrgIds = Auth::user()->organizationIds();

                        $approval = $record->approvals()
                            ->whereIn('unit_id', $userOrgIds)
                            ->first();

                        if ($approval) {
                            $approval->update(['status' => 'approved']);

                            PenjadwalanAktivitasUnit::create([
                                'activity_id' => $record->id,
                                'unit_id' => $approval->unit_id,
                            ]);

                            Notification::make()
                                ->title('Undangan event berhasil di approve')
                                ->success()
                                ->send();
                        }
                    })->successRedirectUrl(UndanganKegiatanResource::getUrl('index')),

                // 3. REJECT ACTION
                Action::make('reject')
                    ->label('Reject')
                    ->disabled(function () {
                        $user = Auth::user();

                        return $user->hasRole(['PLH', 'SUPER_ADMIN']);
                    })
                    ->icon('heroicon-m-x-mark')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->action(function (PenjadwalanAktivitas $record) {
                        $userOrgIds = Auth::user()->organizationIds();

                        $approval = $record->approvals()
                            ->whereIn('unit_id', $userOrgIds)
                            ->first();

                        if ($approval) {
                            $approval->update(['status' => 'rejected']);

                            Notification::make()
                                ->title('Undangan event berhasil di reject')
                                ->danger()
                                ->send();
                        }
                    })->successRedirectUrl(UndanganKegiatanResource::getUrl('index')),
            ])
            ->toolbarActions([
                // BulkActionGroup::make([
                //     DeleteBulkAction::make(),
                // ]),
            ]);
    }
}
