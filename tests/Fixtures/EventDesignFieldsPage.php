<?php

namespace Tests\Fixtures;

use App\Filament\Components\Schema\EventDesignFields;
use App\Models\TanggalPelaksanaanKegiatan;
use Filament\Pages\Page;
use Filament\Schemas\Schema;
use Illuminate\Contracts\View\View;

class EventDesignFieldsPage extends Page
{
    public bool $relationships = true;

    public ?array $data = [];

    public function mount(bool $relationships = true): void
    {
        $this->relationships = $relationships;
        $this->form->fill();
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components(EventDesignFields::make($this->relationships))
            ->model(TanggalPelaksanaanKegiatan::class)->statePath('data');
    }

    public function render(): View
    {
        return view()->file(__DIR__.'/views/event-design-fields.blade.php');
    }
}
