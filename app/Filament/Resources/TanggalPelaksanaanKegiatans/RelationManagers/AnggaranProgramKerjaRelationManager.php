<?php

namespace App\Filament\Resources\TanggalPelaksanaanKegiatans\RelationManagers;

use Filament\Actions\AssociateAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\DissociateAction;
use Filament\Actions\DissociateBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Columns\Summarizers\Summarizer;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Grouping\Group;
use Filament\Tables\Table;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class AnggaranProgramKerjaRelationManager extends RelationManager
{
    protected static string $relationship = 'anggaranProgramKerja';

    protected static ?string $pluralModelLabel = 'Event Budget';

    protected static ?string $pluralLabel = 'Event Budget';

    protected static ?string $title = 'Event Budget';

    protected static ?string $label = 'Event Budget';

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return auth()->user()->hasRole(['SUPER_ADMIN', 'KEUANGAN']);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('id_program_kerja')
                    ->required()
                    ->numeric(),
                TextInput::make('id_item_anggaran')
                    ->required()
                    ->numeric(),
                Textarea::make('keterangan')
                    ->columnSpanFull(),
                TextInput::make('q1_kuantitas')
                    ->numeric(),
                TextInput::make('q2_frekuensi')
                    ->numeric(),
                TextInput::make('q3_volume')
                    ->numeric(),
                TextInput::make('harga_satuan')
                    ->numeric(),
                TextInput::make('id_satuan_kuantitas')
                    ->numeric(),
                TextInput::make('id_satuan_frekuensi')
                    ->numeric(),
                TextInput::make('id_satuan_volume')
                    ->numeric(),
                TextInput::make('id_sumber_dana')
                    ->numeric(),
                TextInput::make('input_phase')
                    ->required()
                    ->default('Desain'),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('itemAnggaran.nama_item_anggaran')
            ->groups([
                Group::make('itemAnggaran.kategoriItemAnggaran.nama_kategori_item_anggaran')
                    ->collapsible()
                    ->label('Kategori budget item'),
            ])
            ->defaultGroup('itemAnggaran.kategoriItemAnggaran.nama_kategori_item_anggaran')
            ->columns([
                TextColumn::make('itemAnggaran.nama_item_anggaran')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('keterangan')
                    ->wrap(),
                TextColumn::make('q1_kuantitas')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('satuanKuantitas.satuan_kuantitas')
                    ->sortable(),
                TextColumn::make('q2_frekuensi')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('satuanFrekuensi.satuan_frekuensi')
                    ->sortable(),
                TextColumn::make('q3_volume')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('satuanVolume.satuan_volume')
                    ->sortable(),
                TextColumn::make('harga_satuan')
                    ->money('IDR', locale: 'id')
                    ->sortable(),
                TextColumn::make('sumberDana.sumber_dana')
                    ->sortable(),
                TextColumn::make('total_budget_line')
                    ->money('IDR', locale: 'id')
                    ->sortable()
                    ->summarize(
                        Summarizer::make()
                            ->money('IDR', locale: 'id')
                            ->using(function (Builder $query) {
                                return $query->sum(
                                    DB::raw('
                        COALESCE(q1_kuantitas,1) *
                        COALESCE(q2_frekuensi,1) *
                        COALESCE(q3_volume,1) *
                        COALESCE(harga_satuan,0)
                    ')
                                );
                            })
                    ),
            ])
            ->filters([
                //
            ])
            ->headerActions([
                CreateAction::make(),
                AssociateAction::make(),
            ])
            ->recordActions([
                EditAction::make(),
                DissociateAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DissociateBulkAction::make(),
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
