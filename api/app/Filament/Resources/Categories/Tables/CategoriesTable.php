<?php

declare(strict_types=1);

namespace App\Filament\Resources\Categories\Tables;

use App\Enums\ArtifactStatus;
use App\Models\Category;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class CategoriesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => self::withArtifactCounts($query))
            ->columns(self::columns())
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()->hidden(fn (Category $record): bool => $record->artifacts_count > 0),
            ])
            ->toolbarActions([
                BulkActionGroup::make([self::deleteBulkAction()]),
            ]);
    }

    /**
     * @return list<TextColumn>
     */
    private static function columns(): array
    {
        return [
            TextColumn::make('name')->searchable()->sortable(),
            TextColumn::make('slug')->searchable()->sortable(),
            TextColumn::make('icon'),
            TextColumn::make('artifacts_count')->label('Total')->numeric()->sortable(),
            TextColumn::make('approved_artifacts_count')->label('Approved')->numeric()->sortable()->color('success'),
            TextColumn::make('pending_artifacts_count')->label('Pending')->numeric()->sortable()->color('warning'),
        ];
    }

    /**
     * @param  Builder<Category>  $query
     * @return Builder<Category>
     */
    private static function withArtifactCounts(Builder $query): Builder
    {
        return $query->withCount([
            'artifacts',
            'artifacts as approved_artifacts_count' => fn (Builder $artifacts) => $artifacts->where('status', ArtifactStatus::Approved),
            'artifacts as pending_artifacts_count' => fn (Builder $artifacts) => $artifacts->where('status', ArtifactStatus::Pending),
        ]);
    }

    /**
     * Categories that still own artifacts are protected by ON DELETE RESTRICT: Filament catches the
     * failed deletes, and this message explains why instead of a server error.
     */
    private static function deleteBulkAction(): DeleteBulkAction
    {
        return DeleteBulkAction::make()
            ->missingBulkProcessingFailureNotificationMessage(fn (int $failureCount): string => trans_choice(
                ':count category still owns artifacts and was not deleted. Reassign or remove its artifacts first.|:count categories still own artifacts and were not deleted. Reassign or remove their artifacts first.',
                $failureCount,
                ['count' => $failureCount],
            ));
    }
}
