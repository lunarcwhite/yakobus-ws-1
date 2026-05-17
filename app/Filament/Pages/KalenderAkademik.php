<?php

namespace App\Filament\Pages;

use BackedEnum;
use Filament\Pages\Page;

use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class KalenderAkademik extends Page
{
     protected static string|BackedEnum|null $navigationIcon = Heroicon::CalendarDays;
    
        protected static string|UnitEnum|null $navigationGroup = 'Dokumen';
    protected static ?string $navigationLabel = 'Kalender Pendidikan';
    
    protected static ?string $title = 'Kalender Pendidikan SMA';
    
    protected ?string $heading = '';

    protected Width|string|null $maxContentWidth = 'full';
    
    protected string $view = 'filament.pages.kalender-akademik';
}
