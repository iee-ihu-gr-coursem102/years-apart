<?php

declare(strict_types=1);

use App\Enums\ArtifactStatus;
use App\Models\Artifact;
use App\Models\Category;
use App\Models\Game;
use App\Models\User;
use App\Services\Dataset\SampleDatasetFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;

beforeEach(function () {
    $this->datasetPath = sys_get_temp_dir().'/sample-dataset-'.uniqid().'.json';
    $this->app->instance(SampleDatasetFile::class, new SampleDatasetFile($this->datasetPath));
    writeDataset($this->datasetPath, [datasetArtifact('/1/a', -478), datasetArtifact('/1/b', 1504)]);
});

afterEach(fn () => File::delete($this->datasetPath));

/**
 * @return array<string, int|string|null>
 */
function datasetArtifact(string $europeanaId, int $year): array
{
    return [
        'europeana_id' => $europeanaId,
        'title' => 'A vase, "with" quotes',
        'year' => $year,
        'description' => "First line.\nSecond line.",
        'image_url' => 'https://museum.example/image.jpg',
    ];
}

/**
 * @param  list<array<string, int|string|null>>  $artifacts
 */
function writeDataset(string $path, array $artifacts): void
{
    $category = ['slug' => 'ceramics', 'name' => 'Ceramics', 'description' => 'Pottery.', 'icon' => '🏺', 'artifacts' => $artifacts];
    File::put($path, json_encode(['categories' => [$category]]));
}

/**
 * @return array<string, int>
 */
function seededRowCounts(): array
{
    return [
        'users' => User::query()->count(),
        'categories' => Category::query()->count(),
        'artifacts' => Artifact::query()->count(),
        'games' => Game::query()->count(),
    ];
}

it('seeds an admin, members, approved artifacts and games', function () {
    $this->artisan('dev:seed')->expectsOutputToContain('Local database seeded.')->assertSuccessful();

    $admin = User::query()->where('email', 'admin@yearsapart.test')->sole();
    expect($admin->is_admin)->toBeTrue()
        ->and(Hash::check('password123', $admin->password))->toBeTrue()
        ->and(User::query()->where('is_admin', false)->count())->toBe(3)
        ->and(Artifact::query()->where('status', ArtifactStatus::Approved)->orderBy('year')->pluck('year')->all())->toBe([-478, 1504])
        ->and(Category::query()->sole()->icon)->toBe('🏺')
        ->and(Game::query()->whereNotNull('category_id')->count())->toBe(12);
});

it('creates no duplicates when it runs again', function () {
    $this->artisan('dev:seed')->assertSuccessful();
    $counts = seededRowCounts();

    $this->travel(1)->day();
    $this->artisan('dev:seed')->assertSuccessful();

    expect(seededRowCounts())->toBe($counts);
});

it('never changes records that already exist', function () {
    $category = Category::factory()->create(['slug' => 'ceramics', 'name' => 'My ceramics']);
    Artifact::factory()->for($category)->rejected()->create(['europeana_id' => '/1/a', 'title' => 'My title']);

    $this->artisan('dev:seed')->assertSuccessful();

    expect($category->refresh()->name)->toBe('My ceramics')
        ->and(Artifact::query()->where('europeana_id', '/1/a')->sole())
        ->title->toBe('My title')
        ->status->toBe(ArtifactStatus::Rejected);
});

it('refuses to run in production and writes nothing', function () {
    $this->app->detectEnvironment(fn (): string => 'production');

    $this->artisan('dev:seed')->expectsOutputToContain('refuses to run in production')->assertFailed();

    expect(array_sum(seededRowCounts()))->toBe(0);
});

it('writes nothing when the dataset is invalid', function (Closure $breakFile, string $error) {
    $breakFile($this->datasetPath);

    $this->artisan('dev:seed')->expectsOutputToContain($error)->assertFailed();

    expect(array_sum(seededRowCounts()))->toBe(0);
})->with([
    'year 0' => [fn (string $path) => writeDataset($path, [datasetArtifact('/1/a', 0)]), 'The selected year is invalid.'],
    'malformed JSON' => [fn (string $path) => File::put($path, '{'), 'The dataset file is invalid'],
    'missing file' => [fn (string $path) => File::delete($path), 'Dataset file not found'],
]);
