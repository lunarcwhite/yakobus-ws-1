<?php

namespace App\Filament\Resources\UndanganKegiatans\Tables;

use App\Filament\Resources\UndanganKegiatans\UndanganKegiatanResource;
use App\Models\PenjadwalanAktivitas;
use App\Models\PenjadwalanAktivitasUnit;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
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
                    $userOrgId = Auth::user()->id_organization;

                    if (Auth::user()->hasRole(['PLH', 'SUPER_ADMIN'])) {
                        return PenjadwalanAktivitas::query()->whereHas('approvals', function (Builder $query) {
                            $query->where('status', 'pending');
                        });
                    }

                    return PenjadwalanAktivitas::query()
                        ->whereHas('approvals', function (Builder $query) use ($userOrgId) {
                            $query->where('unit_id', $userOrgId)
                                ->where('status', 'pending');
                        });

                }
            )
            ->columns([
                TextColumn::make('nama')
                    ->label('Nama Kegiatan')
                    ->searchable(),
                TextColumn::make('unit.nama_organization') // Assuming relationship exists
                    ->label('Dibuat Oleh:'),
                TextColumn::make('organisasi.nama_organization') // Assuming relationship exists
                    ->label('Unit yang terlibat'),
                TextColumn::make('tanggal_mulai')
                    ->label('Tanggal Mulai')
                    ->date(),
                TextColumn::make('tanggal_selesai')
                    ->label('Tanggal Selesai')
                    ->date(),
            ])
            ->filters([
                //
            ])

            ->recordActions([
                ViewAction::make()->modalHeading('Lihat Undangan Kegiatan')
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
                                $userOrgId = Auth::user()->id_organization;

                                $approval = $record->approvals()
                                    ->where('unit_id', $userOrgId)
                                    ->first();

                                if ($approval) {
                                    $approval->update(['status' => 'approved']);

                                    PenjadwalanAktivitasUnit::create([
                                        'activity_id' => $record->id,
                                        'unit_id' => $userOrgId,
                                    ]);

                                    Notification::make()
                                        ->title('Undangan kegiatan berhasil di approve')
                                        ->success()
                                        ->send();

                                }
                            })->successRedirectUrl(UndanganKegiatanResource::getUrl('index')),

                        // 3. REJECT ACTION
                        Action::make('reject')
                            ->label('Tolak')
                            ->disabled(function () {
                                $user = Auth::user();

                                return $user->hasRole(['PLH', 'SUPER_ADMIN']);
                            })
                            ->icon('heroicon-m-x-mark')
                            ->color('danger')
                            ->requiresConfirmation()
                            ->action(function (PenjadwalanAktivitas $record) {
                                $userOrgId = Auth::user()->id_organization;

                                $approval = $record->approvals()
                                    ->where('unit_id', $userOrgId)
                                    ->first();

                                if ($approval) {
                                    $approval->update(['status' => 'rejected']);

                                    Notification::make()
                                        ->title('Undangan kegiatan berhasil di tolak')
                                        ->danger()
                                        ->send();
                                }
                            })->successRedirectUrl(UndanganKegiatanResource::getUrl('index')),

                        Action::make('programKerjaSee')
                            ->icon('heroicon-m-link')
                            ->label('Lihat Program Kerja')
                            ->visible(function (PenjadwalanAktivitas $record) {
                                return $record->id_program_kerja != null;
                            })
                            ->url(fn (PenjadwalanAktivitas $record): string => route('filament.admin.resources.program-kerjas.view', ['record' => $record->id_program_kerja])),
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
                        $userOrgId = Auth::user()->id_organization;

                        $approval = $record->approvals()
                            ->where('unit_id', $userOrgId)
                            ->first();

                        if ($approval) {
                            $approval->update(['status' => 'approved']);

                            PenjadwalanAktivitasUnit::create([
                                'activity_id' => $record->id,
                                'unit_id' => $userOrgId,
                            ]);

                            Notification::make()
                                ->title('Undangan kegiatanberhasil di approve')
                                ->success()
                                ->send();
                        }
                    })->successRedirectUrl(UndanganKegiatanResource::getUrl('index')),

                // 3. REJECT ACTION
                Action::make('reject')
                    ->label('Tolak')
                    ->disabled(function () {
                        $user = Auth::user();

                        return $user->hasRole(['PLH', 'SUPER_ADMIN']);
                    })
                    ->icon('heroicon-m-x-mark')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->action(function (PenjadwalanAktivitas $record) {
                        $userOrgId = Auth::user()->id_organization;

                        $approval = $record->approvals()
                            ->where('unit_id', $userOrgId)
                            ->first();

                        if ($approval) {
                            $approval->update(['status' => 'rejected']);

                            Notification::make()
                                ->title('Undangan kegiatan berhasil di tolak')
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
