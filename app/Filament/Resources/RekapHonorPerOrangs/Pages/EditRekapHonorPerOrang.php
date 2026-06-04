<?php

namespace App\Filament\Resources\RekapHonorPerOrangs\Pages;

use App\Filament\Resources\RekapHonorPerOrangs\RekapHonorPerOrangResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditRekapHonorPerOrang extends EditRecord
{
    protected static string $resource = RekapHonorPerOrangResource::class;

    protected $listeners = [
        'refreshRekap' => 'refreshData',
    ];

    public function refreshData()
    {
        $this->record->refresh();
        $this->fillForm();
    }

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
