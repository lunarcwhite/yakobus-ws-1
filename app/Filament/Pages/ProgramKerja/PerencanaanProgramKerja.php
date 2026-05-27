<?php

namespace App\Filament\Pages\ProgramKerja;

use App\Enums\StatusApproval;
use App\Utils\Budget\DisplayBudgetProjectHelper;
use App\Filament\Resources\ProgramKerjas\ProgramKerjaResource;
use App\Filament\Resources\TanggalPelaksanaanKegiatans\TanggalPelaksanaanKegiatanResource;
use App\Models\ProgramKerja;
use App\Models\QuartalDate;
use App\Slug\PicProject;
use App\Utils\Formater\ProgramKerjaPicPicker;
use App\Utils\Database\QueryUtils;
use BackedEnum;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Actions\Contracts\HasActions;
use Filament\Forms\Components\Select;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

class PerencanaanProgramKerja extends Page implements HasActions, HasTable
{
    use HasPageShield;
    use InteractsWithTable;

    protected string $view = 'filament.pages.program-kerja.perencanaan-program-kerja';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::BookOpen;

    protected static string|UnitEnum|null $navigationGroup = 'Perencanaan Project';

    protected static ?int $navigationSort = 99;

    protected static ?string $navigationLabel = 'Perencanaan Project';

    public function table(Table $table): Table
    {
        $user = Auth::user();

        $pic = PicProject::get();

        $query = ProgramKerja::with('organization', 'anggaranProgramKerja', 'aktor.employee')
            ->where('status_approval', StatusApproval::DIAPPROVE_PLH);

        return $table
            ->query(
                function () use ($query) {
                    return QueryUtils::applyAccessControl($query);
                }
            )
            ->filters([
                SelectFilter::make('quartal_filter')
                    ->schema([
                        Select::make('quartal_id')
                            ->label('Filter Quartal')
                            ->options(function () {
                                return QuartalDate::all()->mapWithKeys(function ($q) {
                                    $start = Carbon::parse($q->tanggal_mulai)->format('d M');
                                    $end = Carbon::parse($q->tanggal_selesai)->format('d M');
                                    return [$q->id => "{$q->nama_quartal} ({$start} - {$end})"];
                                });
                            })
                            ->placeholder('Pilih Quartal')
                            // TAMBAHKAN KODE DEFAULT DI SINI
                            ->default(function () {
                                // Ambil tanggal hari ini, tapi ubah tahunnya ke 2000 (sesuai data dummy di DB)
                                $fakeCurrentDate = now()->year(2000)->format('Y-m-d');

                                // Cari quartal di mana tanggal hari ini berada di antara mulai dan selesai
                                $currentQuartal = QuartalDate::whereDate('tanggal_mulai', '<=', $fakeCurrentDate)
                                    ->whereDate('tanggal_selesai', '>=', $fakeCurrentDate)
                                    ->first();

                                // Kembalikan ID-nya jika ketemu, jika tidak kembalikan null
                                return $currentQuartal?->id;
                            })
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        if (!empty($data['quartal_id'])) {
                            $quartal = QuartalDate::find($data['quartal_id']);

                            if ($quartal) {
                                $start = Carbon::parse($quartal->tanggal_mulai)->format('m-d');
                                $end = Carbon::parse($quartal->tanggal_selesai)->format('m-d');

                                return $query->whereHas('tanggalPelaksanaanKegiatan.tanggalFrekuensiPelaksanaanProject', function (Builder $q) use ($start, $end) {
                                    $q->whereRaw("DATE_FORMAT(tanggal_mulai, '%m-%d') >= ?", [$start])
                                        ->whereRaw("DATE_FORMAT(tanggal_mulai, '%m-%d') <= ?", [$end]);
                                });
                            }
                        }

                        return $query;
                    })
            ])
            ->columns([
                TextColumn::make('No')
                    ->getStateUsing(fn($rowLoop): string => $rowLoop->iteration)
                    ->searchable(),

                TextColumn::make('nama_program_kerja')->label('Nama Project')
                    ->searchable()
                    ->sortable()
                    ->wrap(),

                TextColumn::make('organization.nama_organization')
                    ->label('Unit/Division') // Renamed for clarity
                    // ->searchable()
                    ->sortable()
                    ->hidden(function () use ($user) {
                        if ($user->hasRole(['UNIT', 'KEPALA_UNIT'])) {
                            return true;
                        }
                    }),
                TextColumn::make('aktor.employee.nama')
                    ->getStateUsing(fn(ProgramKerja $record) => ProgramKerjaPicPicker::getRaw($record))
                    ->bulleted()
                    ->limitList(3)
                    ->expandableLimitedList()
                    ->label($pic)
                    ->hidden(function () use ($user) {
                        if ($user->hasRole(['PIC', 'PLH'])) {
                            return true;
                        }
                    })
                    ->searchable(),
                TextColumn::make('anggaran_project')
                    ->getStateUsing(fn(ProgramKerja $record) => DisplayBudgetProjectHelper::make($record->id))
                    ->label('Budget')
                    ->default(0),
                TextColumn::make('status_perencanaan')
                    ->state(function () {
                        return "Ada event yang perlu perencanaan";
                    })
                    ->label('Status perencanaan'),

            ])
            ->recordActions([
                Action::make('Lihat Perencanaan Project')
                    ->button()
                    ->icon('heroicon-m-eye')
                    ->url(function ($record) {
                        return TanggalPelaksanaanKegiatanResource::getUrl('index', ['idProgramKerja' => $record->id, 'namaProgramKerja' => $record->nama_program_kerja]);
                    })
            ]);
    }
}
