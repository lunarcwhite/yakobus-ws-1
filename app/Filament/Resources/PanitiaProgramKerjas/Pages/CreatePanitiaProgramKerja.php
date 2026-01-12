<?php

namespace App\Filament\Resources\PanitiaProgramKerjas\Pages;

use App\Models\PanitiaProgramKerja;
use Filament\Actions\Action;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Eloquent\Model;
use Filament\Resources\Pages\CreateRecord;
use App\Filament\Resources\PanitiaProgramKerjas\PanitiaProgramKerjaResource;

class CreatePanitiaProgramKerja extends CreateRecord
{
    protected static string $resource = PanitiaProgramKerjaResource::class;

    protected static ?string $title = 'Buat Panitia Project';

    protected ?int $programKerjaId = null;

    protected function handleRecordCreation(array $data): Model
    {
        $this->programKerjaId = $data['id_program_kerja'];

        return DB::transaction(function () use ($data) {
            $lastPanitia = new PanitiaProgramKerja();

            foreach ($data['panitiaProgramKerja'] ?? [] as $item) {
                // 1. Simpan Parent: Panitia
                $panitia = PanitiaProgramKerja::create([
                    'id_program_kerja' => $this->programKerjaId,
                    'id_peran_panitia' => $item['id_peran_panitia'] ?? null,
                ]);

                // 2. Simpan Child: Aktor
                if (!empty($item['aktorPanitiaProgramKerja'])) {
                    $panitia->aktorPanitiaProgramKerja()->createMany(
                        array_map(fn($aktor) => [
                            'id_employee' => $aktor['id_employee'] ?? null,
                        ], $item['aktorPanitiaProgramKerja'])
                    );
                }

                // 3. Simpan Child: Tugas
                if (!empty($item['tugasPanitiaProgramKerja'])) {
                    $panitia->tugasPanitiaProgramKerja()->createMany(
                        array_map(fn($tugas) => [
                            'tugas' => $tugas['tugas'] ?? null,
                            'tools' => $tugas['tools'] ?? null,
                        ], $item['tugasPanitiaProgramKerja'])
                    );
                }

                $lastPanitia = $panitia;
            }

            // Filament mewajibkan mengembalikan instance Model
            return $lastPanitia;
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
