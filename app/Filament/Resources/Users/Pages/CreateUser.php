<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Users\UserResource;
use App\Models\Organization;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class CreateUser extends CreateRecord
{
    protected static string $resource = UserResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        // Hash password safely
        $data['password'] = Hash::make($data['password']);

        // Create the user record
        $user = parent::handleRecordCreation($data);

        // If an organization is selected...
        if (! empty($data['id_organization'])) {
            $organization = Organization::find($data['id_organization']);

            if ($organization) {
                // Ensure the role with that name exists
                $role = Role::firstOrCreate([
                    'name' => $organization->nama_organization,
                    'guard_name' => 'web',
                ]);

                // Assign that role to the new user
                if (! $user->hasRole($role->name)) {
                    $user->assignRole($role->name);
                }
            }
        }

        return $user;

    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
    }
