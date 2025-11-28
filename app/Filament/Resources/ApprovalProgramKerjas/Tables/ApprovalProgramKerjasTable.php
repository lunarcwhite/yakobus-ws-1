<?php

namespace App\Filament\Resources\ApprovalProgramKerjas\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Table;
use App\Models\ProgramKerja;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;

class ApprovalProgramKerjasTable
{
    public static function configure(Table $table): Table
    {
        $user = auth()->user();
        return $table
            ->query(
                ProgramKerja::query()->where('status_approval', 3)->orWhere('status_approval', 2)
                    ->when(
                        $user && optional($user->organization)->nama_organization != 'SUPER_ADMIN' && optional($user->organization)->nama_organization != 'PLH',
                        fn ($query) => $query->where('id_organization', $user->id_organization)
                    )
                    ->withSum('anggaranProgramKerja', 'total')
            )
            ->columns([
                TextColumn::make('kode_program_kerja')->label('Kode Program Kerja')->searchable(),
                TextColumn::make('nama_program_kerja')->label('Nama Program Kerja')->searchable(),
                TextColumn::make('bidang.nama_bidang')->searchable()->sortable(),
                TextColumn::make('tanggal_mulai_rentang_program')->label('Tanggal Mulai Rentang Program')->date()->sortable(),
                TextColumn::make('tanggal_selesai_rentang_program')->label('Tanggal Selesai Rentang Program')->date()->sortable(),
                TextColumn::make('anggaran_program_kerja_sum_total')
                    ->default(0)
                    ->label('Jumlah Total Anggaran')
                    ->money('IDR', true) // optional formatting
                    ->sortable(),
                TextColumn::make('status_approval')
                    ->label('Status Program')
                    ->sortable()
                    ->formatStateUsing(fn ($state) => match ($state) {
                        0 => 'Pending',
                        1 => 'Approved',
                        2 => 'Butuh Revisi',
                        3 => 'Diajukan',
                        default => '-',
                    }),
                TextColumn::make('status_phase')
                    ->label('Status Approval'),
                TextColumn::make('created_at')->dateTime()->sortable()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')->dateTime()->sortable()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                ViewAction::make()
                    ->url(
                        fn($record) => route('filament.admin.resources.program-kerjas.view', [
                            'record' => ProgramKerja::where('id', $record->id)->value('id'),
                        ]),
                    ),
                Action::make('approveProgram')
                    ->label('Approve')
                    ->icon('heroicon-o-paper-airplane')
                    ->color('info')
                    ->visible(fn ($record) => $record->approval == 0)  // muncul hanya jika status_approval = 0
                    ->requiresConfirmation() // tampilkan modal konfirmasi
                    ->modalHeading('Approve Program?') // judul modal
                    ->modalSubheading('Yakin ingin approve program ini?')
                    ->action(function ($record) {
                        $user = auth()->user();
                        $approved = '';
                        $statusApproval = 3;
                        if($user->name == 'PLH'){
                            $approved = 'Approved PLH';
                            $statusApproval = 1;
                        }else{
                            $approved = 'Approved KU';
                        }
                        $record->update([
                            'status_changed_by' => $user->name,
                            'status_phase' => $approved,
                            'status_approval' => $statusApproval
                        ]); // ubah ke 3
                        
                        Notification::make()
                            ->title('Program berhasil diapprove')
                            ->success()
                            ->send();
                    }),
                ]);
            // ->toolbarActions([
            //     BulkActionGroup::make([
            //         DeleteBulkAction::make(),
            //     ]),
            // ]);
    }
}
