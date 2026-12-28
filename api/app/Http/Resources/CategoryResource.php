<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\DTOs\Categories\PlayableCategory;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin PlayableCategory
 */
final class CategoryResource extends JsonResource
{
    /**
     * @return array{slug: string, name: string, description: string|null, icon: string|null, approved_artifacts_count: int}
     */
    public function toArray(Request $request): array
    {
        return [
            'slug' => $this->slug,
            'name' => $this->name,
            'description' => $this->description,
            'icon' => $this->icon,
            'approved_artifacts_count' => $this->approvedArtifactsCount,
        ];
    }
}
