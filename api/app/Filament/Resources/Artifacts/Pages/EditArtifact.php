<?php

declare(strict_types=1);

namespace App\Filament\Resources\Artifacts\Pages;

use App\Filament\Resources\Artifacts\ArtifactResource;
use Filament\Resources\Pages\EditRecord;

class EditArtifact extends EditRecord
{
    protected static string $resource = ArtifactResource::class;
}
