<?php

declare(strict_types=1);

namespace App\DTOs\Dataset;

/**
 * One category in the sample dataset file, with its approved artifacts.
 */
final readonly class DatasetCategory
{
    /**
     * @param  list<DatasetArtifact>  $artifacts
     */
    public function __construct(
        public string $slug,
        public string $name,
        public ?string $description,
        public ?string $icon,
        public array $artifacts,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            slug: $data['slug'],
            name: $data['name'],
            description: $data['description'] ?? null,
            icon: $data['icon'] ?? null,
            artifacts: array_map(DatasetArtifact::fromArray(...), array_values($data['artifacts'])),
        );
    }

    /**
     * Column values for the `categories` table.
     *
     * @return array<string, string|null>
     */
    public function toAttributes(): array
    {
        return [
            'slug' => $this->slug,
            'name' => $this->name,
            'description' => $this->description,
            'icon' => $this->icon,
        ];
    }

    /**
     * The shape stored in the JSON file.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            ...$this->toAttributes(),
            'artifacts' => array_map(fn (DatasetArtifact $artifact): array => $artifact->toAttributes(), $this->artifacts),
        ];
    }

    /**
     * The years of this category's artifacts, oldest first.
     *
     * @return list<int>
     */
    public function years(): array
    {
        $years = array_map(fn (DatasetArtifact $artifact): int => $artifact->year, $this->artifacts);
        sort($years);

        return $years;
    }
}
