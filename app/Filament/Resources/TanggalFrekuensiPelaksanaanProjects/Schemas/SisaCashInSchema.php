<?php

namespace App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\Schemas;

use App\Enums\JenisPengembalian;
use App\Models\TanggalFrekuensiPelaksanaanProject;
use App\Utils\Budget\LpjBudgetHelper;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Illuminate\Support\HtmlString;

/**
 * Schema modal untuk pengembalian sisa CashIn saat LPJ diapprove oleh KEUANGAN.
 * Dipakai bersama oleh page list ApprovalLpj dan page detail ViewLpj agar logika tunggal (DRY).
 */
class SisaCashInSchema
{
    /**
     * Bangun array Section berdasarkan sisa budget & sisa pencairan frekuensi.
     * Return [] jika tidak ada sisa yang perlu dikembalikan.
     *
     * @return array<int, Section>
     */
    public static function make(TanggalFrekuensiPelaksanaanProject $frekuensi): array
    {
        $budget_cair = LpjBudgetHelper::calculateTotalAnggaran($frekuensi);
        $total_lpj = $frekuensi->realisasiAnggaran()->sum('total');
        $sisa_budget = LpjBudgetHelper::calculateSisaBudgetLPJ($frekuensi);
        $defisit_lpj = LpjBudgetHelper::calculateDefisitLPJ($frekuensi);
        $sisa_pencairan = LpjBudgetHelper::calculateSisaPencairanBelumDiambil($frekuensi);

        $schema = [];

        if ($sisa_budget > 0) {
            $schema[] = Section::make('Sisa Budget LPJ')
                ->description('Ditemukan sisa budget dari realisasi LPJ.')
                ->schema([
                    Placeholder::make('sisa_budget_info')
                        ->label('Informasi Budget')
                        ->content(new HtmlString(
                            "Total Budget: <strong>Rp " . number_format($budget_cair, 0, ',', '.') . "</strong><br>" .
                            "Total Realisasi LPJ: <strong>Rp " . number_format($total_lpj, 0, ',', '.') . "</strong><br>" .
                            "Sisa Budget: <strong>Rp " . number_format($sisa_budget, 0, ',', '.') . "</strong>"
                        )),
                    Toggle::make('input_sisa_lpj_ke_cash_in')
                        ->label('Masukkan sisa budget LPJ ke Cash In')
                        ->default(true)
                        ->live(),
                    Select::make('jenis_pengembalian_sisa_lpj')
                        ->label('Jenis Pengembalian Sisa LPJ')
                        ->options(JenisPengembalian::class)
                        ->default(JenisPengembalian::CASH->value)
                        ->visible(fn(Get $get) => $get('input_sisa_lpj_ke_cash_in'))
                        ->required(),
                ]);
        }

        if ($defisit_lpj > 0) {
            $schema[] = Section::make('Defisit Anggaran LPJ')
                ->description('Ditemukan defisit anggaran karena realisasi LPJ melebihi budget yang dicairkan.')
                ->schema([
                    Placeholder::make('defisit_budget_info')
                        ->label('Informasi Defisit')
                        ->content(new HtmlString(
                            "Total Budget: <strong>Rp " . number_format($budget_cair, 0, ',', '.') . "</strong><br>" .
                            "Total Realisasi LPJ: <strong>Rp " . number_format($total_lpj, 0, ',', '.') . "</strong><br>" .
                            "Nominal Defisit: <strong style='color: #dc2626;'>Rp " . number_format($defisit_lpj, 0, ',', '.') . "</strong>"
                        )),
                    Toggle::make('input_defisit_ke_menu_defisit')
                        ->label('Masukkan defisit LPJ ke menu Defisit')
                        ->default(true)
                        ->live(),
                    Select::make('jenis_pembayaran_defisit')
                        ->label('Jenis Pembayaran Defisit')
                        ->options(JenisPengembalian::class)
                        ->default(JenisPengembalian::CASH->value)
                        ->visible(fn(Get $get) => $get('input_defisit_ke_menu_defisit'))
                        ->required(),
                ]);
        }

        if ($sisa_pencairan > 0) {
            $schema[] = Section::make('Sisa Pencairan Belum Diambil')
                ->description('Ditemukan sisa pencairan tunai (Cash) yang belum diambil/dicairkan PIC.')
                ->schema([
                    Placeholder::make('sisa_pencairan_info')
                        ->label('Informasi Pencairan')
                        ->content(new HtmlString(
                            "Total Sisa Pencairan Belum Diambil: <strong>Rp " . number_format($sisa_pencairan, 0, ',', '.') . "</strong>"
                        )),
                    Toggle::make('input_sisa_pencairan_ke_cash_in')
                        ->label('Masukkan sisa pencairan belum diambil ke Cash In')
                        ->default(true)
                        ->live(),
                    Select::make('jenis_pengembalian_sisa_pencairan')
                        ->label('Jenis Pengembalian Sisa Pencairan')
                        ->options(JenisPengembalian::class)
                        ->default(JenisPengembalian::CASH->value)
                        ->visible(fn(Get $get) => $get('input_sisa_pencairan_ke_cash_in'))
                        ->required(),
                ]);
        }

        return $schema;
    }
}
