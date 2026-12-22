<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ArtifactStatus;
use Database\Factories\CategoryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['slug', 'name', 'description', 'icon'])]
class Category extends Model
{
    /** @use HasFactory<CategoryFactory> */
    use HasFactory;

    /**
     * All artifacts in this category, whatever their review status.
     *
     * @return HasMany<Artifact, $this>
     */
    public function artifacts(): HasMany
    {
        return $this->hasMany(Artifact::class);
    }

    /**
     * Artifacts in this category that are approved for gameplay.
     *
     * @return HasMany<Artifact, $this>
     */
    public function approvedArtifacts(): HasMany
    {
        return $this->artifacts()->where('status', ArtifactStatus::Approved);
    }

    /**
     * Completed games played in this category.
     *
     * @return HasMany<Game, $this>
     */
    public function games(): HasMany
    {
        return $this->hasMany(Game::class);
    }
}
