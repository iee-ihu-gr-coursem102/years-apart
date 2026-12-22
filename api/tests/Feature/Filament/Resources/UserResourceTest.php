<?php

declare(strict_types=1);

use App\Filament\Resources\Users\Pages\EditUser;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Models\Game;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function () {
    $this->admin = User::factory()->admin()->create();
    $this->actingAs($this->admin);
});

it('shows how each user signs in', function () {
    $local = User::factory()->create();
    $github = User::factory()->githubOnly()->create();

    Livewire::test(ListUsers::class)
        ->assertTableColumnStateSet('auth_type', 'Local Password', $local)
        ->assertTableColumnStateSet('auth_type', 'GitHub OAuth', $github);
});

it('searches users by nickname and email', function () {
    $match = User::factory()->create(['nickname' => 'herodotus', 'email' => 'historian@example.com']);
    $other = User::factory()->create(['nickname' => 'thucydides', 'email' => 'general@example.com']);

    Livewire::test(ListUsers::class)
        ->searchTable('historian')
        ->assertCanSeeTableRecords([$match])
        ->assertCanNotSeeTableRecords([$other]);
});

it('grants and revokes admin rights through the edit form', function (bool $isAdmin) {
    $user = User::factory()->create();
    $user->forceFill(['is_admin' => ! $isAdmin])->save();

    Livewire::test(EditUser::class, ['record' => $user->getRouteKey()])
        ->assertFormSet(['is_admin' => ! $isAdmin])
        ->fillForm(['nickname' => 'renamed', 'is_admin' => $isAdmin])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($user->refresh())->is_admin->toBe($isAdmin)->nickname->toBe('renamed');
})->with(['grant' => [true], 'revoke' => [false]]);

it('keeps is_admin out of mass assignment', function () {
    $user = User::factory()->create();

    $user->fill(['is_admin' => true])->save();

    expect($user->refresh()->is_admin)->toBeFalse();
});

it('does not let an administrator remove their own access or delete themselves', function () {
    Livewire::test(EditUser::class, ['record' => $this->admin->getRouteKey()])
        ->assertFormFieldDisabled('is_admin')
        ->assertActionHidden('delete');
    Livewire::test(ListUsers::class)->assertTableActionHidden('delete', $this->admin);
});

it('deletes a user together with their games', function () {
    $game = Game::factory()->create();
    $player = $game->user;

    Livewire::test(ListUsers::class)->callTableAction('delete', $player);

    $this->assertModelMissing($player);
    $this->assertModelMissing($game);
});
