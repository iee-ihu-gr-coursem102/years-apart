<?php

declare(strict_types=1);

use App\Models\Artifact;
use App\Models\Category;
use App\Services\Dataset\SampleDatasetFile;
use Illuminate\Support\Facades\File;

beforeEach(function () {
    $this->datasetPath = sys_get_temp_dir().'/sample-dataset-'.uniqid().'.json';
    $this->app->instance(SampleDatasetFile::class, new SampleDatasetFile($this->datasetPath));
});

afterEach(fn () => File::delete($this->datasetPath));

it('exports only approved artifacts and warns about categories that are not playable', function () {
    $category = Category::factory()->create(['slug' => 'ceramics', 'name' => 'Ceramics']);
    Artifact::factory()->for($category)->approved()->create(['europeana_id' => '/1/approved']);
    Artifact::factory()->for($category)->create();
    Artifact::factory()->for($category)->rejected()->create();

    $this->artisan('dev:export')
        ->expectsOutputToContain('Ceramics has fewer than 20 approved artifacts')
        ->assertSuccessful();

    $exported = File::json($this->datasetPath)['categories'];
    expect($exported)->toHaveCount(1)
        ->and(array_column($exported[0]['artifacts'], 'europeana_id'))->toBe(['/1/approved']);
});

it('keeps the existing file when nothing is approved', function () {
    File::put($this->datasetPath, 'previous export');
    Artifact::factory()->create();

    $this->artisan('dev:export')->expectsOutputToContain('no approved artifacts')->assertFailed();

    expect(File::get($this->datasetPath))->toBe('previous export');
});

it('gives the same data back when the export is seeded into an empty database', function () {
    $columns = ['europeana_id', 'title', 'title_original', 'year', 'date_raw', 'material', 'description', 'description_original', 'image_url', 'source_url', 'rights_url', 'data_provider', 'status'];
    $artifacts = fn (): array => Artifact::query()->orderBy('europeana_id')->get($columns)->toArray();
    Artifact::factory()->count(3)->approved()->create(['description' => "Line one, \"quoted\"\nΓραμμή δύο", 'material' => null]);
    $before = $artifacts();

    $this->artisan('dev:export')->assertSuccessful();
    Artifact::query()->delete();
    Category::query()->delete();
    $this->artisan('dev:seed')->assertSuccessful();

    expect($artifacts())->toBe($before);
});
