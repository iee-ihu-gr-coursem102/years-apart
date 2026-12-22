<?php

declare(strict_types=1);

namespace App\Filament\Resources\Artifacts;

use App\Filament\Resources\Artifacts\Pages\EditArtifact;
use App\Filament\Resources\Artifacts\Pages\ListArtifacts;
use App\Filament\Resources\Artifacts\Schemas\ArtifactForm;
use App\Filament\Resources\Artifacts\Tables\ArtifactsTable;
use App\Models\Artifact;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

/**
 * Curation of imported Europeana artifacts. Artifacts arrive only through "Import from Europeana",
 * and are never deleted, so a rejected record is never re-imported.
 */
class ArtifactResource extends Resource
{
    protected static ?string $model = Artifact::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPhoto;

    protected static ?string $recordTitleAttribute = 'title';

    public static function form(Schema $schema): Schema
    {
        return ArtifactForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ArtifactsTable::configure($table);
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return [
            'index' => ListArtifacts::route('/'),
            'edit' => EditArtifact::route('/{record}/edit'),
        ];
    }
}
