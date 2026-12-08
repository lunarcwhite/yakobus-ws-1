<?php

namespace App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\RelationManagers;

use App\Models\PenggunaanAnggaran;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Placeholder;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Table;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\SelectColumn;
use Filament\Tables\Columns\Summarizers\Summarizer;
use Filament\Schemas\Schema;
use Filament\Actions\CreateAction;
use Filament\Actions\EditAction;
use Filament\Actions\DeleteAction;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\HtmlString;
use Filament\Tables\Filters\SelectFilter;
use Filament\Actions\Action;
use Filament\Actions\ReplicateAction;
use Illuminate\Database\Eloquent\Builder;
use App\Utils\Formater\FormatAngkaJadiMataUang;

class PenggunaanAnggaranRelationManager extends RelationManager
{
    protected static string $relationship = 'penggunaanAnggaran';

    protected static ?string $title = 'Penggunaan Anggaran';

    public function isReadOnly(): bool
    {
        $user = auth()->user();
        if ($user?->hasRole('SUPER_ADMIN')) {
            return false;
        }

        if ($user?->employee && $user->employee->id == $this->ownerRecord->id_employee) {
            return false;
        }

        return true;
    }

    public static function getTabComponent(Model $ownerRecord, string $pageClass): Tab
    {
        return Tab::make('Penggunaan Anggaran')
            ->icon('heroicon-o-banknotes');
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Placeholder::make('info_pencairan')
                    ->label('Informasi Pencairan yang Disetujui (Approved)')
                    ->content(function ($livewire) {
                        $pencairans = $livewire->getOwnerRecord()->pengajuanPencairanAnggaran()
                            ->where('pengajuan_pencairan_anggarans.status_approval', \App\Enums\StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE)
                            ->with(['rincianItemPencairanAnggaran.anggaranProgramKerja.itemAnggaran'])
                            ->get();

                        if ($pencairans->isEmpty()) {
                            return 'Belum ada pencairan anggaran yang disetujui untuk event ini.';
                        }

                        $html = '<div style="display: flex; flex-direction: column; gap: 16px;">';
                        foreach ($pencairans as $p) {
                            $total = 'Rp ' . number_format($p->total_pencairan, 0, ',', '.');
                            $ket = $p->keterangan_kebutuhan_anggaran ?: 'Tanpa keterangan utama';
                            $tgl = $p->tanggal_dibutuhkan ? \Carbon\Carbon::parse($p->tanggal_dibutuhkan)->translatedFormat('d M Y') : '-';

                            $html .= "<div style='padding: 12px; border: 1px solid #e5e7eb; border-radius: 8px; background-color: #f9fafb;'>";
                            $html .= "<div style='display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px;'>";
                            $html .= "<span style='font-weight: 700; font-size: 1.125rem; color: #16a34a;'>{$total}</span>";
                            $html .= "<span style='font-size: 0.75rem; color: #6b7280;'>Dibutuhkan: {$tgl}</span>";
                            $html .= "</div>";
                            $html .= "<div style='font-size: 0.875rem; font-weight: 500; margin-bottom: 8px;'>Keterangan: <span style='color: #4b5563;'>{$ket}</span></div>";

                            if ($p->rincianItemPencairanAnggaran->isNotEmpty()) {
                                $html .= "<div style='margin-top: 8px; border-top: 1px solid #e5e7eb; padding-top: 8px;'>";
                                $html .= "<div style='font-size: 0.75rem; font-weight: 600; color: #6b7280; margin-bottom: 4px;'>Rincian Item Pencairan:</div>";
                                $html .= "<ul style='list-style-type: disc; padding-left: 20px; font-size: 0.75rem; color: #4b5563; margin: 0;'>";
                                foreach ($p->rincianItemPencairanAnggaran as $item) {
                                    $itemTotal = 'Rp ' . number_format($item->jumlah_pengajuan, 0, ',', '.');
                                    $itemName = $item->anggaranProgramKerja?->itemAnggaran?->nama_item_anggaran ?? 'Item';
                                    $itemDesc = $item->keterangan ? " ({$item->keterangan})" : "";
                                    $html .= "<li style='margin-bottom: 4px;'><strong>{$itemName}</strong>: {$itemTotal}{$itemDesc}</li>";
                                }
                                $html .= "</ul>";
                                $html .= "</div>";
                            }
                            $html .= "</div>";
                        }
                        $html .= '</div>';

                        return new HtmlString($html);
                    })
                    ->columnSpanFull(),

                Select::make('preset_pencairan')
                    ->label('Salin data dari Pencairan Budget')
                    ->options(function ($livewire) {
                        return $livewire->getOwnerRecord()->pengajuanPencairanAnggaran()
                            ->where('pengajuan_pencairan_anggarans.status_approval', \App\Enums\StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE)
                            ->get()
                            ->mapWithKeys(function ($p) {
                                $itemsSummary = $p->rincianItemPencairanAnggaran->map(function ($detail) {
                                    return $detail->anggaranProgramKerja?->itemAnggaran?->nama_item_anggaran ?? 'Item';
                                })->unique()->implode(', ');

                                $label = 'Rp ' . number_format($p->total_pencairan, 0, ',', '.') . ' - ';
                                if (!empty($p->keterangan_kebutuhan_anggaran)) {
                                    $label .= $p->keterangan_kebutuhan_anggaran;
                                } elseif (!empty($itemsSummary)) {
                                    $label .= "[{$itemsSummary}]";
                                } else {
                                    $label .= '(Tanpa keterangan)';
                                }
                                return [$p->id => $label];
                            })
                            ->toArray();
                    })
                    ->searchable()
                    ->live()
                    ->afterStateUpdated(function ($state, callable $set) {
                        $pencairan = \App\Models\PengajuanPencairanAnggaran::find($state);
                        if ($pencairan) {
                            $set('harga_satuan', $pencairan->total_pencairan);
                            $set('kuantitas', 1);
                            $set('frekuensi', 1);
                            $set('volume', 1);
                        }
                    })
                    ->dehydrated(false)
                    ->columnSpanFull(),

                Select::make('jenis_pembayaran')
                    ->options([
                        'Cash' => 'Cash',
                        'Transfer' => 'Transfer',
                    ])
                    ->required(),
                Select::make('id_nota_penggunaan_anggaran')
                    ->label('Nota Penggunaan Budget')
                    ->options(fn($livewire) => \App\Models\NotaPenggunaanAnggaran::where('id_tanggal_frekuensi_pelaksanaan_project', $livewire->getOwnerRecord()->id)->pluck('nama_nota', 'id')->toArray())
                    ->searchable()
                    ->preload(),
                Select::make('id_item_anggaran')
                    ->relationship('itemAnggaran', 'nama_item_anggaran')
                    ->required()
                    ->searchable()
                    ->preload()
                    ->live()
                    ->afterStateUpdated(function ($state, callable $set) {
                        $item = \App\Models\ItemAnggaran::find($state);
                        if ($item) {
                            $set('harga_satuan', $item->budget_item_anggaran ?? 0);
                            $set('kuantitas', 1);
                            $set('id_satuan_kuantitas', $item->kategoriItemAnggaran->id_satuan_kuantitas ?? null);
                            $set('frekuensi', 1);
                            $set('id_satuan_frekuensi', $item->kategoriItemAnggaran->id_satuan_frekuensi ?? null);
                            $set('volume', 1);
                            $set('id_satuan_volume', $item->kategoriItemAnggaran->id_satuan_volume ?? null);
                        }
                    }),
                TextInput::make('kuantitas')
                    ->numeric()
                    ->default(1),
                Select::make('id_satuan_kuantitas')
                    ->relationship('satuanKuantitas', 'satuan_kuantitas')
                    ->searchable()
                    ->preload(),
                TextInput::make('frekuensi')
                    ->numeric()
                    ->default(1),
                Select::make('id_satuan_frekuensi')
                    ->relationship('satuanFrekuensi', 'satuan_frekuensi')
                    ->searchable()
                    ->preload(),
                TextInput::make('volume')
                    ->numeric()
                    ->default(1),
                Select::make('id_satuan_volume')
                    ->relationship('satuanVolume', 'satuan_volume')
                    ->searchable()
                    ->preload(),
                TextInput::make('harga_satuan')
                    ->moneyInput()
                    ->rules(['nullable', 'numeric'])
                    ->default(0),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn(Builder $query) => $query->with('notaPenggunaanAnggaran'))
            ->recordTitleAttribute('jenis_pembayaran')
            ->columns([
                TextColumn::make('tanggal_event')
                    ->label('Tanggal Event')
                    ->state(fn() => \Illuminate\Support\Carbon::parse($this->getOwnerRecord()->tanggal_mulai)->translatedFormat('d M Y')),
                SelectColumn::make('id_nota_penggunaan_anggaran')
                    ->label('Nota')
                    ->options(fn($livewire) => \App\Models\NotaPenggunaanAnggaran::where('id_tanggal_frekuensi_pelaksanaan_project', $livewire->getOwnerRecord()->id)->pluck('nama_nota', 'id')->toArray())
                    ->disabled(fn() => $this->isReadOnly()),
                SelectColumn::make('jenis_pembayaran')
                    ->label('Jenis Pembayaran')
                    ->options([
                        'Cash' => 'Cash',
                        'Transfer' => 'Transfer',
                    ])
                    ->disabled(fn() => $this->isReadOnly()),
                SelectColumn::make('id_item_anggaran')
                    ->label('Budget Item')
                    ->options(fn() => \App\Models\ItemAnggaran::pluck('nama_item_anggaran', 'id')->toArray())
                    ->searchable()
                    ->disabled(fn() => $this->isReadOnly()),
                TextColumn::make('kuantitas')
                    ->label('Kuantitas'),
                SelectColumn::make('id_satuan_kuantitas')
                    ->label('Satuan Kuantitas')
                    ->options(fn() => \App\Models\SatuanKuantitas::pluck('satuan_kuantitas', 'id')->toArray())
                    ->disabled(fn() => $this->isReadOnly()),
                TextColumn::make('frekuensi')
                    ->label('Freq'),
                SelectColumn::make('id_satuan_frekuensi')
                    ->label('Satuan Freq')
                    ->options(fn() => \App\Models\SatuanFrekuensi::pluck('satuan_frekuensi', 'id')->toArray())
                    ->disabled(fn() => $this->isReadOnly()),
                TextColumn::make('volume')
                    ->label('Vol'),
                SelectColumn::make('id_satuan_volume')
                    ->label('Satuan Vol')
                    ->options(fn() => \App\Models\SatuanVolume::pluck('satuan_volume', 'id')->toArray())
                    ->disabled(fn() => $this->isReadOnly()),
                TextColumn::make('harga_satuan')
                    ->label('Harga satuan')
                    ->money('IDR', locale: 'id'),
                TextColumn::make('jumlah')
                    ->label('Jumlah')
                    ->money('IDR', locale: 'id')
                    ->alignRight()
                    ->summarize(
                        Summarizer::make()
                            ->html()
                            ->using(function (\Illuminate\Database\Query\Builder $query) {
                                $totalPenggunaan = (float) $query->sum('jumlah');
                                $owner = $this->getOwnerRecord();
                                $totalPengajuan = $owner->pengajuanPencairanAnggaran()
                                    ->where('pengajuan_pencairan_anggarans.status_approval', \App\Enums\StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE)
                                    ->sum('total_pencairan');
                                $sisaAnggaran = $totalPengajuan - $totalPenggunaan;

                                $formatPengajuan = FormatAngkaJadiMataUang::rupiah($totalPengajuan, maxPrecision: 5);
                                $formatPenggunaan = FormatAngkaJadiMataUang::rupiah($totalPenggunaan, maxPrecision: 5);
                                $formatSisa = FormatAngkaJadiMataUang::rupiah($sisaAnggaran, maxPrecision: 5);

                                $sisaColor = $sisaAnggaran >= 0 ? '#16a34a' : '#dc2626';

                                return new HtmlString("
                                    <div style='display: grid; grid-template-columns: auto 1fr; gap: 8px; text-align: left; font-size: 0.875rem; line-height: 1.5; padding: 4px 0;'>
                                        <div style='font-weight: 600; min-width: 180px;'>Jumlah Pengajuan : </div>
                                        <div style='text-align: right;'>{$formatPengajuan}</div>
                                        <div style='font-weight: 600; min-width: 180px; border-top: 1px solid #e5e7eb; padding-top: 4px;'>Total Penggunaan Anggaran : </div>
                                        <div style='text-align: right; border-top: 1px solid #e5e7eb; padding-top: 4px;'>{$formatPenggunaan}</div>
                                        <div style='font-weight: 600; min-width: 180px; border-top: 1px solid #e5e7eb; padding-top: 4px;'>Sisa Anggaran : </div>
                                        <div style='text-align: right; font-weight: 700; color: {$sisaColor}; border-top: 1px solid #e5e7eb; padding-top: 4px;'>{$formatSisa}</div>
                                    </div>
                                ");
                            })
                    ),
            ])
            ->tap(fn (Table $table) => \App\Filament\Tables\TableReadability::apply(
                $table,
            ))
            ->filters([
                SelectFilter::make('id_nota_penggunaan_anggaran')
                    ->label('Filter Berdasarkan Nota')
                    ->options(fn($livewire) => \App\Models\NotaPenggunaanAnggaran::where('id_tanggal_frekuensi_pelaksanaan_project', $livewire->getOwnerRecord()->id)->pluck('nama_nota', 'id')->toArray()),
            ])
            ->headerActions([
                CreateAction::make()->visible(fn() => !$this->isReadOnly()),
            ])
            ->recordActions([
                Action::make('lihat_nota')
                    ->label('Lihat Nota')
                    ->icon('heroicon-o-document-magnifying-glass')
                    ->color('info')
                    ->modalHeading(fn($record) => 'Preview Nota: ' . ($record->notaPenggunaanAnggaran?->nama_nota ?? 'Lampiran'))
                    ->modalWidth('4xl')
                    ->modalContent(fn($record) => view('filament.components.attachment-preview', [
                        'url' => $record->notaPenggunaanAnggaran?->attachment ? \Illuminate\Support\Facades\Storage::disk('public')->url($record->notaPenggunaanAnggaran->attachment) : null,
                        'title' => $record->notaPenggunaanAnggaran?->nama_nota,
                    ]))
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Tutup')
                    ->visible(fn($record) => $record->notaPenggunaanAnggaran?->attachment !== null),
                ReplicateAction::make()
                    ->visible(fn() => !$this->isReadOnly()),
                EditAction::make()
                    ->label('Ubah Penggunaan')
                    ->modalSubmitActionLabel('Simpan')
                    ->visible(fn() => !$this->isReadOnly())
                    ->before(function (Model $record): void {
                        abort_unless(auth()->check(), 403);
                        $this->getOwnerRecord()->refresh();
                        abort_if($this->isReadOnly(), 403);
                        $record->refresh();
                        abort_unless($this->getRelationship()->whereKey($record->getKey())->exists(), 403);
                    }),
                DeleteAction::make()->visible(fn() => !$this->isReadOnly()),
            ]);
    }
}
