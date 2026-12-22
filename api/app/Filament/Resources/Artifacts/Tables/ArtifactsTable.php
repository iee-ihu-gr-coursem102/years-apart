<?php

declare(strict_types=1);

namespace App\Filament\Resources\Artifacts\Tables;

use App\Enums\ArtifactStatus;
use App\Filament\Resources\Artifacts\Actions\ArtifactStatusActions;
use App\Support\HistoricalYear;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class ArtifactsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns(self::columns())
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('status')->options(self::statusOptions()),
                SelectFilter::make('category')->relationship('category', 'name')->searchable()->preload(),
            ])
            ->recordActions([
                ArtifactStatusActions::row(ArtifactStatus::Approved),
                ArtifactStatusActions::row(ArtifactStatus::Rejected),
                EditAction::make(),
            ])
            ->toolbarActions([BulkActionGroup::make(self::bulkActions())]);
    }

    /**
     * @return list<BulkAction>
     */
    private static function bulkActions(): array
    {
        return [
            ArtifactStatusActions::bulk(ArtifactStatus::Approved),
            ArtifactStatusActions::bulk(ArtifactStatus::Rejected),
        ];
    }

    /**
     * @return list<ImageColumn|TextColumn>
     */
    private static function columns(): array
    {
        return [
            ImageColumn::make('image_url')->label('Image')->imageHeight(56),
            TextColumn::make('title')->searchable()->sortable()->limit(60)->tooltip(fn (?string $state): ?string => $state),
            TextColumn::make('category.name')->label('Category')->searchable()->sortable(),
            TextColumn::make('year')->sortable()->formatStateUsing(fn (int $state): string => HistoricalYear::format($state)),
            TextColumn::make('status')
                ->badge()
                ->formatStateUsing(fn (ArtifactStatus $state): string => $state->label())
                ->color(fn (ArtifactStatus $state): string => $state->color())
                ->sortable(),
            TextColumn::make('data_provider')->label('Provider')->searchable()->sortable()->toggleable(),
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function statusOptions(): array
    {
        return collect(ArtifactStatus::cases())
            ->mapWithKeys(fn (ArtifactStatus $status): array => [$status->value => $status->label()])
            ->all();
    }
}
