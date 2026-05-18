<?php

namespace App\Filament\Resources\TanggalPelaksanaanKegiatans\RelationManagers;

use App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\TanggalFrekuensiPelaksanaanProjectResource;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\TimePicker;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use App\Enums\StatusApprovalProposal;
use App\Enums\StatusFrekuensi;
use App\Enums\StatusPerencanaan;
use Illuminate\Support\Facades\Auth;

class TanggalFrekuensiPelaksanaanProjectRelationManager extends RelationManager
{
    protected static string $relationship = 'tanggalFrekuensiPelaksanaanProject';

    protected static ?string $title = 'Perencanaan berulang';

    protected $listeners = [
        'proposalCreated' => 'isReadOnly',
    ];

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return in_array($ownerRecord->frekuensi, [
            StatusFrekuensi::Bulanan,
            StatusFrekuensi::Bulan2,
            StatusFrekuensi::Kuartal,
        ]) && Auth::user()->hasRole(['PIC', 'PIC_EVENT', 'SUPER_ADMIN']);
    }

    public function isReadOnly(): bool
    {
        if (auth()->user()->hasRole('PIC')) {
            return false;
        }

        return true;
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                DatePicker::make('tanggal_mulai'),
                DatePicker::make('tanggal_selesai'),
                TimePicker::make('jam_mulai'),
                TimePicker::make('jam_selesai'),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('tanggal_mulai')
            ->modifyQueryUsing(function (Builder $query) {
                $firstId = $query->clone()->orderBy('id')->value('id');

                $query->where('id', '!=', $firstId);
            })
            ->striped()
            ->columns([
                TextColumn::make('tanggal_mulai')
                    ->date('d M Y')
                    ->sortable(),
                TextColumn::make('tanggal_selesai')
                    ->date('d M Y')
                    ->sortable(),
                TextColumn::make('jam_mulai')
                    ->time()
                    ->sortable(),
                TextColumn::make('jam_selesai')
                    ->time()
                    ->sortable(),
                TextColumn::make('status_perencanaan')
                    ->label('Status Perencanaan')
                    ->badge()
                    ->color(fn ($state) => $state?->getColor() ?? 'gray')
                    ->formatStateUsing(fn ($state) => $state?->getLabel() ?? 'Belum Diajukan')
                    ->sortable(),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            // ->filters([
            //     //
            // ])
            // ->headerActions([
            //     CreateAction::make(),
            //     AssociateAction::make(),
            // ])
            ->recordActions([
                Action::make('lihat_perencanaan')
                    ->button()
                    ->color('info')
                    ->label('Lihat perencanaan')
                    ->url(fn($record) => TanggalFrekuensiPelaksanaanProjectResource::getUrl('view', [
                        'record' => $record,
                    ])),
                // DissociateAction::make(),
                // DeleteAction::make(),
            ]);
        // ->toolbarActions([
        //     BulkActionGroup::make([
        //         DissociateBulkAction::make(),
        //         DeleteBulkAction::make(),
        //     ]),
        // ]);
    }
}
