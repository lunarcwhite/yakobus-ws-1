<?php

namespace App\Filament\Pages\Finance;

use Filament\Pages\Page;
use App\Enums\StatusApproval;
use App\Enums\StatusApprovalProposal;
use App\Filament\Resources\TanggalPelaksanaanKegiatans\TanggalPelaksanaanKegiatanResource;
use App\Models\ApprovalProposal;
use App\Models\TanggalPelaksanaanKegiatan;
use App\Slug\PicProject;
use App\Utils\FormatAngkaJadiMataUang;
use App\Utils\QueryUtils;
use BackedEnum;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Actions\Action;
use Filament\Actions\Contracts\HasActions;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\CheckboxColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\HtmlString;
use UnitEnum;

class ApprovedEvent extends Page implements HasActions, HasTable
{
    use HasPageShield;
    use InteractsWithTable;

    protected string $view = 'filament.pages.finance.approved-event';
    protected static string|BackedEnum|null $navigationIcon = Heroicon::DocumentCheck;

    protected static ?string $navigationLabel = 'Approved Proposal';

    protected static string|UnitEnum|null $navigationGroup = 'Approval';

    protected static ?int $navigationSort = 6;

    protected static ?string $title = 'Approved Proposal';

    public static function getNavigationBadge(): ?string
    {
        $count = ApprovalProposal::where('status_approved', 1)->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Total proposal event budget yang diapprove';
    }

    public static function table(Table $table): Table
    {

        $query = ApprovalProposal::with('programKerja.organization', 'tanggalPelaksanaanKegiatan.anggaranProgramKerja', 'tanggalPelaksanaanKegiatan.employee')
            ->where('status_approved', StatusApprovalProposal::DIAPPROVE);


        return $table
            // ->description(fn() => new HtmlString(
            //     FormatAngkaJadiMataUang::rupiahHtml(
            //         amount: QueryUtils::getGrandTotal(),
            //         label: 'Total Budget Seluruh Unit/divisi',
            //     )
            // ))
            ->query($query)
            ->striped()
            ->columns([
                TextColumn::make('programKerja.nama_program_kerja')
                    ->label('Project')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('tanggalPelaksanaanKegiatan.nama_kegiatan')
                    ->label('Event')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('tanggalPelaksanaanKegiatan.employee.nama')
                    ->label('PIC'),
                TextColumn::make('tanggalPelaksanaanKegiatan.tanggal_mulai_kegiatan')
                    ->date('d F Y')
                    ->label('Tanggal mulai event'),
                TextColumn::make('tanggalPelaksanaanKegiatan.tanggal_selesai_kegiatan')
                    ->date('d F Y')
                    ->label('Tanggal selesai event'),
                TextColumn::make('total_budget')
                    ->getStateUsing(function (Model $record) {
                        return $record->tanggalPelaksanaanKegiatan->anggaranProgramKerja->sum('total_budget_line');
                    })
                    ->money('IDR', locale: 'id')
                    ->label('Budget'),
                TextColumn::make('stamp_waktu_approved')
                    ->dateTime()
                    ->label('Waktu diapprove')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('id_organization')
                    ->label('Unit')
                    ->relationship('programKerja.organization', 'nama_organization')
                    ->searchable()
                    ->preload(),

            ])
            ->recordActions([
                Action::make('lihat_event')
                    ->label('Lihat event')
                    ->icon('heroicon-m-eye')
                    ->color('info')
                    ->url(
                        fn($record) => TanggalPelaksanaanKegiatanResource::getUrl('view', ['record' => $record->id_tanggal_pelaksanaan_kegiatan]),
                    )
            ])
            ->defaultSort('stamp_waktu_approved', 'asc');
    }
}
