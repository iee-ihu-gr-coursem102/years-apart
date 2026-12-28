<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Artifact;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * An artifact before the answer. Allow-list: any other field could help the player cheat.
 *
 * @mixin Artifact
 */
final class HiddenArtifactResource extends JsonResource
{
    /**
     * @return array{id: int, title: string, image_url: string}
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'image_url' => $this->image_url,
        ];
    }
}
