<?php

namespace App\Filament\Resources\Kelas\Pages;

use App\Filament\Resources\Kelas\KelasResource;
use App\Filament\Resources\Kelas\Schemas\KelasForm;
use App\Models\Jenjang;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class EditKelas extends EditRecord
{
    protected static string $resource = KelasResource::class;

    public function form(Schema $schema): Schema
    {
        return KelasForm::configureEdit($schema);
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        // isi repeater jamIstirahat dari relasi record
        $data['jamIstirahat'] = $this->record->jamIstirahat()
            ->get(['jam_mulai', 'jam_selesai'])
            ->map(fn($r) => [
                'jam_mulai' => $r->jam_mulai,
                'jam_selesai' => $r->jam_selesai,
            ])
            ->all();

        return $data;
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        return DB::transaction(function () use ($record, $data) {
            $jamIstirahatRows = $data['jamIstirahat'] ?? [];
            unset($data['jamIstirahat']);

            $namaKelas = Jenjang::find($data['id_jenjang']);
            $data['nama_kelas'] = $namaKelas->jenjang;

            // 1) Update field utama kelas
            $record->update($data);

            // 2) Normalisasi rows (buang yang kosong)
            $jamIstirahatRows = collect($jamIstirahatRows)
                ->filter(
                    fn($row) =>
                    is_array($row)
                        && (!empty($row['jam_mulai']) || !empty($row['jam_selesai']) || !empty($row['id']))
                )
                ->values();

            // 3) Ambil id yang masih dipertahankan dari form
            $keepIds = $jamIstirahatRows
                ->pluck('id')
                ->filter()
                ->map(fn($id) => (int) $id)
                ->values()
                ->all();

            // 4) Delete yang tidak ada lagi di form
            $record->jamIstirahat()
                ->when(
                    count($keepIds) > 0,
                    fn($q) => $q->whereNotIn('id', $keepIds),
                    fn($q) => $q // kalau form kosong, delete semua
                )
                ->delete();

            // 5) Upsert: update yang ada id, create yang baru
            foreach ($jamIstirahatRows as $row) {
                $payload = Arr::only($row, ['jam_mulai', 'jam_selesai']);

                if (!empty($row['id'])) {
                    // Update existing (pastikan milik record ini)
                    $record->jamIstirahat()
                        ->whereKey($row['id'])
                        ->update($payload);
                } else {
                    // Create new (foreign key id_kelas otomatis lewat relasi)
                    $record->jamIstirahat()->create($payload);
                }
            }

            return $record->refresh();
        });
    }

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            DeleteAction::make(),
        ];
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('view', ['record' => $this->record->id]);
    }
}
