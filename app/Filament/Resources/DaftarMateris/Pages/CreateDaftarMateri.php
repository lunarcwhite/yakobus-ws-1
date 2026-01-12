<?php

namespace App\Filament\Resources\DaftarMateris\Pages;

use App\Models\DaftarMateri;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Eloquent\Model;
use Filament\Resources\Pages\CreateRecord;
use App\Filament\Resources\DaftarMateris\DaftarMateriResource;
use Filament\Actions\Action;

class CreateDaftarMateri extends CreateRecord
{
    protected static string $resource = DaftarMateriResource::class;

    protected ?int $programKerjaId = null;

    protected function handleRecordCreation(array $data): Model
    {
        $this->programKerjaId = $data['id_program_kerja'] ?? null;

        return DB::transaction(function () use ($data) {
            $lastCreated = null;

            foreach ($data['outputKunci'] ?? [] as $item) {
                $idOutputOutcome = $item['id_output_outcome'] ?? null;
                $daftarMateri = $item['daftarMateri'] ?? [];

                if (!empty($daftarMateri)) {
                    // Mapping data untuk insert massal
                    $payload = array_map(fn($value) => [
                        'id_program_kerja'  => $this->programKerjaId,
                        'id_output_outcome' => $idOutputOutcome,
                        'materi'            => $value['materi'] ?? null,
                        'tujuan'            => $value['tujuan'] ?? null,
                        'keterangan'        => $value['keterangan'] ?? null,
                        'created_at'        => now(),
                        'updated_at'        => now(),
                    ], $daftarMateri);

                    // Menggunakan insert/createMany untuk efisiensi
                    DaftarMateri::insert($payload);

                    // Ambil satu instance untuk dikembalikan ke Filament
                    $lastCreated = DaftarMateri::latest()->first();
                }
            }

            // Return Model instance
            return $lastCreated ?? new DaftarMateri();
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
