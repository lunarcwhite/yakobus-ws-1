<?php

namespace App\Filament\Resources\TanggalPelaksanaanKegiatans\RelationManagers;

use App\Enums\StatusApprovalProposal;
use App\Models\Employee;
use App\Models\HonorNonEkskur;
use App\Utils\Budget\SisaBudgetHelper;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ReplicateAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\TimePicker;
use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Components\ViewEntry;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Grouping\Group;
use Filament\Tables\Table;
use App\Filament\Components\Section\CatatanPengajuanSection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

use App\Utils\Formater\BulanFormatter;

class HonorNonEkskurRelationManager extends RelationManager
{
    protected static string $relationship = "rincianHonor";

    protected static ?string $title = "Rincian Honor";

    public function isReadOnly(): bool
    {
        $user = auth()->user();
        if (!$user) {
            return true;
        }

        if ($user->hasRole("SUPER_ADMIN")) {
            return false;
        }

        if (
            $user->hasRole("PIC") ||
            ($this->ownerRecord?->id_employee &&
                (int) $this->ownerRecord->id_employee ===
                    (int) $user->employee?->id)
        ) {
            return false;
        }

        $prokerOrgId = $this->ownerRecord?->programKerja?->id_organization;
        if (
            $user->hasRole("MANAJEMEN") &&
            $prokerOrgId &&
            in_array($prokerOrgId, $user->organizationIds())
        ) {
            return false;
        }

        return true;
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make("Informasi Honor")
                ->schema([
                    Select::make("bulan")
                        ->label("Bulan")
                        ->options(\App\Enums\Bulan::getOptions())
                        ->required()
                        ->disabled()
                        ->dehydrated(true)
                        ->default(
                            \App\Enums\Bulan::getTargetMonthForDate(now()),
                        ),

                    Select::make("id_anggaran_program_kerja")
                        ->label("Pilih Budget")
                        ->options(function (?Model $record = null) {
                            $kategoriHonorId = SisaBudgetHelper::kategoriHonorId();

                            return $this->ownerRecord
                                ->anggaranProgramKerja()
                                ->with("itemAnggaran.kategoriItemAnggaran")
                                ->get()
                                ->map(function ($item) use (
                                    $record,
                                    $kategoriHonorId,
                                ) {
                                    $isHonor =
                                        (int) ($item->itemAnggaran
                                            ?->kategori_item_anggaran_id ??
                                            0) === (int) $kategoriHonorId;

                                    return [
                                        "item" => $item,
                                        "isHonor" => $isHonor,
                                        "sisa" => SisaBudgetHelper::getSisaBudgetHonor(
                                            $record?->id,
                                            $item->id,
                                        ),
                                    ];
                                })
                                ->filter(fn(array $row) => $row["sisa"] > 0)
                                ->sortByDesc(
                                    fn(array $row) => (int) $row["isHonor"],
                                )
                                ->mapWithKeys(function (array $row) {
                                    $item = $row["item"];
                                    $namaItem =
                                        $item->itemAnggaran
                                            ?->nama_item_anggaran ?? "-";
                                    $label =
                                        ($row["isHonor"]
                                            ? ""
                                            : "[Non-Honor] ") .
                                        $namaItem .
                                        " (" .
                                        ($item->keterangan ?? "-") .
                                        ") - Rp " .
                                        number_format(
                                            (float) $row["sisa"],
                                            0,
                                            ",",
                                            ".",
                                        ) .
                                        " (sisa)";

                                    return [$item->id => $label];
                                });
                        })
                        ->helperText(
                            "Pilih item non-honor hanya jika budget honor tidak mencukupi. Hanya budget yang masih bersisa yang tampil.",
                        )
                        ->searchable()
                        ->preload()
                        ->live()
                        ->required()
                        ->afterStateUpdated(function ($state, Set $set) {
                            if ($state) {
                                $item = \App\Models\AnggaranProgramKerja::with(
                                    "itemAnggaran",
                                )->find($state);
                                if ($item) {
                                    $set(
                                        "kegiatan",
                                        ($item->itemAnggaran
                                            ?->nama_item_anggaran ??
                                            "-") .
                                            " (" .
                                            ($item->keterangan ?? "") .
                                            ")",
                                    );
                                }
                            }
                        }),

                    Textarea::make("kegiatan")
                        ->label("Aktivitas / Kegiatan")
                        ->required()
                        ->columnSpanFull(),
                    Fieldset::make("Nama Aktor")
                        ->schema([
                            Select::make("id_employee")
                                ->label("Pilih dari list")
                                ->options(
                                    Employee::query()
                                        ->orderBy("nama")
                                        ->pluck("nama", "id"),
                                )
                                ->searchable()
                                ->preload()
                                ->live()
                                ->afterStateUpdated(function ($state, $set) {
                                    if ($state) {
                                        $employee = Employee::find($state);
                                        $set(
                                            "nama_employee",
                                            $employee?->nama
                                                ? mb_strtoupper(
                                                    $employee->nama,
                                                    "UTF-8",
                                                )
                                                : null,
                                        );
                                    }
                                }),

                            TextInput::make("nama_employee")
                                ->label("Nama")
                                ->required()
                                ->dehydrateStateUsing(
                                    fn($state) => filled($state)
                                        ? mb_strtoupper($state, "UTF-8")
                                        : null,
                                )
                                ->belowContent(
                                    "Input nama aktor secara manual jika tidak ada dalam list. Gunakan huruf kapital",
                                ),
                        ])
                        ->columnSpanFull(),
                ])
                ->columns(2)
                ->columnSpanFull(),

            Fieldset::make("Periode & Nominal")
                ->schema([
                    Repeater::make("detail_pertemuan")
                        ->label("Tanggal Kegiatan")
                        ->schema([
                            DatePicker::make("tanggal")
                                ->label("Tanggal Kegiatan")
                                ->displayFormat("d M Y")
                                ->native(false)
                                ->required(),
                            TimePicker::make("jam_mulai")
                                ->label("Jam Mulai")
                                ->seconds(false)
                                ->required(),
                            TimePicker::make("jam_selesai")
                                ->label("Jam Selesai")
                                ->seconds(false)
                                ->required(),
                        ])
                        ->columns(3)
                        ->addActionLabel("Tambah Tanggal Kegiatan")
                        ->visible(fn($context) => $context === "create")
                        ->live()
                        ->afterStateUpdated(function (Get $get, Set $set) {
                            $pertemuan = $get("detail_pertemuan") ?? [];
                            $count = count($pertemuan);
                            $anggaran = (float) preg_replace(
                                "/[^0-9.]/",
                                "",
                                (string) ($get("anggaran_per_pertemuan") ?? 0),
                            );
                            $set("jumlah_honor", $count * $anggaran);
                        })
                        ->cloneable()
                        ->columnSpanFull(),

                    TextInput::make("anggaran_per_pertemuan")
                        ->label("Budget per pertemuan")
                        ->moneyInput()
                        ->required()
                        ->visible(fn($context) => $context === "create")
                        ->live(onBlur: true)
                        ->afterStateUpdated(function (
                            Get $get,
                            Set $set,
                            $state,
                        ) {
                            $pertemuan = $get("detail_pertemuan") ?? [];
                            $count = count($pertemuan);
                            $anggaran = (float) preg_replace(
                                "/[^0-9.]/",
                                "",
                                (string) $state,
                            );
                            $set("jumlah_honor", $count * $anggaran);
                        }),

                    DatePicker::make("tanggal")
                        ->label("Tanggal Kegiatan")
                        ->displayFormat("d M Y")
                        ->native(false)
                        ->required()
                        ->visible(fn($context) => $context !== "create"),

                    TimePicker::make("jam_mulai")
                        ->label("Jam Mulai")
                        ->native(false)
                        ->required()
                        ->visible(fn($context) => $context !== "create"),

                    TimePicker::make("jam_selesai")
                        ->label("Jam Selesai")
                        ->native(false)
                        ->required()
                        ->visible(fn($context) => $context !== "create"),

                    TextInput::make("jumlah_honor")
                        ->label(
                            fn($context) => $context === "create"
                                ? "Total Budget (Otomatis)"
                                : "Jumlah Honor",
                        )
                        ->moneyInput()
                        ->disabled(fn($context) => $context === "create")
                        ->dehydrated()
                        ->live(onBlur: true)
                        ->required()
                        ->rules([
                            function ($record, Get $get) {
                                return function (
                                    string $attribute,
                                    $value,
                                    \Closure $fail,
                                ) use ($record, $get) {
                                    $input = (float) preg_replace(
                                        "/[^0-9.]/",
                                        "",
                                        (string) $value,
                                    );
                                    $sisa = SisaBudgetHelper::getSisaBudgetHonor(
                                        $record?->id,
                                        $get("id_anggaran_program_kerja"),
                                    );
                                    if ($input > $sisa) {
                                        $fail(
                                            "Jumlah honor melebihi sisa budget. Maksimum: Rp " .
                                                number_format(
                                                    $sisa,
                                                    0,
                                                    ",",
                                                    ".",
                                                ),
                                        );
                                    }
                                };
                            },
                        ])
                        ->afterStateUpdated(function (
                            $state,
                            Set $set,
                            $record,
                            Get $get,
                        ) {
                            $input = (float) preg_replace(
                                "/[^0-9.]/",
                                "",
                                (string) $state,
                            );
                            $sisa = SisaBudgetHelper::getSisaBudgetHonor(
                                $record?->id,
                                $get("id_anggaran_program_kerja"),
                            );
                            if ($input > $sisa) {
                                $set("jumlah_honor", (int) $sisa);
                                Notification::make()
                                    ->warning()
                                    ->title("Melebihi Sisa Budget Honor")
                                    ->body(
                                        "Nilai diset ke sisa budget: Rp " .
                                            number_format($sisa, 0, ",", "."),
                                    )
                                    ->send();
                            }
                        })
                        ->belowContent(function ($record, Get $get) {
                            $sisa = SisaBudgetHelper::getSisaBudgetHonor(
                                $record?->id,
                                $get("id_anggaran_program_kerja"),
                            );
                            return "Sisa budget honor: Rp " .
                                number_format($sisa, 0, ",", ".");
                        }),
                ])
                ->columns(3)
                ->columnSpanFull(),

            Fieldset::make("Keterangan & Bukti")
                ->schema([
                    Textarea::make("keterangan")
                        ->label("Keterangan")
                        ->rows(3)
                        ->columnSpanFull(),

                    FileUpload::make("bukti")
                        ->label("Bukti")
                        ->directory("honor-bukti")
                        ->disk("public")
                        ->downloadable()
                        ->acceptedFileTypes(["image/*", "application/pdf"])
                        ->columnSpanFull(),
                ])
                ->columnSpanFull(),
        ]);
    }

    public function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Fieldset::make("Informasi Honor")
                ->schema([
                    TextEntry::make("bulan")
                        ->label("Bulan")
                        ->formatStateUsing(
                            fn($state) => BulanFormatter::format($state),
                        ),
                    TextEntry::make("kegiatan")->label("Aktivitas / Kegiatan"),
                    TextEntry::make("nama_employee")->label("Nama"),
                    TextEntry::make("pengajuanHonor.status_approval")
                        ->label("Status")
                        ->badge()
                        ->formatStateUsing(function ($state, $record) {
                            if (
                                $record->pengajuanHonor?->status_approval ===
                                    StatusApprovalProposal::DIAJUKAN &&
                                !$record->pengajuanHonor?->submitted_at
                            ) {
                                return "Draft";
                            }
                            return $state?->getLabel() ?? "Draft";
                        })
                        ->color(function ($state, $record) {
                            if (
                                $record->pengajuanHonor?->status_approval ===
                                    StatusApprovalProposal::DIAJUKAN &&
                                !$record->pengajuanHonor?->submitted_at
                            ) {
                                return "gray";
                            }
                            return $state?->getColor() ?? "gray";
                        }),
                    TextEntry::make("pengajuanHonor.submitted_at")
                        ->label("Disubmit pada")
                        ->dateTime("d M Y, H:i")
                        ->placeholder("-")
                        ->visible(
                            fn($record) => filled(
                                $record->pengajuanHonor?->submitted_at,
                            ),
                        ),
                    TextEntry::make("pengajuanHonor.approved_at")
                        ->label("Diapprove pada")
                        ->dateTime("d M Y, H:i")
                        ->placeholder("-")
                        ->color("success")
                        ->visible(
                            fn($record) => filled(
                                $record->pengajuanHonor?->approved_at,
                            ),
                        ),
                    TextEntry::make("pengajuanHonor.rejected_at")
                        ->label("Direject pada")
                        ->dateTime("d M Y, H:i")
                        ->placeholder("-")
                        ->color("danger")
                        ->visible(
                            fn($record) => filled(
                                $record->pengajuanHonor?->rejected_at,
                            ),
                        ),
                ])
                ->columns(4)
                ->columnSpanFull(),

            Fieldset::make("Periode & Nominal")
                ->schema([
                    TextEntry::make("tanggal")->label("Tanggal")->date("d M Y"),
                    TextEntry::make("jam_mulai")
                        ->label("Jam Mulai")
                        ->time("H:i"),
                    TextEntry::make("jam_selesai")
                        ->label("Jam Selesai")
                        ->time("H:i"),
                    TextEntry::make("jumlah_honor")
                        ->label("Jumlah Honor")
                        ->money("IDR", locale: "id"),
                ])
                ->columns(4)
                ->columnSpanFull(),

            CatatanPengajuanSection::make("catatanRincianHonor"),

            Fieldset::make("Keterangan & Bukti")
                ->schema([
                    TextEntry::make("keterangan")
                        ->label("Keterangan")
                        ->placeholder("-")
                        ->columnSpanFull(),
                    ViewEntry::make("bukti_preview")
                        ->label("Preview Bukti")
                        ->view("filament.components.attachment-preview")
                        ->viewData(
                            fn($record) => [
                                "url" => $record->bukti
                                    ? Storage::url($record->bukti)
                                    : null,
                                "title" => "Bukti Honorarium",
                            ],
                        )
                        ->visible(fn($record) => filled($record->bukti))
                        ->columnSpanFull(),
                ])
                ->columnSpanFull(),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(
                fn($query) => $query->with(["employee", "pengajuanHonor"]),
            )
            ->groups([
                Group::make("bulan")
                    ->label("Bulan")
                    ->getTitleFromRecordUsing(
                        fn($record) => BulanFormatter::format($record->bulan),
                    )
                    ->collapsible(),
            ])
            ->defaultGroup("bulan")
            ->columns([
                TextColumn::make("pengajuanHonor.status_approval")
                    ->label("Status")
                    ->badge()
                    ->formatStateUsing(function ($state, $record) {
                        if (
                            $record->pengajuanHonor?->status_approval ===
                                StatusApprovalProposal::DIAJUKAN &&
                            !$record->pengajuanHonor?->submitted_at
                        ) {
                            return "Draft";
                        }
                        return $state?->getLabel() ?? "Draft";
                    })
                    ->color(function ($state, $record) {
                        if (
                            $record->pengajuanHonor?->status_approval ===
                                StatusApprovalProposal::DIAJUKAN &&
                            !$record->pengajuanHonor?->submitted_at
                        ) {
                            return "gray";
                        }
                        return $state?->getColor() ?? "gray";
                    })
                    ->sortable(),
                TextColumn::make("bulan")
                    ->label("Bulan")
                    ->formatStateUsing(
                        fn($state) => BulanFormatter::format($state),
                    )
                    ->sortable()
                    ->searchable(),
                TextColumn::make("kegiatan")->label("Event")->searchable(),
                TextColumn::make("nama_employee")
                    ->label("Nama Employee")
                    ->searchable(),
                TextColumn::make("tanggal")
                    ->label("Tanggal")
                    ->alignCenter()
                    ->date("d M Y")
                    ->sortable(),
                TextColumn::make("jam_mulai")
                    ->label("Jam Mulai")
                    ->alignCenter()
                    ->time("H:i")
                    ->sortable(),
                TextColumn::make("jam_selesai")
                    ->label("Jam Selesai")
                    ->alignCenter()
                    ->time("H:i")
                    ->sortable(),
                TextColumn::make("jumlah_honor")
                    ->label("Jumlah Honor")
                    ->money("IDR", locale: "id")
                    ->alignRight()
                    ->sortable(),
            ])
            ->tap(
                fn(
                    Table $table,
                ) => \App\Filament\Tables\TableReadability::apply(
                    $table,
                    textColumns: ["kegiatan", "nama_employee"],
                ),
            )
            ->defaultSort("tanggal", "asc")
            ->headerActions([
                CreateAction::make()
                    ->using(function (
                        array $data,
                        string $model,
                    ): HonorNonEkskur {
                        $meetings = $data["detail_pertemuan"] ?? [];
                        $anggaran = (float) preg_replace(
                            "/[^0-9.]/",
                            "",
                            (string) ($data["anggaran_per_pertemuan"] ?? 0),
                        );

                        // Clear batch fields to ensure individual records are clean
                        unset($data["detail_pertemuan"]);
                        unset($data["anggaran_per_pertemuan"]);

                        if (empty($meetings)) {
                            return $this->getRelationship()->create(
                                array_merge($data, [
                                    "tanggal" => now(),
                                    "jumlah_honor" => 0,
                                ]),
                            );
                        }

                        $firstMeeting = array_shift($meetings);
                        $firstRecord = $this->getRelationship()->create(
                            array_merge($data, [
                                "tanggal" => $firstMeeting["tanggal"],
                                "jam_mulai" => $firstMeeting["jam_mulai"],
                                "jam_selesai" => $firstMeeting["jam_selesai"],
                                "jumlah_honor" => $anggaran,
                            ]),
                        );

                        foreach ($meetings as $meeting) {
                            $this->getRelationship()->create(
                                array_merge($data, [
                                    "tanggal" => $meeting["tanggal"],
                                    "jam_mulai" => $meeting["jam_mulai"],
                                    "jam_selesai" => $meeting["jam_selesai"],
                                    "jumlah_honor" => $anggaran,
                                ]),
                            );
                        }

                        return $firstRecord;
                    })
                    ->after(function () {
                        $this->dispatch("refreshHonor");
                    }),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make()->visible(
                    fn($record) => $record?->isCanEdit() ?? false,
                ),
                DeleteAction::make()->visible(
                    fn($record) => $record?->isCanEdit() ?? false,
                ),
                ReplicateAction::make()
                    ->label("Duplikat")
                    ->hidden(fn() => $this->isReadOnly())
                    ->before(function (
                        HonorNonEkskur $record,
                        ReplicateAction $action,
                    ) {
                        if (
                            SisaBudgetHelper::getSisaBudgetHonor(
                                null,
                                $record->id_anggaran_program_kerja,
                            ) <= 0
                        ) {
                            Notification::make()
                                ->danger()
                                ->title("Duplikat Gagal")
                                ->body("Sisa budget honor sudah habis.")
                                ->send();
                            $action->cancel();
                        }
                    })
                    ->beforeReplicaSaved(function (HonorNonEkskur $replica) {
                        $sisa = SisaBudgetHelper::getSisaBudgetHonor(
                            null,
                            $replica->id_anggaran_program_kerja,
                        );
                        $replica->bulan = \App\Enums\Bulan::getTargetMonthForDate(
                            now(),
                        );
                        $replica->jumlah_honor = min(
                            (float) $replica->jumlah_honor,
                            $sisa,
                        );
                    })
                    ->after(function (
                        HonorNonEkskur $original,
                        HonorNonEkskur $replica,
                        $livewire,
                    ) {
                        $livewire->dispatch("refreshHonor");
                        $body =
                            (float) $replica->jumlah_honor <
                            (float) $original->jumlah_honor
                                ? "Jumlah honor disesuaikan ke Rp " .
                                    number_format(
                                        $replica->jumlah_honor,
                                        0,
                                        ",",
                                        ".",
                                    ) .
                                    " karena sisa budget tidak mencukupi."
                                : null;
                    }),
                Action::make("submit")
                    ->label("Submit")
                    ->icon("heroicon-o-paper-airplane")
                    ->color("success")
                    ->requiresConfirmation()
                    ->modalHeading("Submit Laporan Honor")
                    ->modalDescription(
                        "Setelah disubmit, data ini tidak dapat diubah lagi. Apakah Anda yakin?",
                    )
                    ->hidden(fn() => $this->isReadOnly())
                    ->visible(fn($record) => $record?->isCanEdit() ?? false)
                    ->tooltip(function ($record) {
                        if (! $record) {
                            return null;
                        }

                        if ($this->isPastDeadline($record->bulan)) {
                            $nomorBulan = is_numeric($record->bulan)
                                ? (int) $record->bulan
                                : 1;
                            $tahun = now()->year;
                            if ($nomorBulan > now()->month) {
                                $tahun--;
                            }
                            $cutoffDay = \App\Enums\Bulan::getCutoffDayForMonthAndYear(
                                $nomorBulan,
                                $tahun,
                            );
                            return "Laporan honor hanya bisa disubmit sampai tanggal {$cutoffDay} bulan laporan";
                        }
                        return null;
                    })
                    ->action(function ($record, $livewire) {
                        SisaBudgetHelper::clearRuntimeCache();
                        $sisa = SisaBudgetHelper::getSisaBudgetHonor(
                            $record->id,
                            $record->id_anggaran_program_kerja,
                        );
                        if ((float) $record->jumlah_honor > $sisa) {
                            Notification::make()
                                ->title("Sisa Budget Honor Tidak Mencukupi")
                                ->body(
                                    "Jumlah honor (Rp " .
                                        number_format(
                                            (float) $record->jumlah_honor,
                                            0,
                                            ",",
                                            ".",
                                        ) .
                                        ") melebihi sisa budget tersedia (Rp " .
                                        number_format($sisa, 0, ",", ".") .
                                        ").",
                                )
                                ->danger()
                                ->send();
                            return;
                        }

                        if ($pengajuanHonor = $record->pengajuanHonor) {
                            $pengajuanHonor->update([
                                "status_approval" =>
                                    StatusApprovalProposal::DIAJUKAN,
                                "submitted_at" => now(),
                                "approved_ku_at" => null,
                                "approved_at" => null,
                                "rejected_at" => null,
                            ]);
                        }
                        $livewire->dispatch("refreshHonor");
                        Notification::make()
                            ->title("Laporan Honor Berhasil Disubmit")
                            ->success()
                            ->send();
                    }),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make("submit_selected")
                        ->label("Ajukan Terpilih")
                        ->icon("heroicon-o-paper-airplane")
                        ->color("success")
                        ->requiresConfirmation()
                        ->modalHeading("Ajukan Laporan Honor Terpilih")
                        ->modalDescription(
                            "Apakah Anda yakin ingin mengajukan laporan honor terpilih ini? Setelah diajukan, data tidak dapat diubah.",
                        )
                        ->hidden(fn() => $this->isReadOnly())
                        ->action(function (
                            \Illuminate\Database\Eloquent\Collection $records,
                            $livewire,
                        ) {
                            SisaBudgetHelper::clearRuntimeCache();
                            $submittedCount = 0;
                            $skippedCount = 0;
                            foreach ($records as $record) {
                                if ($record->isCanEdit()) {
                                    $sisa = SisaBudgetHelper::getSisaBudgetHonor(
                                        $record->id,
                                        $record->id_anggaran_program_kerja,
                                    );
                                    if ((float) $record->jumlah_honor > $sisa) {
                                        $skippedCount++;
                                        continue;
                                    }

                                    if (
                                        $pengajuanHonor =
                                            $record->pengajuanHonor
                                    ) {
                                        $pengajuanHonor->update([
                                            "status_approval" =>
                                                StatusApprovalProposal::DIAJUKAN,
                                            "submitted_at" => now(),
                                            "approved_ku_at" => null,
                                            "approved_at" => null,
                                            "rejected_at" => null,
                                        ]);
                                    }
                                    SisaBudgetHelper::clearRuntimeCache();
                                    $submittedCount++;
                                }
                            }

                            $livewire->dispatch("refreshHonor");

                            if ($submittedCount > 0) {
                                $notif = Notification::make()
                                    ->title(
                                        "$submittedCount Laporan Honor Berhasil Diajukan",
                                    )
                                    ->success();
                                if ($skippedCount > 0) {
                                    $notif->body(
                                        "{$skippedCount} item dilewati karena melebihi sisa budget honor.",
                                    );
                                }
                                $notif->send();
                            } elseif ($skippedCount > 0) {
                                Notification::make()
                                    ->title("Sisa Budget Honor Tidak Mencukupi")
                                    ->body(
                                        "{$skippedCount} Laporan Honor tidak dapat diajukan karena melebihi sisa budget.",
                                    )
                                    ->danger()
                                    ->send();
                            } else {
                                Notification::make()
                                    ->title(
                                        "Tidak ada Laporan Honor yang dapat diajukan",
                                    )
                                    ->warning()
                                    ->send();
                            }
                        }),
                ]),
            ]);
    }

    /**
     * Cek apakah sudah melewati tanggal 10 dari bulan laporan.
     * $bulan berupa nama bulan dalam bahasa Indonesia, misal "Januari", "Februari", dst.
     */
    private function isPastDeadline(string|int $bulan): bool
    {
        if (is_numeric($bulan)) {
            $nomorBulan = (int) $bulan;
        } else {
            $nomorBulan = collect(\App\Enums\Bulan::cases())->first(
                fn($case) => strcasecmp($case->name, trim($bulan)) === 0 ||
                    strcasecmp($case->getLabel(), trim($bulan)) === 0,
            )?->value;
        }

        if (!$nomorBulan) {
            return true; // format tidak dikenali, anggap sudah lewat deadline
        }

        // Tentukan tahun: jika bulan laporan sudah lewat bulan ini, pakai tahun ini
        // jika bulan laporan belum tiba, kemungkinan laporan tahun lalu
        $tahun = now()->year;
        if ($nomorBulan > now()->month) {
            $tahun--;
        }

        $cutoffDay = \App\Enums\Bulan::getCutoffDayForMonthAndYear(
            $nomorBulan,
            $tahun,
        );
        $deadline = Carbon::create($tahun, $nomorBulan, $cutoffDay)->endOfDay();

        return now()->gt($deadline);
    }
}
