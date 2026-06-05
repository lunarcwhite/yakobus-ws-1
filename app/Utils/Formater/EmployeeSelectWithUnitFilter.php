<?php

namespace App\Utils\Formater;

use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;

class EmployeeSelectWithUnitFilter
{
    /**
     * Reusable premium select component that self-manages its own unit filtering.
     * Returns a single Select component equipped with unit-filtering suffix actions and indicators.
     */
    public static function make(
        string $employeeFieldName = 'id_employee',
        string $employeeLabel = 'Pegawai / Aktor',
        bool $employeeRequired = false,
        bool $defaultToCurrentUser = true
    ): Select {
        return Select::make($employeeFieldName)
            ->label($employeeLabel)
            ->hint(function (Get $get) use ($employeeFieldName) {
                $unit = $get($employeeFieldName . '_unit_filter');
                return $unit ? "Filter Unit: {$unit}" : "Klik icon funnel untuk filtering data";
            })
            ->hintIcon('heroicon-o-funnel')
            ->hintColor('info')
            ->suffixActions([
                Action::make('filterByUnit')
                    ->icon('heroicon-m-funnel')
                    ->tooltip('Filter berdasarkan Unit')
                    ->modalHeading('Filter Pegawai berdasarkan Unit')
                    ->modalWidth('sm')
                    ->schema(fn(Get $get) => [
                        Select::make('unit')
                            ->label('Pilih Unit')
                            ->options(fn() => \App\Models\Employee::whereNotNull('unit')->where('unit', '!=', '')->distinct()->pluck('unit', 'unit')->toArray())
                            ->placeholder('Semua Unit')
                            ->default($get($employeeFieldName . '_unit_filter'))
                    ])
                    ->action(function (array $data, Set $set) use ($employeeFieldName) {
                        $set($employeeFieldName . '_unit_filter', $data['unit'] ?? null);
                    }),
                Action::make('clearUnitFilter')
                    ->icon('heroicon-m-x-circle')
                    ->color('danger')
                    ->tooltip('Hapus Filter Unit')
                    ->visible(fn(Get $get) => $get($employeeFieldName . '_unit_filter') !== null)
                    ->action(function (Set $set) use ($employeeFieldName) {
                        $set($employeeFieldName . '_unit_filter', null);
                    })
            ])
            ->options(function (Get $get, Set $set, ?\Illuminate\Database\Eloquent\Model $record = null) use ($employeeFieldName) {
                // Check if we have already initialized the filter state
                $initialized = $get($employeeFieldName . '_unit_filter_initialized');

                if (!$initialized) {
                    // $defaultUnit = null;

                    // // 1. Coba ambil id_program_kerja dari form state (direct or ancestors)
                    // $idProgramKerja = $get('id_program_kerja')
                    //     ?? $get('../../id_program_kerja')
                    //     ?? $get('../../../id_program_kerja')
                    //     ?? $get('../../../../id_program_kerja');

                    // // 2. Jika tidak ada di form state, coba cari dari model record yang sedang aktif atau relasinya
                    // if (!$idProgramKerja && $record) {
                    //     if ($record instanceof \App\Models\TanggalPelaksanaanKegiatan) {
                    //         $idProgramKerja = $record->id_program_kerja;
                    //     } elseif ($record instanceof \App\Models\TanggalFrekuensiPelaksanaanProject) {
                    //         $idProgramKerja = $record->tanggalPelaksanaanKegiatan?->id_program_kerja;
                    //     } elseif (method_exists($record, 'programKerja') && $record->programKerja) {
                    //         $idProgramKerja = $record->programKerja->id;
                    //     } elseif (method_exists($record, 'tanggalPelaksanaanKegiatan') && $record->tanggalPelaksanaanKegiatan) {
                    //         $idProgramKerja = $record->tanggalPelaksanaanKegiatan->id_program_kerja;
                    //     } elseif (method_exists($record, 'tanggalFrekuensiPelaksanaanProject') && $record->tanggalFrekuensiPelaksanaanProject) {
                    //         $idProgramKerja = $record->tanggalFrekuensiPelaksanaanProject->tanggalPelaksanaanKegiatan?->id_program_kerja;
                    //     }
                    // }

                    // // 3. Fallback: Cari ID event/frekuensi dari form state dan query database
                    // if (!$idProgramKerja) {
                    //     $idEvent = $get('id_tanggal_pelaksanaan_kegiatan')
                    //         ?? $get('../../id_tanggal_pelaksanaan_kegiatan')
                    //         ?? $get('../../../id_tanggal_pelaksanaan_kegiatan')
                    //         ?? $get('id_tgl_event')
                    //         ?? $get('../../id_tgl_event')
                    //         ?? $get('../../../id_tgl_event');

                    //     if ($idEvent) {
                    //         $event = \App\Models\TanggalPelaksanaanKegiatan::find($idEvent);
                    //         if ($event) {
                    //             $idProgramKerja = $event->id_program_kerja;
                    //         }
                    //     }
                    // }

                    // if (!$idProgramKerja) {
                    //     $idFrekuensi = $get('id_tanggal_frekuensi_pelaksanaan_project')
                    //         ?? $get('../../id_tanggal_frekuensi_pelaksanaan_project')
                    //         ?? $get('../../../id_tanggal_frekuensi_pelaksanaan_project')
                    //         ?? $get('id_tgl_frekuensi')
                    //         ?? $get('../../id_tgl_frekuensi')
                    //         ?? $get('../../../id_tgl_frekuensi');

                    //     if ($idFrekuensi) {
                    //         $frekuensi = \App\Models\TanggalFrekuensiPelaksanaanProject::find($idFrekuensi);
                    //         if ($frekuensi) {
                    //             $idProgramKerja = $frekuensi->tanggalPelaksanaanKegiatan?->id_program_kerja;
                    //         }
                    //     }
                    // }

                    // if ($idProgramKerja) {
                    //     $proker = \App\Models\ProgramKerja::find($idProgramKerja);
                    //     $defaultUnit = $proker?->organization?->nama_organization;
                    // }

                    // if ($defaultUnit) {
                    //     $set($employeeFieldName . '_unit_filter', $defaultUnit);
                    // }

                    // Mark as initialized so this initialization code never runs again for this form session
                    $set($employeeFieldName . '_unit_filter_initialized', true);
                }

                $unit = $get($employeeFieldName . '_unit_filter');

                $query = \App\Models\Employee::query();
                if ($unit) {
                    $query->where('unit', $unit);
                }
                return $query->pluck('nama', 'id')->toArray();
            })
            ->searchable()
            ->preload()
            ->required($employeeRequired)
            ->default(function (?\Illuminate\Database\Eloquent\Model $record = null) use ($employeeFieldName, $defaultToCurrentUser) {
                if ($record && isset($record->$employeeFieldName) && $record->$employeeFieldName) {
                    return $record->$employeeFieldName;
                }

                if (!$defaultToCurrentUser) {
                    return null;
                }

                $user = auth()->user();
                if ($user?->hasRole(['PIC', 'PIC_EVENT'])) {
                    return $user->employee?->id;
                }

                return null;
            })
            ->live();
    }
}
