<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Artifact;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * An artifact after the answer, with its year and the credits of the museum.
 *
 * @mixin Artifact
 */
final class RevealedArtifactResource extends JsonResource
{
    /**
     * @return array<string, int|string|null>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'image_url' => $this->image_url,
            'year' => $this->year,
            'material' => $this->material,
            'description' => $this->description,
            'data_provider' => $this->data_provider,
            'rights_url' => $this->rights_url,
            'source_url' => $this->source_url,
        ];
    }
}
