<?php

namespace App\Filament\Pages;

use App\Enums\StatusApproval;
use App\Filament\Resources\TanggalPelaksanaanKegiatans\TanggalPelaksanaanKegiatanResource;
use App\Models\Organization;
use App\Models\TanggalPelaksanaanKegiatan;
use App\Slug\PicProject;
use App\Utils\FormatAngkaJadiMataUang;
use App\Utils\QueryUtils;
use BackedEnum;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Actions\Action;
use Filament\Actions\Contracts\HasActions;
use Filament\Actions\ViewAction;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\HtmlString;
use UnitEnum;

class ApprovalEvent extends Page implements HasActions, HasTable
{
    use HasPageShield;
    use InteractsWithTable;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::DocumentCheck;

    protected string $view = 'filament.pages.approval-event';

    protected static ?string $navigationLabel = 'Approval event';

    protected static string|UnitEnum|null $navigationGroup = 'Approval';

    protected static ?int $navigationSort = 6;

    protected static ?string $title = 'Approval event';

    public static function getNavigationBadge(): ?string
    {
        $user = auth()->user();

        if (! $user || ! $user->id_organization) {
            return null;
        }

        $count = TanggalPelaksanaanKegiatan::where('status_approval_anggaran', StatusApproval::DIAJUKAN_KE_FINANCE)
            ->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Total event yang diajukan';
    }

    public static function table(Table $table): Table
    {
        $user = Auth::user();

        $pic = PicProject::get();

        $query = TanggalPelaksanaanKegiatan::with('anggaranProgramKerja', 'employee')
            ->where('status_approval_anggaran', StatusApproval::DIAJUKAN_KE_FINANCE);


        return $table
            ->description(fn() => new HtmlString(
                FormatAngkaJadiMataUang::rupiahHtml(
                    amount: QueryUtils::getGrandTotal(),
                    label: 'Total Budget Seluruh Unit/divisi',
                )
            ))
            ->query($query)
            ->striped()
            ->columns([
                TextColumn::make('nama_kegiatan')
                    ->formatStateUsing(function ($record) {
                        if ($record->eventSatuJoin) {
                            return $record->eventSatuJoin->nama_kegiatan;
                        }

                        return $record->nama_kegiatan;
                    })
                    ->wrap(),
                TextColumn::make('employee.nama')
                    ->label('PIC'),
                TextColumn::make('tanggal_mulai_kegiatan')
                    ->date('d F Y')
                    ->label('Tanggal mulai event'),
                TextColumn::make('tanggal_selesai_kegiatan')
                    ->date('d F Y')
                    ->label('Tanggal selesai event'),
            ])

            ->recordActions([
                Action::make('Lihat budget')
                    ->label('Lihat budget')
                    ->icon('heroicon-m-eye')
                    ->color('info')
                    ->url(
                        fn($record) => TanggalPelaksanaanKegiatanResource::getUrl('view', ['record' => $record->id]),
                    )
            ])
            ->defaultSort('updated_at', 'desc');
    }
}
