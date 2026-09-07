<?php

namespace App\Filament\Actions;

use App\Models\Employee;
use App\Models\ProgramKerja;
use App\Services\ProgramKerja\ReassignProgramKerjaPicService;
use Filament\Actions\Action;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Illuminate\Database\Eloquent\Model;

class ReassignPicProjectAction
{
    public static function make(?string $name = 'reassign_pic_project'): Action
    {
        return Action::make($name)
            ->label('Ganti PIC Project')
            ->icon('heroicon-o-user-plus')
            ->color('warning')
            ->button()
            ->modalHeading('Ganti PIC Project dari PIC Event')
            ->modalDescription('Pilih salah satu PIC Event dari kegiatan program kerja ini untuk dijadikan PIC Project pengganti.')
            ->modalSubmitActionLabel('Simpan & Jadikan PIC Project')
            ->modalWidth('md')
            ->visible(function (Model $record): bool {
                if (! ($record instanceof ProgramKerja)) {
                    return false;
                }

                return ReassignProgramKerjaPicService::canReassign($record);
            })
            ->schema([
                Placeholder::make('current_pic')
                    ->label('PIC Project Saat Ini')
                    ->content(fn(ProgramKerja $record) => ReassignProgramKerjaPicService::getCurrentPicInfo($record)),

                Select::make('new_employee_id')
                    ->label('Pilih PIC Project Baru (dari PIC Event)')
                    ->placeholder('Pilih salah satu PIC Event aktif...')
                    ->options(fn(ProgramKerja $record) => ReassignProgramKerjaPicService::getAvailablePicEventOptions($record))
                    ->searchable()
                    ->required()
                    ->helperText('Hanya menampilkan PIC Event aktif yang terdaftar pada kegiatan di dalam project ini.'),

                Textarea::make('catatan')
                    ->label('Catatan / Alasan Pengalihan (Opsional)')
                    ->placeholder('Misal: PIC Project sebelumnya telah keluar dari yayasan')
                    ->rows(3),
            ])
            ->action(function (ProgramKerja $record, array $data, $livewire): void {
                $service = app(ReassignProgramKerjaPicService::class);
                $newEmployeeId = (int) $data['new_employee_id'];
                $catatan = $data['catatan'] ?? null;

                $newEmployee = Employee::find($newEmployeeId);
                $newEmployeeName = $newEmployee?->nama ?? 'Pegawai';

                $service->reassign($record, $newEmployeeId, $catatan);

                Notification::make()
                    ->title('Berhasil!')
                    ->body("PIC Project berhasil dialihkan ke {$newEmployeeName}.")
                    ->success()
                    ->send();

                if (method_exists($livewire, 'record') && $livewire->record) {
                    $livewire->record->refresh();
                }
            });
    }
}
