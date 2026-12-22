<?php

declare(strict_types=1);

namespace App\Filament\Resources\Artifacts\Actions;

use App\Enums\ArtifactStatus;
use App\Models\Artifact;
use App\Services\Artifacts\ArtifactCurationService;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Collection;

/**
 * Approve / reject actions for one artifact row or a selection of rows.
 */
final class ArtifactStatusActions
{
    public static function row(ArtifactStatus $status): Action
    {
        return Action::make(self::name($status))
            ->label(self::label($status))
            ->icon(self::icon($status))
            ->color($status->color())
            ->hidden(fn (Artifact $record): bool => $record->status === $status)
            ->action(fn (Artifact $record, ArtifactCurationService $curation) => $curation->setStatus([$record->getKey()], $status))
            ->successNotificationTitle('Artifact '.mb_strtolower($status->label()));
    }

    public static function bulk(ArtifactStatus $status): BulkAction
    {
        return BulkAction::make(self::name($status).'Selected')
            ->label(self::label($status).' selected')
            ->icon(self::icon($status))
            ->color($status->color())
            ->requiresConfirmation()
            ->action(fn (Collection $records, ArtifactCurationService $curation) => $curation->setStatus($records->modelKeys(), $status))
            ->deselectRecordsAfterCompletion()
            ->successNotificationTitle('Selected artifacts '.mb_strtolower($status->label()));
    }

    private static function name(ArtifactStatus $status): string
    {
        return $status === ArtifactStatus::Approved ? 'approve' : 'reject';
    }

    private static function label(ArtifactStatus $status): string
    {
        return $status === ArtifactStatus::Approved ? 'Approve' : 'Reject';
    }

    private static function icon(ArtifactStatus $status): Heroicon
    {
        return $status === ArtifactStatus::Approved ? Heroicon::OutlinedCheckCircle : Heroicon::OutlinedXCircle;
    }
}
