<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\DTOs\Dataset\DatasetCategory;
use App\Services\Dataset\DatasetExportService;
use App\Services\Dataset\Exceptions\InvalidDatasetException;
use App\Services\Dataset\SampleDatasetFile;
use App\Support\HistoricalYear;
use Illuminate\Console\Command;

/**
 * Local database -> JSON file. `dev:seed` loads that file on each teammate's machine.
 */
final class DevExportCommand extends Command
{
    /** A category needs this many approved artifacts to be playable. */
    private const int PLAYABLE_MINIMUM = 20;

    protected $signature = 'dev:export';

    protected $description = 'Export the categories and approved artifacts of the local database to the JSON file used by dev:seed';

    public function handle(DatasetExportService $exporter, SampleDatasetFile $file): int
    {
        try {
            $dataset = $exporter->export();
        } catch (InvalidDatasetException $exception) {
            $this->components->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->table(['Category', 'Approved', 'Oldest', 'Newest'], array_map($this->row(...), $dataset));
        array_walk($dataset, $this->warnIfNotPlayable(...));
        $this->components->info("Dataset written to {$file->path()}. Commit it so your teammates can run dev:seed.");

        return self::SUCCESS;
    }

    /**
     * @return array{string, int, string, string}
     */
    private function row(DatasetCategory $category): array
    {
        $years = $category->years();

        return [
            $category->name,
            count($years),
            $years === [] ? '-' : HistoricalYear::format($years[0]),
            $years === [] ? '-' : HistoricalYear::format($years[count($years) - 1]),
        ];
    }

    private function warnIfNotPlayable(DatasetCategory $category): void
    {
        if (count($category->artifacts) < self::PLAYABLE_MINIMUM) {
            $this->components->warn(sprintf('%s has fewer than %d approved artifacts, so it is not playable yet.', $category->name, self::PLAYABLE_MINIMUM));
        }
    }
}
