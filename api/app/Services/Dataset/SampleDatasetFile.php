<?php

declare(strict_types=1);

namespace App\Services\Dataset;

use App\DTOs\Dataset\DatasetCategory;
use App\Services\Dataset\Exceptions\InvalidDatasetException;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Validator;
use JsonException;

/**
 * Reads, validates and writes the committed JSON dataset shared by `dev:export` and `dev:seed`.
 */
final class SampleDatasetFile
{
    private const int JSON_FLAGS = JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR;

    private const array CATEGORY_RULES = [
        'slug' => ['required', 'string', 'max:100'],
        'name' => ['required', 'string', 'max:150'],
        'description' => ['nullable', 'string'],
        'icon' => ['nullable', 'string', 'max:100'],
        'artifacts' => ['present', 'list'],
    ];

    /** Limits match the `artifacts` columns, because INSERT IGNORE would silently cut or skip bad values. */
    private const array ARTIFACT_RULES = [
        'europeana_id' => ['required', 'string', 'max:255'],
        'title' => ['required', 'string', 'max:500'],
        'title_original' => ['nullable', 'string', 'max:500'],
        'year' => ['required', 'integer:strict', 'not_in:0'],
        'date_raw' => ['nullable', 'string', 'max:100'],
        'material' => ['nullable', 'string', 'max:255'],
        'description' => ['nullable', 'string'],
        'description_original' => ['nullable', 'string'],
        'image_url' => ['required', 'string', 'max:1000'],
        'source_url' => ['nullable', 'string', 'max:500'],
        'rights_url' => ['nullable', 'string', 'max:255'],
        'data_provider' => ['nullable', 'string', 'max:255'],
    ];

    private readonly string $path;

    public function __construct(?string $path = null)
    {
        $this->path = $path ?? database_path('seeders/data/sample-dataset.json');
    }

    public function path(): string
    {
        return $this->path;
    }

    /**
     * @return list<DatasetCategory>
     *
     * @throws InvalidDatasetException
     */
    public function read(): array
    {
        $categories = $this->decode()['categories'] ?? null;

        if (! is_array($categories) || $categories === []) {
            throw InvalidDatasetException::becauseContentIsInvalid('it contains no categories.');
        }

        array_walk($categories, $this->validateCategory(...));

        return array_map(DatasetCategory::fromArray(...), array_values($categories));
    }

    /**
     * @param  list<DatasetCategory>  $categories
     */
    public function write(array $categories): void
    {
        $data = ['categories' => array_map(fn (DatasetCategory $category): array => $category->toArray(), $categories)];

        File::ensureDirectoryExists(dirname($this->path));
        File::put($this->path, json_encode($data, self::JSON_FLAGS)."\n");
    }

    /**
     * @return array<array-key, mixed>
     */
    private function decode(): array
    {
        if (! File::exists($this->path)) {
            throw InvalidDatasetException::becauseFileIsMissing($this->path);
        }

        try {
            return (array) json_decode(File::get($this->path), true, flags: JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw InvalidDatasetException::becauseContentIsInvalid($exception->getMessage());
        }
    }

    private function validateCategory(mixed $category, int|string $index): void
    {
        $this->validate($category, self::CATEGORY_RULES, "category {$index}");

        foreach ($category['artifacts'] as $position => $artifact) {
            $this->validate($artifact, self::ARTIFACT_RULES, "{$category['slug']} artifact {$position}");
        }
    }

    /**
     * @param  array<string, list<string>>  $rules
     */
    private function validate(mixed $data, array $rules, string $where): void
    {
        $errors = Validator::make((array) $data, $rules)->errors();

        if ($errors->isNotEmpty()) {
            throw InvalidDatasetException::becauseContentIsInvalid("{$where}: {$errors->first()}");
        }
    }
}
