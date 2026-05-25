<?php

namespace App\Filament\Resources\Kelas\Pages;

use App\Filament\Resources\Kelas\KelasResource;
use App\Filament\Resources\Kelas\Schemas\KelasForm;
use App\Models\Jenjang;
use App\Utils\Penjadwalan\JamPelajaranDaysAndWeekCalc;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Model;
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
        $record = $this->record;
        $record->load(['penjadwalanKelas.jamIstirahat', 'penjadwalanKelas.jamPelajaran']);

        $data['jamPembelajaran'] = $this->transformSchedulesForForm($record->penjadwalanKelas, $record->durasi_per_jp);

        return $data;
    }

    /**
     * Transforms the Database Collection into the Form Repeater Array
     */
    private function transformSchedulesForForm($schedules, $durasiPerJp): array
    {

        $calculator = app(JamPelajaranDaysAndWeekCalc::class);

        return $schedules->map(function ($schedule) use ($calculator, $durasiPerJp) {

            // Calculate stats (Duration & JP) for this specific schedule
            $stats = $calculator->calculateDailyStats(
                $schedule->jam_efektif_mulai_pembelajaran,
                $schedule->jam_efektif_selesai_pembelajaran,
                $schedule->jamIstirahat,
                $durasiPerJp
            );

            return [
                'id' => $schedule->id, // Important for updating existing rows
                'nama_hari' => $schedule->nama_hari,
                'jam_mulai_sekolah' => $schedule->jam_mulai_sekolah,
                'jam_selesai_sekolah' => $schedule->jam_selesai_sekolah,
                'jam_efektif_mulai_pembelajaran' => $schedule->jam_efektif_mulai_pembelajaran,
                'jam_efektif_selesai_pembelajaran' => $schedule->jam_efektif_selesai_pembelajaran,

                // Inject the calculated values
                'total_durasi' => $stats['total_durasi'],
                'temp_total_jp' => $stats['daily_jp'],

                // Map nested breaks
                'jamIstirahat' => $schedule->jamIstirahat->map(function ($break) {
                    return [
                        'id' => $break->id,
                        'jam_mulai' => $break->jam_mulai,
                        'jam_selesai' => $break->jam_selesai,
                    ];
                })->toArray(),

                'jamPelajaran' => $schedule->jamPelajaran->map(function ($jp) {
                    return [
                        'id' => $jp->id,
                        'jam_mulai' => $jp->jam_mulai,
                        'jam_selesai' => $jp->jam_selesai,
                    ];
                })->toArray(),
            ];
        })->toArray();
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {

        $calculator = app(JamPelajaranDaysAndWeekCalc::class);

        return DB::transaction(function () use ($calculator, $record, $data) {

            $durasiPerJp = (float) ($data['durasi_per_jp'] ?? 0);
            $calculatedWeeklyJp = $calculator->calculateWeeklyJp($data['jamPembelajaran'] ?? [], $durasiPerJp);

            $jenjang = Jenjang::find($data['id_jenjang']);
            $nama_kelas = $jenjang ? $jenjang->jenjang : $record->nama_kelas;

            $record->update([
                'id_jenjang' => $data['id_jenjang'],
                'nama_kelas' => $nama_kelas,
                'jumlah_jp_per_minggu' => $calculatedWeeklyJp,
                'durasi_per_jp' => $durasiPerJp,
                'jumlah_peserta_didik' => $data['jumlah_peserta_didik'],
            ]);

            // 2. Sync Schedules (With Duplicate Protection)
            $this->syncSchedules($record, $data['jamPembelajaran'] ?? []);

            return $record;
        });
    }

    private function syncSchedules(Model $record, array $submittedSchedules): void
    {
        // 1. Extract valid IDs for deletion logic
        // We use array_unique because duplicate IDs (from cloning) shouldn't break the query
        $submittedScheduleIds = collect($submittedSchedules)
            ->pluck('id')
            ->filter()
            ->unique()
            ->toArray();

        // 2. Delete removed schedules
        $record->penjadwalanKelas()->whereNotIn('id', $submittedScheduleIds)->delete();

        // 3. Create or Update (With Duplicate ID Detection)
        $processedIds = [];

        foreach ($submittedSchedules as $scheduleData) {
            $id = $scheduleData['id'] ?? null;

            // Check if we have already processed this ID in this loop.
            // If yes, it means this is a "Cloned" item sharing the same ID.
            // We force ID to null so it creates a NEW record.
            if ($id && in_array($id, $processedIds)) {
                $id = null;
            }

            // Track the ID if it's not null
            if ($id) {
                $processedIds[] = $id;
            }

            $penjadwalan = $record->penjadwalanKelas()->updateOrCreate(
                ['id' => $id], // If null, it creates. If ID exists, it updates.
                [
                    'nama_hari' => $scheduleData['nama_hari'],
                    'jam_mulai_sekolah' => $scheduleData['jam_mulai_sekolah'],
                    'jam_selesai_sekolah' => $scheduleData['jam_selesai_sekolah'],
                    'jam_efektif_mulai_pembelajaran' => $scheduleData['jam_efektif_mulai_pembelajaran'],
                    'jam_efektif_selesai_pembelajaran' => $scheduleData['jam_efektif_selesai_pembelajaran'],
                ]
            );

            // Sync Nested Breaks (Recursively apply the same fix)
            $this->syncBreaks($penjadwalan, $scheduleData['jamIstirahat'] ?? []);

            $this->syncPelajaran($penjadwalan, $scheduleData['jamPelajaran'] ?? []);
        }
    }

    private function syncBreaks(Model $penjadwalan, array $submittedBreaks): void
    {
        $submittedBreakIds = collect($submittedBreaks)
            ->pluck('id')
            ->filter()
            ->unique()
            ->toArray();

        // Delete removed breaks
        $penjadwalan->jamIstirahat()->whereNotIn('id', $submittedBreakIds)->delete();

        // Sync Breaks with Duplicate Protection
        $processedIds = [];

        foreach ($submittedBreaks as $breakData) {
            $id = $breakData['id'] ?? null;

            // BUG FIX: If ID was already processed in this loop (cloned break), treat as new.
            if ($id && in_array($id, $processedIds)) {
                $id = null;
            }

            if ($id) {
                $processedIds[] = $id;
            }

            $penjadwalan->jamIstirahat()->updateOrCreate(
                ['id' => $id],
                [
                    'jam_mulai' => $breakData['jam_mulai'],
                    'jam_selesai' => $breakData['jam_selesai'],
                ]
            );
        }
    }

    private function syncPelajaran(Model $penjadwalan, array $submittedPelajaran): void
    {
        $submittedJpIds = collect($submittedPelajaran)
            ->pluck('id')
            ->filter()
            ->unique()
            ->toArray();

        // Delete removed lessons
        $penjadwalan->jamPelajaran()->whereNotIn('id', $submittedJpIds)->delete();

        // Sync Lessons with Duplicate Protection
        $processedIds = [];

        foreach ($submittedPelajaran as $jpData) {
            $id = $jpData['id'] ?? null;

            if ($id && in_array($id, $processedIds)) {
                $id = null;
            }

            if ($id) {
                $processedIds[] = $id;
            }

            $penjadwalan->jamPelajaran()->updateOrCreate(
                ['id' => $id],
                [
                    'jam_mulai' => $jpData['jam_mulai'],
                    'jam_selesai' => $jpData['jam_selesai'],
                ]
            );
        }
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
