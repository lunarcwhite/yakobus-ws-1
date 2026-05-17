<?php

namespace App\Filament\Pages;

use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class PanduanGuru extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::BookOpen;
    
    protected static string|UnitEnum|null $navigationGroup = 'Dokumen';
    
    protected static ?string $navigationLabel = 'Panduan Guru';
    
    protected static ?string $title = 'Panduan Guru SMA';
    
    protected ?string $heading = '';

    protected Width|string|null $maxContentWidth = 'full';
    
    protected string $view = 'filament.pages.panduan-guru';
}
