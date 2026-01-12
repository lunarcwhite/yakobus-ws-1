<?php

namespace App\Filament\Resources\LinimasaProgramKerjas\Pages;

use Filament\Actions\Action;
use Illuminate\Support\Facades\DB;
use App\Models\LinimasaProgramKerja;
use Illuminate\Database\Eloquent\Model;
use Filament\Resources\Pages\CreateRecord;
use App\Filament\Resources\LinimasaProgramKerjas\LinimasaProgramKerjaResource;

class CreateLinimasaProgramKerja extends CreateRecord
{
    protected static string $resource = LinimasaProgramKerjaResource::class;

    protected static ?string $title = 'Buat Linimasa Project';

    protected ?int $programKerjaId = null;

    protected function handleRecordCreation(array $data): Model
    {
        $this->programKerjaId = $data['id_program_kerja'] ?? null;

        return DB::transaction(function () use ($data) {
            $lastCreated = null;

            foreach ($data['linimasaProgramKerja'] ?? [] as $group) {
                $idAktivitasKunci = $group['id_aktivitas_kunci'] ?? null;

                foreach ($group['daftarKegiatan'] ?? [] as $kegiatan) {
                    // Menggabungkan id_aktivitas_kunci ke dalam data kegiatan
                    $kegiatanData = array_merge($kegiatan, [
                        'id_aktivitas_kunci' => $idAktivitasKunci
                    ]);

                    $lastCreated = LinimasaProgramKerja::create($kegiatanData);
                }
            }

            // Jika data kosong, kembalikan instance baru.
            return $lastCreated ?? new LinimasaProgramKerja();
        });
    }

    protected function getRedirectUrl(): string
    {
        if ($this->programKerjaId) {
            return route('filament.admin.resources.perencanaan-program-kerjas.view', [
                'record' => $this->programKerjaId
            ]);
        }

        return $this->getResource()::getUrl('index');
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
        ];
    }
}
