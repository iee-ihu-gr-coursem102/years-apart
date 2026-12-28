<?php

declare(strict_types=1);

namespace App\DTOs\Dataset;

/**
 * One approved artifact in the sample dataset file.
 */
final readonly class DatasetArtifact
{
    public function __construct(
        public string $europeanaId,
        public string $title,
        public ?string $titleOriginal,
        public int $year,
        public ?string $dateRaw,
        public ?string $material,
        public ?string $description,
        public ?string $descriptionOriginal,
        public string $imageUrl,
        public ?string $sourceUrl,
        public ?string $rightsUrl,
        public ?string $dataProvider,
    ) {}

    /**
     * @param  array<string, int|string|null>  $data  Keyed by `artifacts` column name.
     */
    public static function fromArray(array $data): self
    {
        return new self(
            europeanaId: $data['europeana_id'],
            title: $data['title'],
            titleOriginal: $data['title_original'] ?? null,
            year: $data['year'],
            dateRaw: $data['date_raw'] ?? null,
            material: $data['material'] ?? null,
            description: $data['description'] ?? null,
            descriptionOriginal: $data['description_original'] ?? null,
            imageUrl: $data['image_url'],
            sourceUrl: $data['source_url'] ?? null,
            rightsUrl: $data['rights_url'] ?? null,
            dataProvider: $data['data_provider'] ?? null,
        );
    }

    /**
     * Column values for the `artifacts` table, also the shape stored in the JSON file.
     *
     * @return array<string, int|string|null>
     */
    public function toAttributes(): array
    {
        return [
            'europeana_id' => $this->europeanaId,
            'title' => $this->title,
            'title_original' => $this->titleOriginal,
            'year' => $this->year,
            'date_raw' => $this->dateRaw,
            'material' => $this->material,
            'description' => $this->description,
            'description_original' => $this->descriptionOriginal,
            'image_url' => $this->imageUrl,
            'source_url' => $this->sourceUrl,
            'rights_url' => $this->rightsUrl,
            'data_provider' => $this->dataProvider,
        ];
    }
}
