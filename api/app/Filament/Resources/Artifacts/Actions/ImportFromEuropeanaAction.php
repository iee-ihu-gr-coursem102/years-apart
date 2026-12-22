<?php

declare(strict_types=1);

namespace App\Filament\Resources\Artifacts\Actions;

use App\DTOs\Europeana\ImportSummary;
use App\DTOs\Europeana\SearchCriteria;
use App\Services\Categories\CategoryService;
use App\Services\Europeana\EuropeanaSyncService;
use App\Services\Europeana\Exceptions\EuropeanaException;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;

/**
 * "Import from Europeana" header action: a small synchronous batch, imported as pending artifacts.
 * All HTTP, parsing and persistence work is delegated to EuropeanaSyncService.
 */
final class ImportFromEuropeanaAction
{
    public static function make(): Action
    {
        return Action::make('importFromEuropeana')
            ->label('Import from Europeana')
            ->icon(Heroicon::OutlinedCloudArrowDown)
            ->modalHeading('Import from Europeana')
            ->modalDescription('Fetches one small batch of openly licensed images. New records are added as pending for review; existing records are never changed.')
            ->modalSubmitActionLabel('Import')
            ->schema(self::formFields())
            ->action(fn (array $data, EuropeanaSyncService $service) => self::import($data, $service));
    }

    /**
     * @return array<int, Select|TextInput>
     */
    private static function formFields(): array
    {
        return [
            Select::make('category_id')
                ->label('Category')
                ->options(fn (CategoryService $categories): array => $categories->options())
                ->searchable()
                ->required(),
            TextInput::make('query')->label('Search keyword')->required()->maxLength(255),
            TextInput::make('rows')
                ->label('Batch size')
                ->integer()
                ->required()
                ->minValue(1)
                ->maxValue((int) config('services.europeana.max_rows'))
                ->default(15),
        ];
    }

    /**
     * @param  array{category_id: int|string, query: string, rows: int|string}  $data
     */
    private static function import(array $data, EuropeanaSyncService $service): void
    {
        try {
            $summary = $service->import(new SearchCriteria($data['query'], (int) $data['rows']), (int) $data['category_id']);
        } catch (EuropeanaException $exception) {
            Notification::make()->title('Europeana import failed')->body($exception->getMessage())->danger()->persistent()->send();

            return;
        }

        Notification::make()->title('Europeana import finished')->body(self::describe($summary))->success()->persistent()->send();
    }

    private static function describe(ImportSummary $summary): string
    {
        return "Imported: {$summary->imported}. Skipped duplicates: {$summary->skippedDuplicates}. "
            ."Discarded: {$summary->discardedInvalidDate} invalid date, {$summary->discardedNonEnglish} non-English, "
            ."{$summary->discardedImage} broken or missing image.";
    }
}
