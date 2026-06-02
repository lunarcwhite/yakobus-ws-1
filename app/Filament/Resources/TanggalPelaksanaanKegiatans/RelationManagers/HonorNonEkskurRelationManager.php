<?php

namespace App\Filament\Resources\TanggalPelaksanaanKegiatans\RelationManagers;

use App\Enums\StatusApprovalPencairanAnggaran;
use App\Models\Employee;
use App\Models\HonorNonEkskur;
use App\Utils\Budget\HonorariumHelper;
use Filament\Actions\Action;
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

class HonorNonEkskurRelationManager extends RelationManager
{
    protected static string $relationship = 'rincianHonor';

    protected static ?string $title = 'Rincian Honor';

    public function isReadOnly(): bool
    {
        if (auth()->user()->hasRole('PIC') || $this->ownerRecord->id_employee == auth()->user()->employee->id) {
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
                        TextInput::make('bulan')
                            ->label('Bulan')
                            ->required()
                            ->disabled()
                            ->dehydrated(true)
                            ->default(now()->translatedFormat('F')),

                        Textarea::make('kegiatan')
                            ->label('Kegiatan')
                            ->required(),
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
                                    ->belowContent('Input nama aktor secara manual jika tidak ada dalam list'),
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
                                function ($record) {
                                    return function (string $attribute, $value, \Closure $fail) use ($record) {
                                        $input = (float) preg_replace('/[^0-9.]/', '', (string) $value);
                                        $sisa = $this->getSisaBudgetHonor($record?->id);
                                        if ($input > $sisa) {
                                            $fail('Jumlah honor melebihi sisa budget. Maksimum: Rp ' . number_format($sisa, 0, ',', '.'));
                                        }
                                    };
                                },
                            ])
                            ->afterStateUpdated(function ($state, Set $set, $record) {
                                $input = (float) preg_replace('/[^0-9.]/', '', (string) $state);
                                $sisa = $this->getSisaBudgetHonor($record?->id);
                                if ($input > $sisa) {
                                    $set('jumlah_honor', (int) $sisa);
                                    Notification::make()
                                        ->warning()
                                        ->title('Melebihi Sisa Budget Honor')
                                        ->body('Nilai diset ke sisa budget: Rp ' . number_format($sisa, 0, ',', '.'))
                                        ->send();
                                }
                            })
                            ->belowContent(function ($record) {
                                $sisa = $this->getSisaBudgetHonor($record?->id);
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
                            ->label('Bulan'),
                        TextEntry::make('kegiatan')
                            ->label('Kegiatan'),
                        TextEntry::make('nama_employee')
                            ->label('Nama'),
                        TextEntry::make('status_approval')
                            ->label('Status')
                            ->badge(),
                        TextEntry::make('submitted_at')
                            ->label('Disubmit pada')
                            ->dateTime('d M Y, H:i')
                            ->placeholder('-')
                            ->visible(fn($record) => filled($record->submitted_at)),
                        TextEntry::make('approved_at')
                            ->label('Diapprove pada')
                            ->dateTime('d M Y, H:i')
                            ->placeholder('-')
                            ->color('success')
                            ->visible(fn($record) => filled($record->approved_at)),
                        TextEntry::make('rejected_at')
                            ->label('Direject pada')
                            ->dateTime('d M Y, H:i')
                            ->placeholder('-')
                            ->color('danger')
                            ->visible(fn($record) => filled($record->rejected_at)),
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
            ->modifyQueryUsing(fn($query) => $query->with('employee'))
            ->groups([
                Group::make('bulan')
                    ->label('Bulan')
                    ->collapsible(),
            ])
            ->defaultGroup('bulan')
            ->columns([
                TextColumn::make('status_approval')
                    ->label('Status')
                    ->badge()
                    ->sortable(),
                TextColumn::make('bulan')
                    ->label('Bulan')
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
                    ->visible(fn($record) => $record->status_approval->isCanEdit()),
                DeleteAction::make()
                    ->visible(fn($record) => $record->status_approval->isCanEdit()),
                ReplicateAction::make()
                    ->label('Duplikat')
                    ->hidden(fn() => $this->isReadOnly())
                    ->before(function (HonorNonEkskur $record, ReplicateAction $action) {
                        if ($this->getSisaBudgetHonor() <= 0) {
                            Notification::make()
                                ->danger()
                                ->title('Duplikat Gagal')
                                ->body('Sisa budget honor sudah habis.')
                                ->send();
                            $action->cancel();
                        }
                    })
                    ->beforeReplicaSaved(function (HonorNonEkskur $replica) {
                        $sisa = $this->getSisaBudgetHonor();
                        $replica->bulan = now()->translatedFormat('F');
                        $replica->status_approval = StatusApprovalPencairanAnggaran::PENDING;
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
                    ->visible(fn($record) => $record->status_approval->isCanEdit())
                    // ->disabled(fn($record) => $this->isPastDeadline($record->bulan))
                    ->tooltip(function ($record) {
                        if ($this->isPastDeadline($record->bulan)) {
                            return 'Laporan honor hanya bisa disubmit sampai tanggal 10 bulan laporan';
                        }
                        return null;
                    })
                    ->action(function ($record, $livewire) {
                        $record->update([
                            'status_approval' => StatusApprovalPencairanAnggaran::DIAJUKAN_KE_FINANCE,
                            'submitted_at' => now(),
                            'approved_at' => null,
                            'rejected_at' => null,
                        ]);
                        $livewire->dispatch('refreshHonor');
                        Notification::make()
                            ->title('Laporan Honor Berhasil Disubmit')
                            ->success()
                            ->send();
                    }),
                Action::make('approve')
                    ->label('Approve')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalHeading('Approve Laporan Honor')
                    ->modalDescription('Apakah Anda yakin ingin meng-approve laporan honor ini?')
                    ->visible(fn($record) => auth()->user()->hasRole('KEUANGAN') && $record->status_approval === StatusApprovalPencairanAnggaran::DIAJUKAN_KE_FINANCE)
                    ->action(function ($record, $livewire) {
                        $record->update([
                            'status_approval' => StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE,
                            'approved_at' => now(),
                            'rejected_at' => null,
                        ]);
                        $livewire->dispatch('refreshHonor');
                        Notification::make()
                            ->title('Laporan Honor Berhasil Diapprove')
                            ->success()
                            ->send();
                    }),
                Action::make('reject')
                    ->label('Reject')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->modalHeading('Reject Laporan Honor')
                    ->visible(fn($record) => auth()->user()->hasRole('KEUANGAN') && $record->status_approval === StatusApprovalPencairanAnggaran::DIAJUKAN_KE_FINANCE)
                    ->schema([
                        Textarea::make('catatan')
                            ->label('Alasan Reject')
                            ->placeholder('Tuliskan alasan penolakan...')
                            ->rows(3)
                            ->required(),
                    ])
                    ->action(function ($record, array $data, $livewire) {
                        $record->update([
                            'status_approval' => StatusApprovalPencairanAnggaran::DIREJECT_FINANCE,
                            'rejected_at' => now(),
                            'approved_at' => null,
                        ]);
                        
                        $record->catatanRincianHonor()->create([
                            'catatan' => $data['catatan'],
                            'created_by' => auth()->id(),
                        ]);

                        $livewire->dispatch('refreshHonor');
                        Notification::make()
                            ->title('Laporan Honor Telah Direject')
                            ->danger()
                            ->send();
                    }),
            ]);
    }

    /**
     * Cek apakah sudah melewati tanggal 10 dari bulan laporan.
     * $bulan berupa nama bulan dalam bahasa Indonesia, misal "Januari", "Februari", dst.
     */
    private function isPastDeadline(string $bulan): bool
    {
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

    /**
     * Hitung sisa budget honor untuk ownerRecord.
     * Jika sedang edit ($currentRincianId ada), kecualikan record itu sendiri dari total terpakai.
     */
    private function getSisaBudgetHonor(?int $currentRincianId = null): float
    {
        $totalBudget = HonorariumHelper::totalBudget($this->ownerRecord);

        $query = HonorNonEkskur::where('id_tanggal_pelaksanaan_kegiatan', $this->ownerRecord->id);

        if ($currentRincianId) {
            $query->where('id', '!=', $currentRincianId);
        }

        $terpakai = $query->sum('jumlah_honor');

        return max(0, $totalBudget - $terpakai);
    }
}
