<?php

namespace App\Filament\Resources\AnggaranProgramKerjas\Tables;

use App\Enums\StatusApproval;
use App\Filament\Components\Fields\StatusKepemilikanText;
use App\Utils\Budget\DisplayBudgetProjectHelper;
use App\Utils\Budget\PlafonBadgeHelper;
use App\Models\AnggaranProgramKerja;
use App\Models\ProgramKerja;
use App\Utils\Formater\FormatAngkaJadiMataUang;
use App\Utils\Database\QueryUtils;
use App\Utils\Budget\BudgetStat;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\HtmlString;
use App\Filament\Actions\SetMaximumBudgetAction;

class AnggaranProgramKerjasTable
{
    public static function configure(Table $table): Table
    {
        $user = auth()->user();

        return $table
            ->query(
                QueryUtils::applyAccessControl(ProgramKerja::query()->with('anggaranProgramKerja')->orderBy('nama_program_kerja', 'asc'), null)
            )
            ->description(fn() => new HtmlString(
                FormatAngkaJadiMataUang::rupiahHtml(
                    amount: BudgetStat::getGrandTotalOwnerUnit([
                        'organization_id' => $user->hasRole(['PLH', 'SUPER_ADMIN'])
                            ? null
                            : $user->organizationId(),
                    ]),
                    label: $user->hasRole(['PLH', 'SUPER_ADMIN'])
                        ? 'Total Budget Seluruh Unit'
                        : 'Total Budget ' . ($user->unitName() ?? 'Unit'),
                )
                    . "<div style='margin-top:6px;'>"
                    . (PlafonBadgeHelper::make($user->organizationId())?->toHtml() ?? '')
                    . "</div>"
            ))
            ->columns([
                StatusKepemilikanText::textColumn($user),
                TextColumn::make('nama_program_kerja')
                    ->label('Project')
                    ->searchable()
                    ->wrap()
                    ->sortable(),
                TextColumn::make('anggaran_project')
                    ->getStateUsing(fn(ProgramKerja $record) => DisplayBudgetProjectHelper::make($record->id))
                    ->money('IDR')
                    ->label('Budget')
                    ->html()
                    ->default(0)
                    ->sortable(),
                TextColumn::make('max_anggaran')
                    ->label('Max budget')
                    ->money('IDR', locale: 'id')
                    ->sortable(),
                TextColumn::make('status_approval')
                    ->label('Status approval')
                    ->badge() // Made this a badge too for consistency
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
            ->filters([
                //
            ])
            // ->recordUrl(function ($record) {
            //     $anggaranId = AnggaranProgramKerja::where('id_program_kerja', $record->id)->value('id');

            //     return $anggaranId ? route('filament.admin.resources.anggaran-program-kerjas.view', ['record' => $anggaranId]) : null;
            // })
            ->recordUrl(null)

            ->recordActions([
                SetMaximumBudgetAction::make($user),
                Action::make('Buat')
                    ->label('Buat budget')
                    ->icon('heroicon-m-pencil')
                    ->color('info')
                    ->url(
                        fn($record) => route('filament.admin.resources.anggaran-program-kerjas.create', [
                            'record' => $record->id,
                        ]),
                    )
                    ->visible(
                        fn($record) =>
                        is_null(AnggaranProgramKerja::where('id_program_kerja', $record->id)->value('id'))
                            && ((in_array($record->id_organization, auth()->user()->organizationIds()) && auth()->user()->hasRole('UNIT')) || auth()->user()->hasRole('PIC'))
                    )
                    ->hidden(
                        fn($record) => in_array(
                            $record->status_approval,
                            StatusApproval::hiddenForEditable()
                        )
                    ),
                // ViewAction::make()
                //     ->url(
                //         fn($record) => route('filament.admin.resources.anggaran-program-kerjas.view', [
                //             'record' => AnggaranProgramKerja::where('id_program_kerja', $record->id)->value('id'),
                //         ]),
                //     )
                //     ->visible(fn($record) => ! is_null(AnggaranProgramKerja::where('id_program_kerja', $record->id)->value('id'))),

                EditAction::make('editAnggaran') // Good practice to give unique names if multiple EditActions exist
                    ->label('Ubah budget')
                    ->icon('heroicon-m-banknotes')
                    ->url(fn($record) => route('filament.admin.resources.anggaran-program-kerjas.edit', [
                        'record' => AnggaranProgramKerja::where('id_program_kerja', $record->id)->value('id'),
                    ]))
                    ->visible(
                        fn($record) =>
                        // 1. OWNERSHIP CHECK: Only the Unit that owns the program can edit
                        (in_array($record->id_organization, auth()->user()->organizationIds()) || auth()->user()->hasRole('PIC'))
                            // 2. EXISTING CHECK: Only show if the Anggaran record actually exists
                            && ! is_null(AnggaranProgramKerja::where('id_program_kerja', $record->id)->value('id'))
                    )
                    ->hidden(
                        fn($record) => in_array(
                            $record->status_approval,
                            StatusApproval::hiddenForEditable()
                        )
                    ),
            ])
            ->toolbarActions([
                // BulkActionGroup::make([
                //     DeleteBulkAction::make(),
                // ]),
            ])
            ->allowDuplicates(false);
    }
}
