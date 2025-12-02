<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Users\UserResource;
use App\Models\Organization;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class EditUser extends EditRecord
{
    protected static string $resource = UserResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        // Handle password only if it's changed
        if (! empty($data['password'])) {
            $data['password'] = Hash::make($data['password']);
        } else {
            unset($data['password']); // keep old password if empty
        }

        $record->update($data);

        // // Update assigned role based on organization
        // if (! empty($data['id_organization'])) {
        //     $organization = Organization::find($data['id_organization']);

        //     if ($organization) {
        //         $role = Role::firstOrCreate([
        //             'name' => $organization->nama_organization,
        //             'guard_name' => 'web',
        //         ]);

        //         // Remove old roles (optional, if you want only one role per user)
        //         $record->syncRoles([$role->name]);
        //     }
        // }

        return $record;
    }
}
