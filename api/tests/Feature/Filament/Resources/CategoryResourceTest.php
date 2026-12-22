<?php

declare(strict_types=1);

use App\Filament\Resources\Categories\Pages\CreateCategory;
use App\Filament\Resources\Categories\Pages\EditCategory;
use App\Filament\Resources\Categories\Pages\ListCategories;
use App\Models\Artifact;
use App\Models\Category;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function () {
    $this->actingAs(User::factory()->admin()->create());
});

it('shows total, approved and pending artifact counts', function () {
    $category = Category::factory()->create();
    Artifact::factory()->approved()->count(2)->for($category)->create();
    Artifact::factory()->count(3)->for($category)->create();
    Artifact::factory()->rejected()->for($category)->create();

    Livewire::test(ListCategories::class)
        ->assertTableColumnStateSet('artifacts_count', 6, $category)
        ->assertTableColumnStateSet('approved_artifacts_count', 2, $category)
        ->assertTableColumnStateSet('pending_artifacts_count', 3, $category);
});

it('creates a category', function () {
    Livewire::test(CreateCategory::class)
        ->fillForm(['name' => 'Ancient Greece', 'slug' => 'ancient-greece', 'description' => 'Greek antiquities.', 'icon' => 'amphora'])
        ->call('create')
        ->assertHasNoFormErrors();

    $this->assertDatabaseHas('categories', ['name' => 'Ancient Greece', 'slug' => 'ancient-greece', 'icon' => 'amphora']);
});

it('rejects a duplicate or malformed slug', function (string $slug, string $rule) {
    Category::factory()->create(['slug' => 'paintings']);

    Livewire::test(CreateCategory::class)
        ->fillForm(['name' => 'Paintings', 'slug' => $slug])
        ->call('create')
        ->assertHasFormErrors(['slug' => $rule]);
})->with([
    'duplicate' => ['paintings', 'unique'],
    'spaces' => ['old paintings', 'alpha_dash'],
]);

it('offers delete only for categories without artifacts', function () {
    $empty = Category::factory()->create();
    $owner = Category::factory()->create();
    Artifact::factory()->for($owner)->create();

    Livewire::test(ListCategories::class)
        ->assertTableActionVisible('delete', $empty)
        ->assertTableActionHidden('delete', $owner);
    Livewire::test(EditCategory::class, ['record' => $owner->getRouteKey()])
        ->assertActionHidden('delete');
});

it('deletes an empty category', function () {
    $category = Category::factory()->create();

    Livewire::test(ListCategories::class)->callTableAction('delete', $category);

    $this->assertModelMissing($category);
});

it('keeps categories that own artifacts when bulk deleting, with a clear notification instead of an error', function () {
    $empty = Category::factory()->create();
    $owner = Category::factory()->create();
    Artifact::factory()->for($owner)->create();

    Livewire::test(ListCategories::class)
        ->callTableBulkAction('delete', [$empty, $owner])
        ->assertNotified();

    $this->assertModelMissing($empty);
    $this->assertModelExists($owner);
});
