<?php

namespace App\Filament\Actions;

use App\Models\Employee;
use App\Models\ItemAnggaran;
use App\Models\Jenjang;
use App\Models\ProgramKerja;
use App\Models\SatuanFrekuensi;
use App\Models\SatuanKuantitas;
use App\Models\SatuanPeserta;
use App\Models\SatuanVolume;
use App\Models\StatusWarnaKegiatan;
use App\Models\SumberDana;
use App\Services\Event\PengajuanEventTambahanService;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Forms\Components\Toggle;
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
            Section::make('Informasi event tambahan')->description('Project dan unit mengikuti halaman asal. Pengaju dicatat dari akun Anda. Persetujuan penambahan belum merupakan persetujuan proposal.')->schema([
                TextInput::make('data_event.nama_kegiatan')->label('Nama event')->required()->maxLength(255),
                Textarea::make('data_event.alasan')->label('Alasan penambahan')->required()->maxLength(10000),
                DatePicker::make('data_event.tanggal_mulai_kegiatan')->label('Tanggal mulai')->required(),
                DatePicker::make('data_event.tanggal_selesai_kegiatan')->label('Tanggal selesai')->required(),
                TimePicker::make('data_event.jam_mulai')->label('Jam mulai')->seconds(false)->required(),
                TimePicker::make('data_event.jam_selesai')->label('Jam selesai')->seconds(false)->required(),
                Select::make('data_event.frekuensi')->label('Frekuensi')->options(collect(\App\Enums\StatusFrekuensi::cases())->mapWithKeys(fn ($case) => [$case->value => $case->getLabel()])->all())->required()->live(),
                Select::make('data_event.hari1')->label('Hari pertama')->options(\App\Enums\Hari::getOptions())->visible(fn (Get $get) => (string) $get('data_event.frekuensi') === '4'),
                Select::make('data_event.hari2')->label('Hari kedua')->options(\App\Enums\Hari::getOptions())->visible(fn (Get $get) => (string) $get('data_event.frekuensi') === '4'),
                Toggle::make('data_event.pelaksanaan_termasuk_hari_weekend')->label('Termasuk akhir pekan')->default(false),
                TextInput::make('data_event.lokasi_kegiatan')->label('Lokasi')->required()->maxLength(255),
                Select::make('data_event.id_employee')->label('PIC event')->options(fn () => Employee::query()->pluck('nama', 'id'))->searchable()->required(),
                Select::make('data_event.id_status_warna_kegiatan')->label('Klasifikasi kalender')->options(fn () => StatusWarnaKegiatan::query()->pluck('status', 'id'))->required(),
                Repeater::make('data_event.peserta')->label('Target peserta (bila diketahui)')->defaultItems(0)->schema([
                    Select::make('id_jenjang')->label('Jenjang')->options(fn () => Jenjang::query()->pluck('jenjang', 'id')),
                    Select::make('id_satuan_peserta')->label('Kelompok peserta')->options(fn () => SatuanPeserta::query()->pluck('satuan_peserta', 'id'))->required(),
                    TextInput::make('jumlah_peserta')->label('Jumlah (bila diketahui)')->integer()->minValue(0),
                ])->columnSpanFull(),
            ])->columns(2),
            Section::make('Anggaran')->schema([
                Select::make('tanpa_anggaran')->label('Kebutuhan anggaran')->options([0 => 'Ada anggaran', 1 => 'Tanpa anggaran'])
                    ->formatStateUsing(fn ($state) => $state === null ? null : ($state ? '1' : '0'))->required()->live(),
                Repeater::make('anggaran')->label('Rincian anggaran')->defaultItems(0)->live()->schema([
                    Select::make('id_item_anggaran')->label('Kategori / Item anggaran')->options(fn () => ItemAnggaran::with('kategoriItemAnggaran')->get()->mapWithKeys(fn ($item) => [$item->id => ($item->kategoriItemAnggaran?->nama_kategori_item_anggaran ?? '').' / '.$item->nama_item_anggaran]))->searchable()->required(),
                    Textarea::make('keterangan')->label('Keterangan'),
                    TextInput::make('q1_kuantitas')->label('Kuantitas')->integer()->minValue(1)->required(),
                    Select::make('id_satuan_kuantitas')->label('Satuan kuantitas')->options(fn () => SatuanKuantitas::query()->pluck('satuan_kuantitas', 'id'))->required(),
                    TextInput::make('q2_frekuensi')->label('Frekuensi')->integer()->minValue(1)->required(),
                    Select::make('id_satuan_frekuensi')->label('Satuan frekuensi')->options(fn () => SatuanFrekuensi::query()->pluck('satuan_frekuensi', 'id'))->required(),
                    TextInput::make('q3_volume')->label('Volume')->integer()->minValue(1)->required(),
                    Select::make('id_satuan_volume')->label('Satuan volume')->options(fn () => SatuanVolume::query()->pluck('satuan_volume', 'id'))->required(),
                    TextInput::make('harga_satuan')->label('Harga satuan (Rp)')->numeric()->minValue(0)->required(),
                    Select::make('id_sumber_dana')->label('Sumber dana')->options(fn () => SumberDana::query()->pluck('sumber_dana', 'id'))->required(),
                    \Filament\Forms\Components\Placeholder::make('total')->label('Total baris (Rp)')->content(fn (Get $get) => self::previewTotal([$get()]))->columnSpanFull(),
                ])->columns(2)->columnSpanFull(),
                \Filament\Forms\Components\Placeholder::make('ringkasan')->label('Total pengajuan (Rp)')->content(fn (Get $get) => self::previewTotal($get('anggaran') ?? [])),
            ]),
            Section::make('Tinjau dan ajukan')->description('Periksa kembali nama, alasan, jadwal, PIC, peserta dan anggaran di atas. Simpan Draf untuk melanjutkan nanti, atau Ajukan ke Kepala Unit untuk mengunci rincian dan memulai pemeriksaan. Tanpa anggaran: kosongkan seluruh rincian anggaran.')->schema([
                \Filament\Infolists\Components\TextEntry::make('ringkasan_event')->label('Ringkasan pengajuan')
                    ->state(fn (Get $get) => [
                        'Event: '.($get('data_event.nama_kegiatan') ?? 'Belum diisi'),
                        'Alasan: '.($get('data_event.alasan') ?? 'Belum diisi'),
                        'Lokasi: '.($get('data_event.lokasi_kegiatan') ?? 'Belum diisi'),
                        'PIC: '.(Employee::find($get('data_event.id_employee'))?->nama ?? 'Belum dipilih'),
                        'Total rincian (Rp): '.self::previewTotal($get('anggaran') ?? []),
                    ])->listWithLineBreaks(),
            ]),
        ];
    }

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

        return number_format($sum->toFloat(), 2, ',', '.');
    }

    public static function make(bool $edit = false): Action
    {
        return Action::make($edit ? 'revisiEventTambahan' : 'ajukanEventTambahan')
            ->label($edit ? 'Ubah / Ajukan' : 'Ajukan Event Tambahan')
            ->modalDescription(function ($record) {
                $project = $record instanceof ProgramKerja ? $record : $record->programKerja;

                return 'Project: '.$project?->nama_program_kerja.' · Unit: '.$project?->organization?->nama_organization.' · Pengaju: '.auth()->user()?->name;
            })
            ->modalWidth('5xl')->schema(self::fields())
            ->visible(function ($record) use ($edit) {
                $actor = auth()->user();

                return $actor !== null && ($edit
                    ? app(PengajuanEventTambahanService::class)->canEdit($actor, $record)
                    : app(PengajuanEventTambahanService::class)->canSubmit($actor, $record));
            })
            ->fillForm(fn ($record) => $edit ? app(PengajuanEventTambahanService::class)->input($record) + ['version' => $record->version] : [])
            ->modalSubmitActionLabel('Simpan Draf')
            ->extraModalFooterActions(fn (Action $action) => [$action->makeModalSubmitAction('ajukan', arguments: ['submit' => true])->label('Ajukan ke Kepala Unit')])
            ->action(function (array $data, array $arguments, $record) use ($edit) {
                $actor = auth()->user();
                abort_unless($actor, 403);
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
