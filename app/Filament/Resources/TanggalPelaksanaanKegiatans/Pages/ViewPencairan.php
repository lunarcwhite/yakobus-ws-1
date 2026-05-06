<?php

namespace App\Filament\Resources\TanggalPelaksanaanKegiatans\Pages;

use App\Filament\Resources\TanggalPelaksanaanKegiatans\RelationManagers\PengajuanPencairanAnggaranRelationManager;
use App\Filament\Resources\TanggalPelaksanaanKegiatans\TanggalPelaksanaanKegiatanResource;
use Filament\Actions\EditAction;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Model;

class ViewPencairan extends ViewRecord
{
    protected static string $resource = TanggalPelaksanaanKegiatanResource::class;

    public function getRecord(): Model
    {
        $record = parent::getRecord();
        return $record;
    }

    protected function getAllRelationManagers(): array
    {
        return [
            'pencairan-anggaran' => PengajuanPencairanAnggaranRelationManager::class,
        ];
    }

    public function infolist(Schema $schema): Schema
    {
        return $schema
            ->components([
                Grid::make()
                    ->schema([
                        TextEntry::make('tes')
                            ->default('tes')
                    ])
                    ->columns(3)
            ]);
    }
}
