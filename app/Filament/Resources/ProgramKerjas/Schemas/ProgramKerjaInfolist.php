<?php

namespace App\Filament\Resources\ProgramKerjas\Schemas;

use App\Filament\Actions\CatatanProgramKerjaByExecutiveDirector;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Alignment;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Request;
use App\Filament\Components\Section\CatatanPengajuanSection;
use App\Filament\Components\Tabs\ProgramKerjaTabs;

class ProgramKerjaInfolist
{
    public static function configure(Schema $schema): Schema
    {
        $user = Auth::user();
        $tab = Request::query('tab');

        return $schema
            ->schema([
                CatatanPengajuanSection::make(),
                ProgramKerjaTabs::make(user: $user, tab: $tab),
                Actions::make([
                    CatatanProgramKerjaByExecutiveDirector::make(),
                ])
                    ->alignment(Alignment::End) // This pushes the button to the right
                    ->columnSpanFull(),

                // Section::make('Revisi')
                //     ->collapsible()
                //     ->schema([
                //         RepeatableEntry::make('revisiProgramKerja')
                //             ->grid(2)
                //             ->hiddenLabel()
                //             ->schema([
                //                 Group::make()->schema([

                //                     TextEntry::make('bagian_yang_perlu_direvisi')->label('Bagian Yang Perlu Direvisi'),
                //                     TextEntry::make('user.name')
                //                         ->label('Revisian dari')
                //                         ->placeholder('-'),
                //                 ])->columns(2),
                //                 TextEntry::make('keterangan_revisi')->label('Keterangan')->placeholder('-'),
                //             ])
                //             ->placeholder('Belum ada data'),
                //     ])->columnSpanFull(),

                // Section::make('Status & Waktu')
                //     ->collapsible()
                //     ->schema([
                //         TextEntry::make('created_at')->label('Created At')->dateTime(),
                //         TextEntry::make('updated_at')->label('Updated At')->dateTime(),
                //     ])->columns(2)->columnSpanFull(),

            ]);
    }

    // Buat Repisi
}
