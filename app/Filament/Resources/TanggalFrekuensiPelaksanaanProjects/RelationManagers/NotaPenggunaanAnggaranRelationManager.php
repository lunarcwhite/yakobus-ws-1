<?php

namespace App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\RelationManagers;

use App\Models\NotaPenggunaanAnggaran;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\FileUpload;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Table;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Actions\Action;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\HtmlString;
use Filament\Schemas\Schema;
use Filament\Actions\CreateAction;
use Filament\Actions\EditAction;
use Filament\Actions\DeleteAction;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class NotaPenggunaanAnggaranRelationManager extends RelationManager
{
    protected static string $relationship = 'notaPenggunaanAnggaran';

    protected static ?string $title = 'Nota Penggunaan Anggaran';

    public function isReadOnly(): bool
    {
        if (auth()->user()->employee && (auth()->user()->employee->id == $this->ownerRecord->id_employee || auth()->user()->hasRole('SUPER_ADMIN'))) {
            return false;
        }
        return true;
    }

    public static function getTabComponent(Model $ownerRecord, string $pageClass): Tab
    {
        return Tab::make('Nota Penggunaan Anggaran')
            ->icon('heroicon-o-document-text');
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->schema([
                TextInput::make('nama_nota')
                    ->helperText('Rekomendasi Format Penamaan: NOTA/KWITANSI (nomor nota/kwitansi) - (NAMA VENDOR/TOKO). Contoh : Nota 1 - Toko Angkasa')
                    ->required()
                    ->maxLength(255),
                Textarea::make('deskripsi')
                    ->maxLength(65535)
                    ->columnSpanFull(),
                FileUpload::make('attachment')
                    ->label('Lampiran Nota')
                    ->disk('public')
                    ->directory('nota-attachments')
                    ->required()
                    ->openable()
                    ->downloadable()
                    ->columnSpanFull(),
                Select::make('kategoriItemAnggaran')
                    ->label('Kategori Item Budget Terkait')
                    ->relationship('kategoriItemAnggaran', 'nama_kategori_item_anggaran')
                    ->multiple()
                    ->preload()
                    ->searchable()
                    ->columnSpanFull(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('nama_nota')
            ->modifyQueryUsing(fn(Builder $query) => $query->with([
                'kategoriItemAnggaran',
                'penggunaanAnggaran.itemAnggaran',
            ]))
            ->columns([
                TextColumn::make('nama_nota')
                    ->label('Nama Nota/Kwitansi')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('deskripsi')
                    ->label('Deskripsi')
                    ->multiLineFormat()
                    ->searchable(),
                TextColumn::make('kategoriItemAnggaran.nama_kategori_item_anggaran')
                    ->label('Kategori Item Terkait')
                    ->badge()
                    ->separator(', '),
                TextColumn::make('penggunaan_anggaran_summary')
                    ->label('Item Penggunaan Terkait')
                    ->state(function ($record) {
                        return $record->penggunaanAnggaran->map(function ($penggunaan) {
                            $namaItem = $penggunaan->itemAnggaran?->nama_item_anggaran ?? 'Item';
                            $jumlah = 'Rp ' . number_format($penggunaan->jumlah, 0, ',', '.');
                            return "{$namaItem} ({$jumlah})";
                        })->toArray();
                    })
                    ->badge()
                    ->color('info')
                    ->listWithLineBreaks(),
                ImageColumn::make('attachment')
                    ->label('Attachment')
                    ->disk('public')
                    ->defaultImageUrl(function ($record) {
                        if (!$record || !$record->attachment) {
                            return '/images/default-doc.png';
                        }
                        $ext = strtolower(pathinfo($record->attachment, PATHINFO_EXTENSION));
                        $imageExtensions = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg'];
                        if (!in_array($ext, $imageExtensions)) {
                            return '/images/default-doc.png';
                        }
                        return null;
                    })
                    ->square()
                    ->action(
                        Action::make('previewAttachment')
                            ->modalHeading(fn($record) => 'Preview Attachment: ' . $record->nama_nota)
                            ->modalWidth('4xl')
                            ->modalContent(function ($record) {
                                if (!$record || !$record->attachment) {
                                    return new HtmlString('<div class="p-6 text-center text-gray-500">Tidak ada file attachment.</div>');
                                }

                                return view('filament.components.attachment-preview', [
                                    'url' => Storage::disk('public')->url($record->attachment),
                                    'title' => $record->nama_nota,
                                ]);
                            })
                            ->modalSubmitAction(false)
                            ->modalCancelActionLabel('Tutup')
                    ),
            ])
            ->tap(fn (Table $table) => \App\Filament\Tables\TableReadability::apply(
                $table,
                textColumns: [
                    'nama_nota',
                    'deskripsi',
                ],
            ))
            ->filters([])
            ->headerActions([
                CreateAction::make()->visible(fn() => !$this->isReadOnly()),
            ])
            ->recordActions([
                EditAction::make()->visible(fn() => !$this->isReadOnly()),
                DeleteAction::make()->visible(fn() => !$this->isReadOnly()),
            ]);
    }
}
