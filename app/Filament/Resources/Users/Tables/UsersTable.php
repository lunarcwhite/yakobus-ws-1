<?php

namespace App\Filament\Resources\Users\Tables;

use App\Models\User;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class UsersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['organizations']))
            ->columns([
                TextColumn::make('organizations.nama_organization')->label('Unit')
                    ->badge()
                    ->searchable()
                    ->sortable(),
                TextColumn::make('name')->label('Nama')
                    ->searchable(),
                TextColumn::make('email')
                    ->label('Email address')
                    ->searchable(),
                TextColumn::make('email_verified_at')
                    ->dateTime()
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->sortable(),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->tap(fn (Table $table) => \App\Filament\Tables\TableReadability::apply(
                $table,
                textColumns: ['name', 'email'],
            ))
            ->filters([
                //
            ])
            ->recordActions([
                EditAction::make(),
                Action::make('changePassword')
                    ->label('Ganti Password')
                    ->icon('heroicon-o-key')
                    ->schema([
                        TextInput::make('new_password')
                            ->password()
                            ->label('Password Baru')
                            ->required()
                            ->minLength(8),
                    ])
                    ->action(function (User $record, array $data) {
                        $record->update([
                            'password' => Hash::make($data['new_password']),
                        ]);

                        Notification::make()
                            ->title('Password Berhasil Diperbarui')
                            ->success()
                            ->send();
                    }),
                Action::make('impersonate')
                    ->label('Impersonasi')
                    ->icon('heroicon-o-arrow-right-start-on-rectangle')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->modalHeading('Impersonasi Pengguna')
                    ->modalDescription(fn(User $record) => "Anda akan beralih masuk sebagai '{$record->name}' ({$record->email}). Anda dapat kembali ke akun Super Admin kapan saja melalui tombol di Topbar.")
                    ->modalSubmitActionLabel('Mulai Impersonasi')
                    ->visible(fn(User $record) => Auth::check() && Auth::user()->hasRole('SUPER_ADMIN') && Auth::id() !== $record->id && !session()->has('impersonator_id') && !$record->hasRole('SUPER_ADMIN'))
                    ->action(function (User $record) {
                        $admin = Auth::user();
                        if (!$admin || !$admin->hasRole('SUPER_ADMIN') || session()->has('impersonator_id') || $record->hasRole('SUPER_ADMIN')) {
                            return;
                        }

                        session([
                            'impersonator_id' => $admin->id,
                            'impersonator_name' => $admin->name,
                        ]);

                        if (function_exists('activity') && config('activitylog.enabled', true)) {
                            try {
                                activity('auth')
                                    ->event('impersonate_start')
                                    ->causedBy($admin)
                                    ->performedOn($record)
                                    ->withProperties([
                                        'impersonator_id' => $admin->id,
                                        'target_user_id' => $record->id,
                                        'ip_address' => request()->ip() ?? '127.0.0.1',
                                        'user_agent' => request()->userAgent() ?? 'Unknown',
                                    ])
                                    ->log("Super Admin {$admin->name} memulai impersonasi user {$record->name} ({$record->email})");
                            } catch (\Throwable $e) {
                            }
                        }

                        Auth::login($record);
                        session()->forget(['active_role', 'simulated_role', 'simulated_org_id']);

                        // Sinkronkan password hash di session agar AuthenticateSession middleware tidak memicu logout
                        $guard = Auth::getDefaultDriver();
                        if ($record->getAuthPassword()) {
                            session()->put([
                                "password_hash_{$guard}" => $record->getAuthPassword(),
                                'password_hash_web' => $record->getAuthPassword(),
                            ]);
                        }
                        try {
                            cookie()->queue(cookie()->forget(Auth::guard('web')->getRecallerName()));
                        } catch (\Throwable $e) {
                        }

                        return redirect('/admin');
                    }),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
