<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\Category;

final class CategoryRepository
{
    public function namesById(): array
    {
        return Category::query()->orderBy('name')->pluck('name', 'id')->all();
    }
}
