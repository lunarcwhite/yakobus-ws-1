<?php

namespace App\Filament\Resources\ProgramKerjas\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Actions\Action;
use Filament\Notifications\Notification;

class ProgramKerjasTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(function ($query) {
                // Only show records belonging to the user's organization
                $user = auth()->user();
                if ($user && $user->organization?->nama_organization != 'SUPER_ADMIN' && $user->organization?->nama_organization != 'PLH') {
                    $query->where('id_organization', $user->id_organization);
                }
            })
            ->columns([
                TextColumn::make('kode_program_kerja')->label('Kode Program Kerja')->searchable(),
                TextColumn::make('nama_program_kerja')->label('Nama Program Kerja')->searchable(),
                TextColumn::make('tahunPelajaran.tahun_pelajaran')->label('Tahun Pelajaran')->searchable()->sortable(),
                TextColumn::make('bidang.nama_bidang')->searchable()->sortable(),
                TextColumn::make('organization.nama_organization')->label('Unit')->searchable()->sortable(),
                TextColumn::make('kriteria_sasaran_peserta')->label('Kriteria Sasaran Peserta')->searchable(),
                TextColumn::make('tanggal_mulai_rentang_program')->label('Tanggal Mulai Rentang Program')->date()->sortable(),
                TextColumn::make('tanggal_selesai_rentang_program')->label('Tanggal Selesai Rentang Program')->date()->sortable(),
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
                ViewAction::make(), 
                EditAction::make()->visible(fn($record) => ($record->approvalProposal == null ? true : $record->approvalProposal->first()->status_proposal == 0) ? true : false),
                Action::make('ajukanProgram')
                    ->label('Ajukan Program')
                    ->icon('heroicon-o-paper-airplane')
                    ->color('info')
                    ->visible(fn ($record) => $record->status_approval == 0 || $record->status_approval == 2)  // muncul hanya jika status_approval = 0
                    ->requiresConfirmation() // tampilkan modal konfirmasi
                    ->modalHeading('Ajukan Program?') // judul modal
                    ->modalSubheading('Yakin ingin mengajukan program ini untuk mendapatkan persetujuan?')
                    ->action(function ($record) {
                        $record->update([
                            'status_approval' => 3,
                            'status_changed_by' =>  auth()->user()->name,
                            'status_phase' => 'Diajukan'
                        ]); // ubah ke 3
                        
                        Notification::make()
                            ->title('Program berhasil diajukan')
                            ->success()
                            ->send();
                    }),
            ])
            ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])])
            ->defaultSort('nama_program_kerja', 'asc');
    }
}
