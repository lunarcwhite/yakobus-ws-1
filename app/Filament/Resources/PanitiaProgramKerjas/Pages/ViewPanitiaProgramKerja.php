<?php

namespace App\Filament\Resources\PanitiaProgramKerjas\Pages;

use App\Filament\Resources\PanitiaProgramKerjas\PanitiaProgramKerjaResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Database\Eloquent\Model;
use App\Models\PanitiaProgramKerja;
use Filament\Actions\Action;

class ViewPanitiaProgramKerja extends ViewRecord
{
    protected static string $resource = PanitiaProgramKerjaResource::class;

    protected static ?string $title = 'Lihat Panitia Project';


    public function getRecord(): Model
    {
        $record = parent::getRecord();

        $idProgram = $record->id_program_kerja;

        // Attach custom query results to the record dynamically
        $panitiaProgramKerja = PanitiaProgramKerja::where('id_program_kerja', $idProgram)->get();

        $record->panitiaProgramKerja = $panitiaProgramKerja;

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
                    $currentUrl = url()->current();

                    // Logika: Jika URL sebelumnya sama dengan URL sekarang (misal setelah refresh/save)
                    // maka arahkan ke halaman Index resource tersebut sebagai fallback.
                    if ($previousUrl === $currentUrl || $previousUrl === route('filament.admin.auth.login')) {
                        return static::getResource()::getUrl('index');
                    }

                    return $previousUrl;
                }),
            EditAction::make(),
        ];
    }
}
