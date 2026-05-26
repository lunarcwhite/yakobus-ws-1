<?php

namespace App\Filament\Pages;

use BackedEnum;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Pages\Page;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class PanduanGuru extends Page
{

    use HasPageShield;
    protected static string|BackedEnum|null $navigationIcon = Heroicon::BookOpen;
    
    protected static string|UnitEnum|null $navigationGroup = 'Dokumen';
    
    protected static ?string $navigationLabel = 'Panduan Guru';
    
    protected static ?string $title = 'Panduan Guru';
    
    protected ?string $heading = '';

    protected Width|string|null $maxContentWidth = 'full';
    
    protected string $view = 'filament.pages.panduan-guru';
}
