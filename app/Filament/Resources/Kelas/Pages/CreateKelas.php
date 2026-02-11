<?php

namespace App\Filament\Resources\Kelas\Pages;

use App\Filament\Resources\Kelas\KelasResource;
use App\Filament\Resources\Kelas\Schemas\KelasForm;
use App\Models\Jenjang;
use App\Traits\HandlesDraftAction;
use Filament\Resources\Pages\CreateRecord;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class CreateKelas extends CreateRecord
{
    use HandlesDraftAction;
    protected static string $resource = KelasResource::class;


    public function form(Schema $schema): Schema
    {
        return KelasForm::configureCreate($schema);
    }
    protected function handleRecordCreation(array $data): Model
    {
        $id_organization = Auth::user()->id_organization;
        return DB::transaction(function () use ($data, $id_organization) {
            $items = $data['Kelas'] ?? [];

            if (!is_array($items) || count($items) === 0) {
                throw new \InvalidArgumentException('Payload "Kelas" tidak valid atau kosong.');
            }

            $firstRecord = null;

            foreach ($items as $item) {
                if (!is_array($item)) continue;

                $jamIstirahatRows = $item['jamIstirahat'] ?? [];
                unset($item['jamIstirahat']);

                $item['id_organization'] = $id_organization;
                $namaKelas = Jenjang::find($item['id_jenjang']);
                $item['nama_kelas'] = $namaKelas->jenjang;

                $record = $this->getModel()::create($item);

                if (is_array($jamIstirahatRows) && count($jamIstirahatRows) > 0) {
                    $record->jamIstirahat()->createMany(
                        collect($jamIstirahatRows)
                            ->filter(fn($row) => is_array($row) && !empty($row['jam_mulai']) && !empty($row['jam_selesai']))
                            ->values()
                            ->all()
                    );
                }

                $firstRecord ??= $record;
            }

            return $firstRecord ?? throw new \RuntimeException('Tidak ada record Kelas yang berhasil dibuat.');
        });
    }
    protected function getCreatedNotificationTitle(): ?string
    {
        $count = is_array($this->data['Kelas'] ?? null) ? count($this->data['Kelas']) : 1;
        return "Berhasil menambahkan {$count} kelas";
    }


    protected function getRedirectUrl(): string
    {
        return KelasResource::getUrl('index');
    }
}
