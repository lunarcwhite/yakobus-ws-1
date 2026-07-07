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
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

use App\Utils\Formater\BulanFormatter;

class HonorNonEkskurRelationManager extends RelationManager
{
    protected static string $relationship = 'rincianHonor';

    protected static ?string $title = 'Rincian Honor';

    public function isReadOnly(): bool
    {
        if (auth()->user()->hasRole('PIC') || $this->ownerRecord?->id_employee == auth()->user()?->employee?->id) {
            return false;
        }
        return true;
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informasi Honor')
                    ->schema([
                        Select::make('bulan')
                            ->label('Bulan')
                            ->options(\App\Enums\Bulan::getOptions())
                            ->required()
                            ->disabled()
                            ->dehydrated(true)
                            ->default(now()->month),

                        Select::make('id_anggaran_program_kerja')
                            ->label('Pilih Anggaran')
                            ->options(function () {
                                return $this->ownerRecord
                                    ->anggaranProgramKerja()
                                    ->whereRelation(
                                        'itemAnggaran',
                                        'kategori_item_anggaran_id',
                                        SisaBudgetHelper::kategoriHonorId()
                                    )
                                    ->with('itemAnggaran')
                                    ->get()
                                    ->mapWithKeys(function ($item) {
                                        $label = $item->itemAnggaran->nama_item_anggaran . ' (' . ($item->keterangan ?? '-') . ') - Rp ' . number_format($item->total_budget_line, 0, ',', '.');
                                        return [$item->id => $label];
                                    });
                            })
                            ->searchable()
                            ->preload()
                            ->live()
                            ->required()
                            ->afterStateUpdated(function ($state, Set $set) {
                                if ($state) {
                                    $item = \App\Models\AnggaranProgramKerja::with('itemAnggaran')->find($state);
                                    if ($item) {
                                        $set('kegiatan', $item->itemAnggaran->nama_item_anggaran . ' (' . ($item->keterangan ?? '') . ')');
                                    }
                                }
                            }),

                        Textarea::make('kegiatan')
                            ->label('Kegiatan')
                            ->required()
                            ->columnSpanFull(),
                        Fieldset::make('Nama Aktor')
                            ->schema([
                                Select::make('id_employee')
                                    ->label('Pilih dari list')
                                    ->options(
                                        Employee::query()
                                            ->orderBy('nama')
                                            ->pluck('nama', 'id')
                                    )
                                    ->searchable()
                                    ->preload()
                                    ->live()
                                    ->afterStateUpdated(function ($state, $set) {
                                        if ($state) {
                                            $employee = Employee::find($state);
                                            $set('nama_employee', $employee?->nama);
                                        }
                                    }),

                                TextInput::make('nama_employee')
                                    ->label('Nama')
                                    ->belowContent('Input nama aktor secara manual jika tidak ada dalam list. Gunakan huruf kapital'),
                            ])->columnSpanFull(),
                    ])
                    ->columns(2)
                    ->columnSpanFull(),

                Fieldset::make('Periode & Nominal')
                    ->schema([
                        DatePicker::make('tanggal_mulai')
                            ->label('Tanggal Mulai')
                            ->displayFormat('d M Y')
                            ->native(false)
                            ->live(true)
                            ->afterStateUpdated(function (Get $get, Set $set, $state) {
                                if (empty($get('tanggal_selesai'))) {
                                    $set('tanggal_selesai', $state);
                                }
                            })
                            ->required(),

                        DatePicker::make('tanggal_selesai')
                            ->label('Tanggal Selesai')
                            ->displayFormat('d M Y')
                            ->native(false)
                            ->required(),

                        TextInput::make('jumlah_honor')
                            ->label('Jumlah Honor')
                            ->moneyInput()
                            ->live(onBlur: true)
                            ->required()
                            ->rules([
                                function ($record, Get $get) {
                                    return function (string $attribute, $value, \Closure $fail) use ($record, $get) {
                                        $input = (float) preg_replace('/[^0-9.]/', '', (string) $value);
                                        $sisa = SisaBudgetHelper::getSisaBudgetHonor($record?->id, $get('id_anggaran_program_kerja'));
                                        if ($input > $sisa) {
                                            $fail('Jumlah honor melebihi sisa budget. Maksimum: Rp ' . number_format($sisa, 0, ',', '.'));
                                        }
                                    };
                                },
                            ])
                            ->afterStateUpdated(function ($state, Set $set, $record, Get $get) {
                                $input = (float) preg_replace('/[^0-9.]/', '', (string) $state);
                                $sisa = SisaBudgetHelper::getSisaBudgetHonor($record?->id, $get('id_anggaran_program_kerja'));
                                if ($input > $sisa) {
                                    $set('jumlah_honor', (int) $sisa);
                                    Notification::make()
                                        ->warning()
                                        ->title('Melebihi Sisa Budget Honor')
                                        ->body('Nilai diset ke sisa budget: Rp ' . number_format($sisa, 0, ',', '.'))
                                        ->send();
                                }
                            })
                            ->belowContent(function ($record, Get $get) {
                                $sisa = SisaBudgetHelper::getSisaBudgetHonor($record?->id, $get('id_anggaran_program_kerja'));
                                return 'Sisa budget honor: Rp ' . number_format($sisa, 0, ',', '.');
                            }),
                    ])
                    ->columns(3)
                    ->columnSpanFull(),

                Fieldset::make('Keterangan & Bukti')
                    ->schema([
                        Textarea::make('keterangan')
                            ->label('Keterangan')
                            ->rows(3)
                            ->placeholder('Bisa di isi dengan jam pelaksanaan')
                            ->columnSpanFull(),

                        FileUpload::make('bukti')
                            ->label('Bukti')
                            ->directory('honor-bukti')
                            ->disk('public')
                            ->downloadable()
                            ->acceptedFileTypes(['image/*', 'application/pdf'])
                            ->columnSpanFull(),
                    ])
                    ->columnSpanFull(),
            ]);
    }

    public function infolist(Schema $schema): Schema
    {
        return $schema
            ->components([
                Fieldset::make('Informasi Honor')
                    ->schema([
                        TextEntry::make('bulan')
                            ->label('Bulan')
                            ->formatStateUsing(fn($state) => BulanFormatter::format($state)),
                        TextEntry::make('kegiatan')
                            ->label('Kegiatan'),
                        TextEntry::make('nama_employee')
                            ->label('Nama'),
                        TextEntry::make('pengajuanHonor.status_approval')
                            ->label('Status')
                            ->badge()
                            ->formatStateUsing(function ($state, $record) {
                                if ($record->pengajuanHonor?->status_approval === StatusApprovalProposal::DIAJUKAN && !$record->pengajuanHonor?->submitted_at) {
                                    return 'Draft';
                                }
                                return $state?->getLabel() ?? 'Draft';
                            })
                            ->color(function ($state, $record) {
                                if ($record->pengajuanHonor?->status_approval === StatusApprovalProposal::DIAJUKAN && !$record->pengajuanHonor?->submitted_at) {
                                    return 'gray';
                                }
                                return $state?->getColor() ?? 'gray';
                            }),
                        TextEntry::make('pengajuanHonor.submitted_at')
                            ->label('Disubmit pada')
                            ->dateTime('d M Y, H:i')
                            ->placeholder('-')
                            ->visible(fn($record) => filled($record->pengajuanHonor?->submitted_at)),
                        TextEntry::make('pengajuanHonor.approved_at')
                            ->label('Diapprove pada')
                            ->dateTime('d M Y, H:i')
                            ->placeholder('-')
                            ->color('success')
                            ->visible(fn($record) => filled($record->pengajuanHonor?->approved_at)),
                        TextEntry::make('pengajuanHonor.rejected_at')
                            ->label('Direject pada')
                            ->dateTime('d M Y, H:i')
                            ->placeholder('-')
                            ->color('danger')
                            ->visible(fn($record) => filled($record->pengajuanHonor?->rejected_at)),
                    ])
                    ->columns(4)
                    ->columnSpanFull(),

                Fieldset::make('Periode & Nominal')
                    ->schema([
                        TextEntry::make('tanggal_mulai')
                            ->label('Tanggal Mulai')
                            ->date('d M Y'),
                        TextEntry::make('tanggal_selesai')
                            ->label('Tanggal Selesai')
                            ->date('d M Y'),
                        TextEntry::make('jumlah_honor')
                            ->label('Jumlah Honor')
                            ->money('IDR', locale: 'id'),
                    ])
                    ->columns(3)
                    ->columnSpanFull(),

                CatatanPengajuanSection::make('catatanRincianHonor'),

                Fieldset::make('Keterangan & Bukti')
                    ->schema([
                        TextEntry::make('keterangan')
                            ->label('Keterangan')
                            ->placeholder('-')
                            ->columnSpanFull(),
                        ViewEntry::make('bukti_preview')
                            ->label('Preview Bukti')
                            ->view('filament.components.invoice-preview-infolist')
                            ->viewData(function ($record) {
                                $bukti = $record->bukti;
                                if (!$bukti) {
                                    return ['url' => null, 'isImage' => false];
                                }
                                $url = Storage::url($bukti);
                                $ext = strtolower(pathinfo($bukti, PATHINFO_EXTENSION));
                                $isImage = in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp']);
                                return [
                                    'url' => $url,
                                    'isImage' => $isImage,
                                ];
                            })
                            ->visible(fn($record) => filled($record->bukti))
                            ->columnSpanFull(),
                    ])
                    ->columnSpanFull(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn($query) => $query->with(['employee', 'pengajuanHonor']))
            ->groups([
                Group::make('bulan')
                    ->label('Bulan')
                    ->getTitleFromRecordUsing(fn($record) => BulanFormatter::format($record->bulan))
                    ->collapsible(),
            ])
            ->defaultGroup('bulan')
            ->columns([
                TextColumn::make('pengajuanHonor.status_approval')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(function ($state, $record) {
                        if ($record->pengajuanHonor?->status_approval === StatusApprovalProposal::DIAJUKAN && !$record->pengajuanHonor?->submitted_at) {
                            return 'Draft';
                        }
                        return $state?->getLabel() ?? 'Draft';
                    })
                    ->color(function ($state, $record) {
                        if ($record->pengajuanHonor?->status_approval === StatusApprovalProposal::DIAJUKAN && !$record->pengajuanHonor?->submitted_at) {
                            return 'gray';
                        }
                        return $state?->getColor() ?? 'gray';
                    })
                    ->sortable(),
                TextColumn::make('bulan')
                    ->label('Bulan')
                    ->formatStateUsing(fn($state) => BulanFormatter::format($state))
                    ->sortable()
                    ->searchable(),
                TextColumn::make('kegiatan')
                    ->label('Kegiatan')
                    ->searchable(),
                TextColumn::make('nama_employee')
                    ->label('Nama Employee')
                    ->searchable(),
                TextColumn::make('tanggal_mulai')
                    ->label('Tanggal Mulai')
                    ->date('d M Y')
                    ->sortable(),
                TextColumn::make('tanggal_selesai')
                    ->label('Tanggal Selesai')
                    ->date('d M Y')
                    ->sortable(),
                TextColumn::make('jumlah_honor')
                    ->label('Jumlah Honor')
                    ->money('IDR', locale: 'id')
                    ->alignRight()
                    ->sortable(),
            ])
            ->defaultSort('tanggal_mulai', 'asc')
            ->headerActions([
                CreateAction::make(),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make()
                    ->visible(fn($record) => $record->isCanEdit()),
                DeleteAction::make()
                    ->visible(fn($record) => $record->isCanEdit()),
                ReplicateAction::make()
                    ->label('Duplikat')
                    ->hidden(fn() => $this->isReadOnly())
                    ->before(function (HonorNonEkskur $record, ReplicateAction $action) {
                        if (SisaBudgetHelper::getSisaBudgetHonor(null, $record->id_anggaran_program_kerja) <= 0) {
                            Notification::make()
                                ->danger()
                                ->title('Duplikat Gagal')
                                ->body('Sisa budget honor sudah habis.')
                                ->send();
                            $action->cancel();
                        }
                    })
                    ->beforeReplicaSaved(function (HonorNonEkskur $replica) {
                        $sisa = SisaBudgetHelper::getSisaBudgetHonor(null, $replica->id_anggaran_program_kerja);
                        $replica->bulan = now()->month;
                        $replica->jumlah_honor = min((float) $replica->jumlah_honor, $sisa);
                    })
                    ->after(function (HonorNonEkskur $original, HonorNonEkskur $replica, $livewire) {
                        $livewire->dispatch('refreshHonor');
                        $body = (float) $replica->jumlah_honor < (float) $original->jumlah_honor
                            ? 'Jumlah honor disesuaikan ke Rp ' . number_format($replica->jumlah_honor, 0, ',', '.') . ' karena sisa budget tidak mencukupi.'
                            : null;
                    }),
                Action::make('submit')
                    ->label('Submit')
                    ->icon('heroicon-o-paper-airplane')
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalHeading('Submit Laporan Honor')
                    ->modalDescription('Setelah disubmit, data ini tidak dapat diubah lagi. Apakah Anda yakin?')
                    ->hidden(fn() => $this->isReadOnly())
                    ->visible(fn($record) => $record->isCanEdit())
                    ->tooltip(function ($record) {
                        if ($this->isPastDeadline($record->bulan)) {
                            return 'Laporan honor hanya bisa disubmit sampai tanggal 10 bulan laporan';
                        }
                        return null;
                    })
                    ->action(function ($record, $livewire) {
                        $record->pengajuanHonor()->update([
                            'status_approval' => StatusApprovalProposal::DIAJUKAN,
                            'submitted_at' => now(),
                            'approved_ku_at' => null,
                            'approved_at' => null,
                            'rejected_at' => null,
                        ]);
                        $livewire->dispatch('refreshHonor');
                        Notification::make()
                            ->title('Laporan Honor Berhasil Disubmit')
                            ->success()
                            ->send();
                    }),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('submit_selected')
                        ->label('Ajukan Terpilih')
                        ->icon('heroicon-o-paper-airplane')
                        ->color('success')
                        ->requiresConfirmation()
                        ->modalHeading('Ajukan Laporan Honor Terpilih')
                        ->modalDescription('Apakah Anda yakin ingin mengajukan laporan honor terpilih ini? Setelah diajukan, data tidak dapat diubah.')
                        ->hidden(fn() => $this->isReadOnly())
                        ->action(function (\Illuminate\Database\Eloquent\Collection $records, $livewire) {
                            $submittedCount = 0;
                            foreach ($records as $record) {
                                if ($record->isCanEdit()) {
                                    $record->pengajuanHonor()->update([
                                        'status_approval' => StatusApprovalProposal::DIAJUKAN,
                                        'submitted_at' => now(),
                                        'approved_ku_at' => null,
                                        'approved_at' => null,
                                        'rejected_at' => null,
                                    ]);
                                    $submittedCount++;
                                }
                            }

                            $livewire->dispatch('refreshHonor');

                            if ($submittedCount > 0) {
                                Notification::make()
                                    ->title("$submittedCount Laporan Honor Berhasil Diajukan")
                                    ->success()
                                    ->send();
                            } else {
                                Notification::make()
                                    ->title('Tidak ada Laporan Honor yang dapat diajukan')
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
    private function isPastDeadline(int $bulan): bool
    {
        if (is_numeric($bulan)) {
            $nomorBulan = (int)$bulan;
        } else {
            // Map nama bulan Indonesia ke nomor bulan
            $mapBulan = [
                'januari' => 1,
                'februari' => 2,
                'maret' => 3,
                'april' => 4,
                'mei' => 5,
                'juni' => 6,
                'juli' => 7,
                'agustus' => 8,
                'september' => 9,
                'oktober' => 10,
                'november' => 11,
                'desember' => 12,
            ];

            $nomorBulan = $mapBulan[strtolower(trim($bulan))] ?? null;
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

        $deadline = Carbon::create($tahun, $nomorBulan, 10)->endOfDay();

        return now()->gt($deadline);
    }
}
