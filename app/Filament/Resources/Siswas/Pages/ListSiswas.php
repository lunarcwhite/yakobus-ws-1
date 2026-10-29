<?php

namespace App\Filament\Resources\Siswas\Pages;

use App\Filament\Actions\PageHeaderActionGroup;

use App\Filament\Resources\Siswas\SiswaResource;
use App\Imports\SiswaImport;
use EightyNine\ExcelImport\ExcelImportAction;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Support\Facades\DB;

class ListSiswas extends ListRecords
{
    protected static string $resource = SiswaResource::class;

    protected function getHeaderActions(): array
    {
        return [
            PageHeaderActionGroup::make('Kelola Data Siswa', [
                ExcelImportAction::make()
                    ->use(SiswaImport::class)
                    ->label('Import data siswa')
                    ->modelLabel('')
                    ->modalDescription('Import data ke database dari file Excel.')
                    ->color('success')
                    ->visible(fn() => auth()->user()->hasRole('SUPER_ADMIN')),
                \Filament\Actions\Action::make('syncBranchKelas')
                    ->label('Sync Branch Kelas')
                    ->icon('heroicon-o-arrow-path')
                    ->color('warning')
                    ->requiresConfirmation()
                    ->action(function () {
                        $branchKelases = \App\Models\BranchKelas::all();
                        $syncedCount = 0;
 
                        DB::transaction(function () use ($branchKelases, &$syncedCount) {
                            foreach ($branchKelases as $branchKelas) {
                                // Update all students whose class name matches this branch name
                                // Set id_branch_kelas and id_employee from BranchKelas
                                $updatedCount = \App\Models\Siswa::where('nama_rombongan_belajar', $branchKelas->nama_branch)
                                    ->where(function ($query) use ($branchKelas) {
                                        $query->whereNull('id_branch_kelas')
                                            ->orWhere('id_branch_kelas', '!=', $branchKelas->id)
                                            ->orWhere('id_employee', '!=', $branchKelas->id_employee)
                                            ->orWhereNull('id_employee');
                                    })
                                    ->update([
                                        'id_branch_kelas' => $branchKelas->id,
                                        'id_employee' => $branchKelas->id_employee,
                                    ]);
 
                                $syncedCount += $updatedCount;
                            }
                        });

                        \Filament\Notifications\Notification::make()
                            ->title('Sync Berhasil')
                            ->body("Berhasil menyinkronkan {$syncedCount} data siswa dengan Branch Kelas.")
                            ->success()
                            ->send();
                    }),
            ]),
            CreateAction::make(),
        ];
    }
}
