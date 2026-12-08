<?php

namespace App\Filament\Actions;

use App\Models\ProgramKerja;
use App\Services\Event\PengajuanEventTambahanService;
use Filament\Actions\Action;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Illuminate\Support\Facades\DB;

class EventTambahanAction
{
    public static function withValidationNotice(\Closure $callback): mixed
    {
        try {
            return $callback();
        } catch (\Illuminate\Validation\ValidationException $exception) {
            Notification::make()->danger()->title('Pengajuan belum dapat diproses')
                ->body(implode(' ', \Illuminate\Support\Arr::flatten($exception->errors())))->send();
            throw new \Filament\Support\Exceptions\Halt;
        }
    }

    public static function fields(): array
    {
        return [
            Hidden::make('version'),
            Section::make('Pengajuan event tambahan')->description('Project dan unit mengikuti halaman asal. Persetujuan penambahan belum merupakan persetujuan proposal.')->schema([
                Textarea::make('data_event.alasan')->label('Alasan penambahan')->required()->maxLength(10000),
            ]),
            Section::make('Tanggal pelaksanaan event')->statePath('data_event')
                ->schema(\App\Filament\Components\Schema\EventDesignFields::make(relationships: false)),
            Section::make('Budget')->description('Gunakan kategori, item dan budget line seperti pada budget Program Kerja. Jika event tidak membutuhkan biaya, biarkan daftar kategori kosong.')->schema([
                \App\Filament\Components\Schema\ProjectBudgetCategoryFields::make(relationalUnits: false)->defaultItems(0),
                \Filament\Infolists\Components\TextEntry::make('total_pengajuan')->label('Total pengajuan')
                    ->state(fn (Get $get) => \App\Utils\Budget\BudgetCalculation::calculateEvent($get()))->formatStateUsing(fn ($state) => \App\Utils\Formater\FormatAngkaJadiMataUang::rupiah($state)),
            ]),
            Section::make('Tinjau dan ajukan')->description('Periksa kembali nama, alasan, jadwal, peserta dan budget di atas. Simpan Draf untuk melanjutkan nanti, atau Ajukan ke Kepala Unit untuk mengunci rincian dan memulai pemeriksaan. Tanpa budget: biarkan daftar kategori kosong.')->schema([
                \Filament\Infolists\Components\TextEntry::make('ringkasan_event')->label('Ringkasan pengajuan')
                    ->state(fn (Get $get) => [
                        'Event: '.($get('data_event.nama_kegiatan') ?? 'Belum diisi'),
                        'Alasan: '.($get('data_event.alasan') ?? 'Belum diisi'),
                        'Total rincian (Rp): '.\App\Utils\Formater\FilamentNumberFormatter::formatDecimal(\App\Utils\Budget\BudgetCalculation::calculateEvent($get()), decimalSeparator: ',', thousandsSeparator: '.'),
                    ])->listWithLineBreaks(),
            ]),
        ];
    }

    /** Historical approval snapshots retain their decimal totals independently of the form layout. */
    public static function previewTotal(array $rows): string
    {
        $sum = \Brick\Math\BigDecimal::zero();
        foreach ($rows as $row) {
            foreach (['q1_kuantitas', 'q2_frekuensi', 'q3_volume', 'harga_satuan'] as $key) {
                if (! isset($row[$key]) || ! is_numeric($row[$key])) {
                    return 'Lengkapi rincian untuk menghitung total';
                }
            }
            $sum = $sum->plus(\Brick\Math\BigDecimal::of($row['harga_satuan'])->multipliedBy($row['q1_kuantitas'])->multipliedBy($row['q2_frekuensi'])->multipliedBy($row['q3_volume']));
        }

        return \App\Utils\Formater\FilamentNumberFormatter::formatDecimal(
            $sum->toFloat(),
            decimalSeparator: ',',
            thousandsSeparator: '.',
        );
    }

    public static function make(bool $edit = false): Action
    {
        if (! $edit) {
            return Action::make('ajukanEventTambahan')
                ->label('Ajukan Event Tambahan')
                ->visible(fn (ProgramKerja $record) => auth()->user() !== null && app(PengajuanEventTambahanService::class)->canSubmit(auth()->user(), $record))
                ->url(fn (ProgramKerja $record) => \App\Filament\Resources\ProgramKerjas\ProgramKerjaResource::getUrl('ajukan-event-tambahan', ['record' => $record]));
        }

        return Action::make($edit ? 'revisiEventTambahan' : 'ajukanEventTambahan')
            ->label($edit ? 'Ubah / Ajukan' : 'Ajukan Event Tambahan')
            ->color('warning')
            ->modalDescription(function ($record) {
                $project = $record instanceof ProgramKerja ? $record : $record->programKerja;

                return 'Project: '.$project?->nama_program_kerja.' · Unit: '.$project?->organization?->nama_organization.' · Pengaju: '.auth()->user()?->name;
            })
            ->modalWidth('7xl')->schema(self::fields())
            ->visible(function ($record) use ($edit) {
                $actor = auth()->user();

                return $actor !== null && ($edit
                    ? app(PengajuanEventTambahanService::class)->canEdit($actor, $record)
                    : app(PengajuanEventTambahanService::class)->canSubmit($actor, $record));
            })
            ->fillForm(fn ($record) => $edit ? \App\Filament\Components\Schema\EventTambahanBudgetFormData::fromInput(app(PengajuanEventTambahanService::class)->input($record)) + ['version' => $record->version] : [])
            ->modalSubmitActionLabel('Simpan Draf')
            ->modalSubmitAction(fn (Action $action) => $action->color('warning'))
            ->extraModalFooterActions(fn (Action $action) => [$action->makeModalSubmitAction('ajukan', arguments: ['submit' => true])->label('Ajukan ke Kepala Unit')->color('success')])
            ->action(function (array $data, array $arguments, $record) use ($edit) {
                $actor = auth()->user();
                abort_unless($actor, 403);
                $data = \App\Filament\Components\Schema\EventTambahanBudgetFormData::toInput($data);
                $saved = DB::transaction(function () use ($data, $arguments, $record, $edit, $actor) {
                    $service = app(PengajuanEventTambahanService::class);
                    $saved = $service->saveDraft($actor, $edit ? $record->id_program_kerja : $record->id, $data, $edit ? $record->id : null, isset($data['version']) ? (int) $data['version'] : null);
                    if ($arguments['submit'] ?? false) {
                        $service->submit($actor, $saved->id);
                    }

                    return $saved;
                });
                Notification::make()->success()->title('Pengajuan event tambahan tersimpan')->send();

                return redirect(\App\Filament\Resources\PengajuanEventTambahans\PengajuanEventTambahanResource::getUrl('view', ['record' => $saved]));
            });
    }
}
