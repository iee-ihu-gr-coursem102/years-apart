<?php

declare(strict_types=1);

use App\Enums\ArtifactStatus;
use App\Models\Artifact;
use App\Models\Game;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;

describe('artifacts', function () {
    it('rejects year 0 through the CHECK constraint', function () {
        Artifact::factory()->create(['year' => 0]);
    })->throws(QueryException::class, 'chk_artifacts_year_not_zero');

    it('persists BCE and CE years and sorts them chronologically', function () {
        Artifact::factory()->create(['year' => 1504]);
        Artifact::factory()->create(['year' => -478]);

        $years = Artifact::query()->orderBy('year')->pluck('year')->all();

        expect($years)->toBe([-478, 1504]);
    });

    it('rejects a duplicate europeana_id', function () {
        Artifact::factory()->create(['europeana_id' => '/2048128/item_duplicate']);

        Artifact::factory()->create(['europeana_id' => '/2048128/item_duplicate']);
    })->throws(UniqueConstraintViolationException::class);

    it('returns only approved artifacts from the approved scope', function () {
        $approved = Artifact::factory()->approved()->create();
        Artifact::factory()->create();
        Artifact::factory()->rejected()->create();

        $ids = Artifact::approved()->pluck('id')->all();

        expect($ids)->toBe([$approved->id]);
    });

    it('defaults new artifacts to pending', function () {
        $artifact = Artifact::factory()->create();

        expect($artifact->refresh()->status)->toBe(ArtifactStatus::Pending);
    });
});

describe('games', function () {
    it('rejects a duplicate session_uuid', function () {
        Game::factory()->create(['session_uuid' => '9b2f6a1e-0c4d-4f8a-9e3b-1a2b3c4d5e6f']);

        Game::factory()->create(['session_uuid' => '9b2f6a1e-0c4d-4f8a-9e3b-1a2b3c4d5e6f']);
    })->throws(UniqueConstraintViolationException::class);

    it('deletes a user\'s games when the user is deleted', function () {
        $game = Game::factory()->create();

        $game->user->delete();

        $this->assertModelMissing($game);
    });
});

describe('categories', function () {
    it('blocks deleting a category that still has artifacts', function () {
        $artifact = Artifact::factory()->create();

        $artifact->category->delete();
    })->throws(QueryException::class, 'a foreign key constraint fails');

    it('nulls games.category_id when a category used only by games is deleted', function () {
        $game = Game::factory()->create();

        $game->category->delete();

        expect($game->refresh()->category_id)->toBeNull();
    });
});

describe('users', function () {
    it('ignores is_admin when mass-assigned', function () {
        $user = User::create([
            'nickname' => 'mallory',
            'email' => 'mallory@example.com',
            'password' => 'secret-password',
            'is_admin' => true,
        ]);

        expect($user->refresh()->is_admin)->toBeFalse();
    });

    it('creates administrators through the admin factory state', function () {
        $user = User::factory()->admin()->create();

        expect($user->refresh()->is_admin)->toBeTrue();
    });

    it('reports no password for GitHub-only accounts', function () {
        $githubUser = User::factory()->githubOnly()->create();
        $localUser = User::factory()->create();

        expect($githubUser->hasPassword())->toBeFalse()
            ->and($localUser->hasPassword())->toBeTrue();
    });

    it('never serializes secrets or the admin flag', function () {
        $user = User::factory()->admin()->githubOnly()->create();

        expect($user->toArray())->not->toHaveKeys(['password', 'remember_token', 'is_admin', 'github_id']);
    });
});

test('artifact status labels are human-readable English', function (ArtifactStatus $status, string $label) {
    expect($status->label())->toBe($label);
})->with([
    'pending' => [ArtifactStatus::Pending, 'Pending'],
    'approved' => [ArtifactStatus::Approved, 'Approved'],
    'rejected' => [ArtifactStatus::Rejected, 'Rejected'],
]);
