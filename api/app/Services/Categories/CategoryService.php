<?php

declare(strict_types=1);

namespace App\Services\Categories;

use App\Repositories\ArtifactRepository;
use App\Repositories\CategoryRepository;

final class CategoryService
{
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
}
