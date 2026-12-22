<?php

declare(strict_types=1);

namespace App\Filament\Resources\Users\Tables;

use App\Models\User;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class UsersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('nickname')->searchable()->sortable(),
                TextColumn::make('email')->searchable()->sortable(),
                self::authTypeColumn(),
                IconColumn::make('is_admin')->label('Admin')->boolean()->sortable(),
                TextColumn::make('created_at')->label('Joined')->dateTime()->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()
                    ->modalDescription('This also deletes all of the user\'s games.')
                    ->hidden(fn (User $record): bool => $record->is(auth()->user())),
            ]);
    }

    /**
     * Local password vs GitHub OAuth, derived from hasPassword() and github_id.
     */
    private static function authTypeColumn(): TextColumn
    {
        return TextColumn::make('auth_type')
            ->label('Sign-in')
            ->badge()
            ->state(fn (User $record): string => match (true) {
                $record->hasPassword() && $record->github_id !== null => 'Password + GitHub',
                $record->hasPassword() => 'Local Password',
                default => 'GitHub OAuth',
            })
            ->color(fn (string $state): string => $state === 'Local Password' ? 'gray' : 'info')
            ->searchable(query: fn (Builder $query, string $search): Builder => self::searchAuthType($query, $search))
            ->sortable(query: fn (Builder $query, string $direction): Builder => $query
                ->orderByRaw('password IS NULL '.($direction === 'desc' ? 'desc' : 'asc')));
    }

    /**
     * Typing "github", "local" or "password" in the table search also matches users by sign-in type.
     */
    private static function searchAuthType(Builder $query, string $search): Builder
    {
        $term = mb_strtolower($search);

        return match (true) {
            str_contains($term, 'github') => $query->orWhereNotNull('github_id'),
            str_contains($term, 'local'), str_contains($term, 'password') => $query->orWhereNotNull('password'),
            default => $query,
        };
    }
}
