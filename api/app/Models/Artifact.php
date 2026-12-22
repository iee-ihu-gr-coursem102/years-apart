<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ArtifactStatus;
use Database\Factories\ArtifactFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A curated Europeana artifact. `year` is signed: negative = BCE, positive = CE, never 0.
 */
#[Fillable([
    'europeana_id',
    'category_id',
    'title',
    'title_original',
    'year',
    'date_raw',
    'material',
    'description',
    'description_original',
    'image_url',
    'source_url',
    'rights_url',
    'data_provider',
    'status',
])]
class Artifact extends Model
{
    /** @use HasFactory<ArtifactFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'year' => 'integer',
            'status' => ArtifactStatus::class,
        ];
    }

    /**
     * The category this artifact belongs to.
     *
     * @return BelongsTo<Category, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * Only artifacts approved for gameplay.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function approved(Builder $query): void
    {
        $query->where('status', ArtifactStatus::Approved);
    }
}
