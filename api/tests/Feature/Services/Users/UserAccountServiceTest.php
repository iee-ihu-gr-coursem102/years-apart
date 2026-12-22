<?php

declare(strict_types=1);

use App\DTOs\Users\UserProfileData;
use App\Models\User;
use App\Services\Users\UserAccountService;

it('lets an administrator change another user\'s admin flag', function () {
    $admin = User::factory()->admin()->create();
    $user = User::factory()->create();

    app(UserAccountService::class)->updateByAdmin($user, new UserProfileData('renamed', $user->email, true), $admin);

    expect($user->refresh())->is_admin->toBeTrue()->nickname->toBe('renamed');
});

it('never lets an administrator change their own admin flag', function () {
    $admin = User::factory()->admin()->create();

    app(UserAccountService::class)->updateByAdmin($admin, new UserProfileData('still-admin', $admin->email, false), $admin);

    expect($admin->refresh())->is_admin->toBeTrue()->nickname->toBe('still-admin');
});

it('reports whether an email is already used', function () {
    User::factory()->create(['email' => 'taken@example.com']);

    $service = app(UserAccountService::class);

    expect($service->isEmailTaken('taken@example.com'))->toBeTrue()
        ->and($service->isEmailTaken('free@example.com'))->toBeFalse();
});
