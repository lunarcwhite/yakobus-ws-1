<?php

namespace App\Filament\Resources\Employees\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Http;

class EmployeeForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make()->schema([

                    TextInput::make('nama')
                        ->required(),
                    Group::make([

                        Select::make('job_position')
                            ->label('Jabatan')
                            ->searchable()
                            ->options(fn () => EmployeeForm::getJobPositions()),

                        Select::make('job_level')
                            ->label('Level Jabatan')
                            ->searchable()
                            ->options(fn () => EmployeeForm::getJobLevels()),
                    ])->columns(2),
                ])->columnSpanFull(),

            ]);
    }

    protected static function getJobPositions()
    {
        $url = config('app.ws4_url');
        $response = Http::get("{$url}/job-positions");

        if ($response->successful() && $response->json()['status'] === 'success') {
            return collect($response->json()['data'])->pluck('name', 'name')->toArray();
        }

        return [];
    }

    protected static function getJobLevels()
    {

        $url = config('app.ws4_url');
        $response = Http::get("{$url}/job-levels");

        if ($response->successful() && $response->json()['status'] === 'success') {
            return collect($response->json()['data'])->pluck('name', 'name')->toArray();
        }

        return [];
    }
}
