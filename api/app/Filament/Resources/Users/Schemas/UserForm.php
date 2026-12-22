<?php

declare(strict_types=1);

namespace App\Filament\Resources\Users\Schemas;

use App\Models\User;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('nickname')
                    ->required()
                    ->maxLength(100),
                TextInput::make('email')
                    ->email()
                    ->required()
                    ->maxLength(255)
                    ->unique(ignoreRecord: true),
                self::isAdminToggle(),
            ]);
    }

    /**
     * `is_admin` is hidden from serialization, so the form reads it from the record directly.
     * An administrator cannot remove their own access.
     */
    private static function isAdminToggle(): Toggle
    {
        return Toggle::make('is_admin')
            ->label('Administrator')
            ->helperText('Administrators can open this panel.')
            ->formatStateUsing(fn (?User $record): bool => $record?->is_admin === true)
            ->disabled(fn (?User $record): bool => $record !== null && $record->is(auth()->user()));
    }
}
