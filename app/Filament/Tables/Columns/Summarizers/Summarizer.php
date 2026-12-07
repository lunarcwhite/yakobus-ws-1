<?php

namespace App\Filament\Tables\Columns\Summarizers;

use App\Filament\Concerns\FormatsDynamicNumbers;
use App\Filament\Concerns\ResolvesTableNumberDefaults;

class Summarizer extends \Filament\Tables\Columns\Summarizers\Summarizer
{
    use FormatsDynamicNumbers;
    use ResolvesTableNumberDefaults;
}
