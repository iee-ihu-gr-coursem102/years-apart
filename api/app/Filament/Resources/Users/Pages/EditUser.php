<?php

declare(strict_types=1);

namespace App\Filament\Resources\Users\Pages;

use App\DTOs\Users\UserProfileData;
use App\Filament\Resources\Users\UserResource;
use App\Models\User;
use App\Services\Users\UserAccountService;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditUser extends EditRecord
{
    protected static string $resource = UserResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()
                ->hidden(fn (User $record): bool => $record->is(auth()->user())),
        ];
    }

    /**
     * Saved through UserAccountService, which also stops an administrator changing their own admin flag.
     *
     * @param  User  $record
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        $profile = new UserProfileData(
            nickname: (string) $data['nickname'],
            email: (string) $data['email'],
            isAdmin: array_key_exists('is_admin', $data) ? (bool) $data['is_admin'] : null,
        );

        /** @var User $admin */
        $admin = auth()->user();

        return app(UserAccountService::class)->updateByAdmin($record, $profile, $admin);
    }
}
