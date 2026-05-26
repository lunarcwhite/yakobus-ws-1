<?php

namespace App\Filament\Resources\LinimasaProgramKerjas\Pages;

use App\Filament\Resources\LinimasaProgramKerjas\LinimasaProgramKerjaResource;
use App\Filament\Widgets\ProgramKerja\FaseProgramKerjaGantt;
use App\Models\FaseProgramKerja;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Database\Eloquent\Model;

class ViewLinimasaProgramKerja extends ViewRecord
{
    protected static string $resource = LinimasaProgramKerjaResource::class;

    protected static ?string $title = 'Lihat Linimasa Project';


    public function getRecord(): Model
    {
        $record = parent::getRecord();

        $idProgram = $record->aktivitasKunci->faseProgramKerja->programKerja->id;

        // Attach custom query results to the record dynamically
        $faseProgramKerja = FaseProgramKerja::where('id_program_kerja', $idProgram)->get();
        // dd($faseProgramKerja);

        $record->faseProgramKerja = $faseProgramKerja;
        // dd($record);
        return $record;
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('back')
                ->label('Kembali')
                ->color('gray')
                ->icon('heroicon-m-arrow-left')
                ->url(function () {
                    $previousUrl = url()->previous();

                    if ($previousUrl === url()->current() || $previousUrl === route('filament.admin.auth.login')) {
                        return static::getResource()::getUrl('index');
                    }

                    return $previousUrl;
                }),
            EditAction::make(),
        ];
    }

    protected function getFooterWidgets(): array
    {
        return [
            FaseProgramKerjaGantt::class,
        ];
    }
}
