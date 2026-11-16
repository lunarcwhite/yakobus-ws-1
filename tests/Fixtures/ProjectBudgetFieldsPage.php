<?php

namespace Tests\Fixtures;

use App\Filament\Components\Schema\ProjectBudgetCategoryFields;
use App\Models\AnggaranProgramKerja;
use Filament\Pages\Page;
use Filament\Schemas\Schema;
use Illuminate\Contracts\View\View;

class ProjectBudgetFieldsPage extends Page
{
    public ?array $data = [];

    public function mount(): void
    {
        $this->form->fill();
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([ProjectBudgetCategoryFields::make()])
            ->model(AnggaranProgramKerja::class)->statePath('data');
    }

    public function render(): View
    {
        return view()->file(__DIR__.'/views/event-design-fields.blade.php');
    }
}
