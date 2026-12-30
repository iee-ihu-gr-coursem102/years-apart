<?php

declare(strict_types=1);

namespace App\Services\Categories;

use App\DTOs\Categories\PlayableCategory;
use App\Models\Category;
use App\Repositories\ArtifactRepository;
use App\Repositories\CategoryRepository;

final class CategoryService
{
    /** The slug of the All Categories entry. It is not a row of the categories table. */
    public const string ALL = 'all';

    public function __construct(
        private readonly CategoryRepository $categories,
        private readonly ArtifactRepository $artifacts,
    ) {}

    /**
     * @return array<int, string>
     */
    public function options(): array
    {
        return $this->categories->namesById();
    }

    /**
     * A category that still owns artifacts is protected by ON DELETE RESTRICT.
     */
    public function canBeDeleted(int $categoryId): bool
    {
        return ! $this->artifacts->existsInCategory($categoryId);
    }

    /**
     * Every category with enough approved artifacts for a game.
     *
     * @return list<PlayableCategory>
     */
    public function playable(): array
    {
        $counts = $this->artifacts->approvedCountsByCategory();

        return $this->categories->allBySlug()
            ->filter(fn (Category $category): bool => ($counts[$category->id] ?? 0) >= config('game.min_approved_artifacts_per_category'))
            ->map(fn (Category $category): PlayableCategory => new PlayableCategory(
                $category->id, $category->slug, $category->name, $category->description, $category->icon, $counts[$category->id],
            ))
            ->values()
            ->all();
    }

    /**
     * All Categories first, then every playable category. Empty if no category is playable.
     *
     * @return list<PlayableCategory>
     */
    public function choices(): array
    {
        $playable = $this->playable();
        $total = array_sum(array_column($playable, 'approvedArtifactsCount'));

        return $playable === [] ? [] : [
            new PlayableCategory(null, self::ALL, 'All Categories', 'A mix of all the categories.', '🏛️', $total),
            ...$playable,
        ];
    }

    public function isPlayable(string $slug): bool
    {
        return in_array($slug, array_column($this->playable(), 'slug'), true);
    }
}
