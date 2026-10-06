<?php

namespace App\Filament\Actions;

use App\Models\Darci;
use App\Models\Employee;
use App\Models\Organization;
use App\Models\Peran;
use App\Models\ProgramKerja;
use App\Services\CreateUserForEmployee;
use App\Slug\PicProject;
use Filament\Actions\Action;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Group;
use Illuminate\Support\Facades\DB;

class UpdateRaciAction
{
    public static function make(): Action
    {
        $accountableId = Darci::where('darci', 'Accountable')->value('id');

        return Action::make('update_raci')
            ->label('Update RACI')
            ->icon('heroicon-o-user-group')
            ->color('warning')
            ->modalHeading('Update Data RACI')
            ->modalWidth('4xl')
            ->visible(fn() => auth()->user()?->hasRole(['SUPER_ADMIN', 'KEPALA_UNIT']))
            ->fillForm(function (ProgramKerja $record): array {
                return [
                    'aktor' => $record->aktor()
                        ->orderBy('id')
                        ->get()
                        ->map(fn($a) => collect($a)->only([
                            'id',
                            'id_employee',
                            'id_darci',
                            'id_peran',
                            'unit_bagian_terkait',
                            'keterangan',
                        ])->all())
                        ->all(),
                ];
            })
            ->schema([
                Repeater::make('aktor')
                    ->label('Aktor')
                    ->hiddenLabel()
                    ->addActionLabel('Tambah RACI')
                    ->itemNumbers()
                    ->schema([
                        Hidden::make('id'),
                        Group::make()
                            ->schema([
                                Select::make('id_employee')
                                    ->label('Nama')
                                    ->options(Employee::query()->pluck('nama', 'id'))
                                    ->searchable()
                                    ->preload(),
                                Select::make('id_darci')
                                    ->label('RACI')
                                    ->options(Darci::pluck('darci', 'id'))
                                    ->searchable(),
                                TextInput::make('unit_bagian_terkait')
                                    ->label('Unit/Division terkait')
                                    ->suffixAction(
                                        Action::make('pickOrganization')
                                            ->icon('heroicon-o-building-office-2')
                                            ->modalHeading('Pilih unit/division')
                                            ->modalSubmitActionLabel('Pilih')
                                            ->modalWidth('lg')
                                            ->schema([
                                                Select::make('organization_id')
                                                    ->label('Pilih unit/division')
                                                    ->options(
                                                        Organization::where('nama_organization', '!=', 'SUPER_ADMIN')
                                                            ->pluck('nama_organization', 'id')
                                                            ->toArray()
                                                    )
                                                    ->searchable(),
                                            ])
                                            ->action(function (array $data, callable $set) {
                                                $org = Organization::find($data['organization_id']);
                                                if ($org) {
                                                    $set('unit_bagian_terkait', $org->nama_organization);
                                                }
                                            })
                                    ),
                            ])->columns(3),
                        Select::make('id_peran')
                            ->label('Peran')
                            ->options(Peran::pluck('peran', 'id'))
                            ->searchable(),
                        TextInput::make('keterangan')
                            ->label('Keterangan')
                            ->placeholder('Opsional'),
                    ])
                    ->deleteAction(
                        fn(Action $action) => $action->hidden(function (array $arguments, Repeater $component) use ($accountableId) {
                            $items = $component->getState() ?? [];
                            $item = $items[$arguments['item']] ?? null;

                            // Cegah hapus baris Accountable (integritas RACI)
                            return $item && ($item['id_darci'] ?? null) == $accountableId;
                        })
                    ),
            ])
            ->action(function (ProgramKerja $record, array $data) use ($accountableId) {
                DB::transaction(function () use ($record, $data, $accountableId) {
                    $existingIds = $record->aktor()->pluck('id')->all();
                    $submittedIds = [];
                    $picRoleId = PicProject::getId();

                    foreach ($data['aktor'] ?? [] as $item) {
                        $payload = [
                            'id_employee' => $item['id_employee'] ?: null,
                            'id_darci' => $item['id_darci'] ?: null,
                            'id_peran' => $item['id_peran'] ?: null,
                            'unit_bagian_terkait' => $item['unit_bagian_terkait'] ?? null,
                            'keterangan' => $item['keterangan'] ?? null,
                        ];

                        if (! empty($item['id'])) {
                            $submittedIds[] = $item['id'];
                            $record->aktor()->where('id', $item['id'])->update($payload);
                        } else {
                            $record->aktor()->create($payload);
                        }

                        $isPicProject = false;
                        if (! empty($item['id_peran'])) {
                            $isPicProject = ($picRoleId && (int) $item['id_peran'] === (int) $picRoleId)
                                || (Peran::where('id', $item['id_peran'])->value('peran') === 'PIC Project');
                        }

                        if ($isPicProject && ! empty($item['id_employee'])) {
                            app(CreateUserForEmployee::class)->execute((int) $item['id_employee']);
                        }
                    }

                    // Hapus yang dihapus dari UI, kecuali Accountable (guard ganda)
                    $toDelete = array_values(array_diff($existingIds, $submittedIds));
                    if ($toDelete) {
                        $record->aktor()
                            ->whereIn('id', $toDelete)
                            ->when($accountableId, fn($q) => $q->where('id_darci', '!=', $accountableId))
                            ->delete();
                    }
                });

                Notification::make()
                    ->success()
                    ->title('Data RACI berhasil diperbarui')
                    ->send();
            });
    }
}
