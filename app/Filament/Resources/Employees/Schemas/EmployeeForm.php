<?php

namespace App\Filament\Resources\Employees\Schemas;

use App\Models\Organization;
use App\Utils\Api\Ws4Client;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class EmployeeForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make()->schema([

                    TextInput::make('employee_id')
                        ->label('Kode Pegawai'),
                    TextInput::make('nama')
                        ->required(),
                    TextInput::make('mobile_phone')
                        ->label('No. Telepon / WA')
                        ->tel(),
                    TextInput::make('email')
                        ->label('Email')
                        ->email(),
                    Group::make([
                        Select::make('unit')
                            ->label('Unit')
                            ->preload()
                            ->options(fn() => Organization::yangPerluDitampilkan()->pluck('nama_organization', 'nama_organization')->toArray()),
                        Select::make('job_position')
                            ->label('Jabatan')
                            ->searchable()
                            ->options(fn() => EmployeeForm::getJobPositions()),

                        Select::make('job_level')
                            ->label('Level Jabatan')
                            ->searchable()
                            ->options(fn() => EmployeeForm::getJobLevels()),

                    ])->columns(3),
                    Group::make([
                        Select::make('employment_status')
                            ->label('Status Ikatan Kerja')
                            ->options([
                                'PKWTT' => 'PKWTT',
                                'PKWT' => 'PKWT',
                                'PKS' => 'PKS',
                                'Magang' => 'Magang',
                                'Outsourcing' => 'Outsourcing',
                            ])
                            ->searchable(),
                        Toggle::make('is_active')
                            ->label('Status Aktif')
                            ->default(true)
                            ->inline(false),
                    ])->columns(2),
                ])->columnSpanFull(),

            ]);
    }

    protected static function getJobPositions()
    {

        $response = Ws4Client::get('/job-positions');

        if ($response->successful() && $response->json()['status'] === 'success') {
            return collect($response->json()['data'])->pluck('name', 'name')->toArray();
        }

        return [];
    }

    protected static function getJobLevels()
    {

        $response = Ws4Client::get('/job-levels');

        if ($response->successful() && $response->json()['status'] === 'success') {
            return collect($response->json()['data'])->pluck('name', 'name')->toArray();
        }

        return [];
    }
}
