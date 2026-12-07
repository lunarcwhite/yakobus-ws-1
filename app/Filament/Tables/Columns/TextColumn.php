<?php

namespace App\Filament\Tables\Columns;

use App\Filament\Concerns\FormatsDynamicNumbers;
use App\Filament\Concerns\ResolvesTableNumberDefaults;

class TextColumn extends \Filament\Tables\Columns\TextColumn
{
    use FormatsDynamicNumbers;
    use ResolvesTableNumberDefaults;
}
