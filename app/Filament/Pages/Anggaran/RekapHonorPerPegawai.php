<?php

namespace App\Filament\Pages\Anggaran;

use App\Enums\Bulan;
use App\Enums\StatusApprovalProposal;
use App\Models\Organization;
use BackedEnum;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Actions\Contracts\HasActions;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Grouping\Group;
use Filament\Tables\Table;
use Filament\Tables\Columns\Summarizers\Sum;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use UnitEnum;

class RekapHonorPerPegawai extends Page implements HasActions, HasTable
{
    use HasPageShield;
    use InteractsWithTable;

    protected string $view = 'filament.pages.anggaran.rekap-honor-per-pegawai';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::ClipboardDocumentList;

    protected static string|UnitEnum|null $navigationGroup = 'Approval Laporan';

    protected static ?string $navigationLabel = 'Rekap Honor Per Pegawai';

    protected static ?string $title = 'Rekap Honor Per Pegawai';

    protected static ?int $navigationSort = 11;

    public static function shouldRegisterNavigation(): bool
    {
        return auth()->user()?->hasRole('KEUANGAN') ?? false;
    }

    public function table(Table $table): Table
    {
        $nonEkskurQuery = DB::table('rincian_honor as rh')
            ->join('tanggal_pelaksanaan_kegiatan as tpk', 'rh.id_tanggal_pelaksanaan_kegiatan', '=', 'tpk.id')
            ->join('program_kerja as pk', 'tpk.id_program_kerja', '=', 'pk.id')
            ->join('organization as org', 'pk.id_organization', '=', 'org.id')
            ->where('rh.status_approval', StatusApprovalProposal::DIAPPROVE_FINANCE->value)
            ->select([
                DB::raw("CONCAT('non_ekskur_', rh.id) as id"),
                DB::raw("
                    CASE LOWER(rh.bulan)
                        WHEN 'january' THEN 1 WHEN 'januari' THEN 1
                        WHEN 'february' THEN 2 WHEN 'februari' THEN 2
                        WHEN 'march' THEN 3 WHEN 'maret' THEN 3
                        WHEN 'april' THEN 4
                        WHEN 'may' THEN 5 WHEN 'mei' THEN 5
                        WHEN 'june' THEN 6 WHEN 'juni' THEN 6
                        WHEN 'july' THEN 7 WHEN 'juli' THEN 7
                        WHEN 'august' THEN 8 WHEN 'agustus' THEN 8
                        WHEN 'september' THEN 9
                        WHEN 'october' THEN 10 WHEN 'oktober' THEN 10
                        WHEN 'november' THEN 11
                        WHEN 'december' THEN 12 WHEN 'desember' THEN 12
                        ELSE CAST(rh.bulan AS UNSIGNED)
                    END as bulan
                "),
                'rh.nama_employee as employee_name',
                'tpk.nama_kegiatan as event_name',
                'pk.nama_program_kerja as program_kerja_name',
                'rh.kegiatan as kegiatan_ekskul',
                'org.nama_organization as unit',
                DB::raw("DATE_FORMAT(rh.tanggal_mulai, '%d %b %Y') as tanggal"),
                'rh.jumlah_honor as honor_fee',
                'rh.transport as transport',
                DB::raw('rh.jumlah_honor + CASE WHEN rh.transport = 1 THEN COALESCE((SELECT jumlah FROM fee_transports LIMIT 1), 60000) ELSE 0 END as total_amount'),
                'rh.bukti as bukti',
                DB::raw("'Non-Ekskur' as source"),
            ]);

        $ekskurQuery = DB::table('honor as h')
            ->leftJoin('organization as org', 'h.id_organization', '=', 'org.id')
            ->leftJoin('employee as emp', 'h.id_employee', '=', 'emp.id')
            ->leftJoin(DB::raw('(SELECT id_honor, COUNT(*) as cnt FROM pertemuan_honor GROUP BY id_honor) as pt'), 'h.id', '=', 'pt.id_honor')
            ->where('h.status_approval', StatusApprovalProposal::DIAPPROVE_FINANCE->value)
            ->select([
                DB::raw("CONCAT('ekskur_', h.id) as id"),
                DB::raw("
                    CASE LOWER(h.bulan)
                        WHEN 'january' THEN 1 WHEN 'januari' THEN 1
                        WHEN 'february' THEN 2 WHEN 'februari' THEN 2
                        WHEN 'march' THEN 3 WHEN 'maret' THEN 3
                        WHEN 'april' THEN 4
                        WHEN 'may' THEN 5 WHEN 'mei' THEN 5
                        WHEN 'june' THEN 6 WHEN 'juni' THEN 6
                        WHEN 'july' THEN 7 WHEN 'juli' THEN 7
                        WHEN 'august' THEN 8 WHEN 'agustus' THEN 8
                        WHEN 'september' THEN 9
                        WHEN 'october' THEN 10 WHEN 'oktober' THEN 10
                        WHEN 'november' THEN 11
                        WHEN 'december' THEN 12 WHEN 'desember' THEN 12
                        ELSE CAST(h.bulan AS UNSIGNED)
                    END as bulan
                "),
                DB::raw('COALESCE(emp.nama, h.guru_pendukung_api) as employee_name'),
                'h.ekstrakurikuler as event_name',
                DB::raw('NULL as program_kerja_name'),
                'h.ekstrakurikuler as kegiatan_ekskul',
                DB::raw('COALESCE(org.nama_organization, h.unit) as unit'),
                DB::raw("(SELECT GROUP_CONCAT(DATE_FORMAT(tanggal_pertemuan, '%d %b %Y') SEPARATOR ', ') FROM pertemuan_honor WHERE id_honor = h.id) as tanggal"),
                DB::raw('h.fee * COALESCE(pt.cnt, 0) as honor_fee'),
                'h.transport as transport',
                DB::raw('(h.fee * COALESCE(pt.cnt, 0)) + CASE WHEN h.transport = 1 THEN (COALESCE((SELECT jumlah FROM fee_transports LIMIT 1), 60000) * COALESCE(pt.cnt, 0)) ELSE 0 END as total_amount'),
                'h.link_absensi as bukti',
                DB::raw("'Ekskur' as source"),
            ]);

        $subquery = DB::table('unioned')
            ->fromSub($nonEkskurQuery->unionAll($ekskurQuery), 'unioned');

        $eloquentQuery = \App\Models\HonorNonEkskur::query()->fromSub($subquery, 'rekap_honor_pegawai');
        $eloquentQuery->getModel()->setTable('rekap_honor_pegawai');
        $eloquentQuery->getModel()->setKeyName('id');

        return $table
            ->query($eloquentQuery)
            ->striped()
            ->columns([
                TextColumn::make('bulan')
                    ->label('Bulan')
                    ->formatStateUsing(fn($state) => Bulan::fromInt((int)$state))
                    ->sortable(),
                TextColumn::make('event_name')
                    ->label('Nama Event / Kegiatan')
                    ->description(fn($record) => $record->program_kerja_name)
                    ->sortable()
                    ->searchable(),
                TextColumn::make('kegiatan_ekskul')
                    ->label('Kegiatan / Ekskul')
                    ->sortable()
                    ->searchable(),
                TextColumn::make('unit')
                    ->label('Unit')
                    ->sortable(),
                TextColumn::make('tanggal')
                    ->label('Tanggal')
                    ->placeholder('-'),
                TextColumn::make('honor_fee')
                    ->label('Honor')
                    ->money('IDR', locale: 'id')
                    ->alignRight()
                    ->sortable(),
                IconColumn::make('transport')
                    ->label('Transport')
                    ->boolean()
                    ->alignCenter(),
                TextColumn::make('total_amount')
                    ->label('Total')
                    ->money('IDR', locale: 'id')
                    ->alignRight()
                    ->sortable(),
                TextColumn::make('bukti')
                    ->label('Bukti Kehadiran / Absensi')
                    ->formatStateUsing(fn($state) => $state ? 'Lihat Kehadiran / Absensi' : '-')
                    ->color('primary')
                    ->url(fn($record) => $record->bukti ? ($record->source === 'Non-Ekskur' ? Storage::disk('public')->url($record->bukti) : $record->bukti) : null)
                    ->openUrlInNewTab()
                    ->placeholder('-'),
            ])
            ->filters([
                SelectFilter::make('bulan')
                    ->label('Bulan')
                    ->options(Bulan::getOptions()),
                SelectFilter::make('unit')
                    ->label('Unit')
                    ->options(function () {
                        return Organization::query()
                            ->distinct()
                            ->pluck('nama_organization', 'nama_organization')
                            ->toArray();
                    }),
            ])
            ->groups([
                Group::make('employee_name')
                    ->label('Nama')
                    ->collapsible(),
            ])
            ->defaultGroup('employee_name');
    }
}
