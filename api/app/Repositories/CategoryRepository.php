<?php

declare(strict_types=1);

namespace App\Repositories;

use App\DTOs\Dataset\DatasetCategory;
use App\Models\Category;
use Illuminate\Database\Eloquent\Collection;

final class CategoryRepository
{
    public function namesById(): array
    {
        return Category::query()->orderBy('name')->pluck('name', 'id')->all();
    }

    /**
     * @return Collection<int, Category>
     */
    public function allBySlug(): Collection
    {
        return Category::query()->orderBy('slug')->get();
    }

    /**
     * @param  list<int>  $categoryIds
     * @return Collection<int, Category>
     */
    public function byId(array $categoryIds): Collection
    {
        return Category::query()->whereKey($categoryIds)->get();
    }

    /**
     * @return array<string, int>
     */
    public function idsBySlug(): array
    {
        return Category::query()->pluck('id', 'slug')->all();
    }

    /**
     * Uses INSERT IGNORE, so a category whose slug already exists is never updated.
     *
     * @param  list<DatasetCategory>  $categories
     * @return int The number of categories created.
     */
    public function insertMissing(array $categories): int
    {
        $now = now();
        $rows = array_map(fn (DatasetCategory $category): array => [
            ...$category->toAttributes(),
            'created_at' => $now,
            'updated_at' => $now,
        ], $categories);

        return $rows === [] ? 0 : Category::query()->insertOrIgnore($rows);
    }
}
