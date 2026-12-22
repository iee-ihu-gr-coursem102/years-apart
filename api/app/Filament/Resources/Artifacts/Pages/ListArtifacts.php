<?php

declare(strict_types=1);

namespace App\Filament\Resources\Artifacts\Pages;

use App\Filament\Resources\Artifacts\Actions\ImportFromEuropeanaAction;
use App\Filament\Resources\Artifacts\ArtifactResource;
use Filament\Resources\Pages\ListRecords;

class ListArtifacts extends ListRecords
{
    protected static string $resource = ArtifactResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ImportFromEuropeanaAction::make(),
        ];
    }
}
