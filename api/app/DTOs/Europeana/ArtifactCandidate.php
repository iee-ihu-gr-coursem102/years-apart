<?php

declare(strict_types=1);

namespace App\DTOs\Europeana;

/**
 * A Europeana record that passed English-text, image-URL and date checks and is ready to be stored as pending.
 */
final readonly class ArtifactCandidate
{
    public function __construct(
        public string $europeanaId,
        public string $title,
        public ?string $titleOriginal,
        public string $description,
        public ?string $descriptionOriginal,
        public int $year,
        public string $dateRaw,
        public ?string $material,
        public string $imageUrl,
        public ?string $sourceUrl,
        public ?string $rightsUrl,
        public ?string $dataProvider,
    ) {}

    /**
     * Column values for the `artifacts` table.
     *
     * @return array<string, int|string|null>
     */
    public function toAttributes(): array
    {
        return [
            'europeana_id' => $this->europeanaId,
            'title' => $this->title,
            'title_original' => $this->titleOriginal,
            'description' => $this->description,
            'description_original' => $this->descriptionOriginal,
            'year' => $this->year,
            'date_raw' => $this->dateRaw,
            'material' => $this->material,
            'image_url' => $this->imageUrl,
            'source_url' => $this->sourceUrl,
            'rights_url' => $this->rightsUrl,
            'data_provider' => $this->dataProvider,
        ];
    }
}
