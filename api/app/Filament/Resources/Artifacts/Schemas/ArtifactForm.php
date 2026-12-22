<?php

declare(strict_types=1);

namespace App\Filament\Resources\Artifacts\Schemas;

use App\Filament\Resources\Artifacts\Tables\ArtifactsTable;
use App\Filament\Support\ExternalLink;
use App\Models\Artifact;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ArtifactForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make('Curated fields')
                    ->description('English text shown to players.')
                    ->columns(2)
                    ->schema(self::curatedFields()),
                Section::make('Europeana reference')
                    ->description('Read-only data from the museum record, for verification.')
                    ->columns(2)
                    ->collapsible()
                    ->schema(self::referenceEntries()),
            ]);
    }

    /**
     * @return array<int, mixed>
     */
    private static function curatedFields(): array
    {
        return [
            TextInput::make('title')->required()->maxLength(500)->columnSpanFull(),
            Select::make('category_id')->label('Category')->relationship('category', 'name')->required()->searchable()->preload(),
            Select::make('status')->options(ArtifactsTable::statusOptions())->required(),
            TextInput::make('year')
                ->required()
                ->integer()
                ->notIn([0])
                ->helperText('Negative = BCE, positive = CE (e.g. -478 = 478 BCE). There is no year 0.')
                ->validationMessages(['not_in' => 'The year cannot be 0: 1 BCE is followed directly by 1 CE.']),
            TextInput::make('material')->maxLength(255),
            Textarea::make('description')->rows(5)->columnSpanFull(),
        ];
    }

    /**
     * @return array<int, mixed>
     */
    private static function referenceEntries(): array
    {
        return [
            ImageEntry::make('image_url')->label('Image')->imageHeight(240)->columnSpanFull(),
            TextEntry::make('europeana_id')->label('Europeana ID')->copyable(),
            TextEntry::make('date_raw')->label('Raw date')->placeholder('—'),
            TextEntry::make('title_original')->label('Original title')->placeholder('—'),
            TextEntry::make('data_provider')->label('Data provider')->placeholder('—'),
            TextEntry::make('description_original')->label('Original description')->placeholder('—')->columnSpanFull(),
            TextEntry::make('image_link')->label('Image URL')->state(fn (Artifact $record) => ExternalLink::html($record->image_url))->columnSpanFull(),
            TextEntry::make('source_url')->label('Europeana record')->formatStateUsing(fn (?string $state) => ExternalLink::html($state))->placeholder('—'),
            TextEntry::make('rights_url')->label('Rights / licence')->formatStateUsing(fn (?string $state) => ExternalLink::html($state))->placeholder('—'),
        ];
    }
}
