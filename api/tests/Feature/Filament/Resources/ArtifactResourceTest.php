<?php

declare(strict_types=1);

use App\Contracts\EuropeanaClientInterface;
use App\Enums\ArtifactStatus;
use App\Filament\Resources\Artifacts\Pages\EditArtifact;
use App\Filament\Resources\Artifacts\Pages\ListArtifacts;
use App\Models\Artifact;
use App\Models\Category;
use App\Models\User;
use App\Services\Europeana\Exceptions\EuropeanaUnavailableException;
use App\Services\Europeana\Exceptions\MissingApiKeyException;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\Fakes\FakeEuropeanaClient;

beforeEach(function () {
    $this->actingAs(User::factory()->admin()->create());
});

describe('import from Europeana', function () {
    it('imports a batch and reports the summary', function () {
        $category = Category::factory()->create();
        $client = new FakeEuropeanaClient(europeanaItems('ancient_bce'));
        app()->instance(EuropeanaClientInterface::class, $client);
        Http::fake(['https://finds.org.uk/images/thumbnails/*' => Http::response('', 200)]);

        Livewire::test(ListArtifacts::class)
            ->callAction('importFromEuropeana', data: ['category_id' => $category->id, 'query' => 'alexander coin', 'rows' => 20])
            ->assertHasNoActionErrors()
            ->assertNotified(
                Notification::make()
                    ->title('Europeana import finished')
                    ->body('Imported: 2. Skipped duplicates: 0. Discarded: 1 invalid date, 0 non-English, 0 broken or missing image.')
                    ->success()
                    ->persistent(),
            );

        expect($client->lastCriteria)->query->toBe('alexander coin')->rows->toBe(20);
        expect(Artifact::query()->where('category_id', $category->id)->where('status', ArtifactStatus::Pending)->count())->toBe(2);
    });

    it('shows an English error notification when Europeana fails', function (Throwable $failure, string $message) {
        $category = Category::factory()->create();
        app()->instance(EuropeanaClientInterface::class, new FakeEuropeanaClient(failure: $failure));

        Livewire::test(ListArtifacts::class)
            ->callAction('importFromEuropeana', data: ['category_id' => $category->id, 'query' => 'coin', 'rows' => 15])
            ->assertNotified(
                Notification::make()->title('Europeana import failed')->body($message)->danger()->persistent(),
            );

        expect(Artifact::query()->count())->toBe(0);
    })->with([
        'missing API key' => [new MissingApiKeyException, 'The Europeana API key is not configured. Set EUROPEANA_API_KEY in the .env file.'],
        'Europeana down' => [EuropeanaUnavailableException::becauseOfStatus(503), 'Europeana returned an error (HTTP 503). Please try again later.'],
    ]);

    it('validates the import form', function (array $data, array $errors) {
        $client = new FakeEuropeanaClient;
        app()->instance(EuropeanaClientInterface::class, $client);

        Livewire::test(ListArtifacts::class)
            ->callAction('importFromEuropeana', data: $data)
            ->assertHasActionErrors($errors);

        expect($client->lastCriteria)->toBeNull();
    })->with([
        'nothing filled in' => [['category_id' => null, 'query' => '', 'rows' => null], ['category_id' => 'required', 'query' => 'required', 'rows' => 'required']],
        'batch too large' => [['query' => 'coin', 'rows' => 101], ['rows' => 'max']],
        'batch too small' => [['query' => 'coin', 'rows' => 0], ['rows' => 'min']],
    ]);
});

describe('status actions', function () {
    it('approves or rejects one artifact from its row', function (string $action, ArtifactStatus $expected) {
        $artifact = Artifact::factory()->create();

        Livewire::test(ListArtifacts::class)->callTableAction($action, $artifact);

        expect($artifact->refresh()->status)->toBe($expected);
    })->with([
        'approve' => ['approve', ArtifactStatus::Approved],
        'reject' => ['reject', ArtifactStatus::Rejected],
    ]);

    it('approves or rejects the selected artifacts in bulk', function (string $action, ArtifactStatus $expected) {
        $selected = Artifact::factory()->count(2)->create();
        $untouched = Artifact::factory()->create();

        Livewire::test(ListArtifacts::class)->callTableBulkAction($action, $selected);

        expect($selected->map(fn (Artifact $artifact) => $artifact->refresh()->status)->all())->toBe([$expected, $expected])
            ->and($untouched->refresh()->status)->toBe(ArtifactStatus::Pending);
    })->with([
        'approve' => ['approveSelected', ArtifactStatus::Approved],
        'reject' => ['rejectSelected', ArtifactStatus::Rejected],
    ]);
});

describe('table', function () {
    it('filters artifacts by status and category', function () {
        $category = Category::factory()->create();
        $approvedInCategory = Artifact::factory()->approved()->for($category)->create();
        $pendingInCategory = Artifact::factory()->for($category)->create();
        $approvedElsewhere = Artifact::factory()->approved()->create();

        Livewire::test(ListArtifacts::class)
            ->filterTable('status', ArtifactStatus::Approved->value)
            ->filterTable('category', $category->id)
            ->assertCanSeeTableRecords([$approvedInCategory])
            ->assertCanNotSeeTableRecords([$pendingInCategory, $approvedElsewhere]);
    });

    it('opens on pending artifacts with their description and remembers changed filters', function () {
        $pending = Artifact::factory()->create(['description' => 'A bronze boar from a grave.']);
        $approved = Artifact::factory()->approved()->create();

        Livewire::test(ListArtifacts::class)
            ->assertCanSeeTableRecords([$pending])
            ->assertCanNotSeeTableRecords([$approved])
            ->assertSee('A bronze boar from a grave.')
            ->filterTable('status', ArtifactStatus::Approved->value);

        Livewire::test(ListArtifacts::class)
            ->assertCanSeeTableRecords([$approved])
            ->assertCanNotSeeTableRecords([$pending]);
    });

    it('shows years as BCE or CE', function () {
        $artifact = Artifact::factory()->create(['year' => -478]);

        Livewire::test(ListArtifacts::class)->assertTableColumnFormattedStateSet('year', '478 BCE', $artifact);
    });
});

describe('edit', function () {
    it('saves curated English fields and a BCE year', function () {
        $artifact = Artifact::factory()->create();
        $category = Category::factory()->create();

        Livewire::test(EditArtifact::class, ['record' => $artifact->getRouteKey()])
            ->fillForm([
                'title' => 'Red-figure kylix',
                'category_id' => $category->id,
                'year' => -478,
                'material' => 'Terracotta',
                'description' => 'Drinking cup.',
                'status' => ArtifactStatus::Approved->value,
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        expect($artifact->refresh())
            ->title->toBe('Red-figure kylix')
            ->category_id->toBe($category->id)
            ->year->toBe(-478)
            ->material->toBe('Terracotta')
            ->description->toBe('Drinking cup.')
            ->status->toBe(ArtifactStatus::Approved);
    });

    it('rejects year 0', function () {
        $artifact = Artifact::factory()->create(['year' => 1504]);

        Livewire::test(EditArtifact::class, ['record' => $artifact->getRouteKey()])
            ->fillForm(['year' => 0])
            ->call('save')
            ->assertHasFormErrors(['year' => 'not_in']);

        expect($artifact->refresh()->year)->toBe(1504);
    });

    it('shows the Europeana reference links opening safely in a new tab', function () {
        $artifact = Artifact::factory()->create();

        Livewire::test(EditArtifact::class, ['record' => $artifact->getRouteKey()])
            ->assertSeeHtml('href="'.e($artifact->source_url).'" target="_blank" rel="noopener noreferrer"')
            ->assertSeeHtml('href="'.e($artifact->rights_url).'" target="_blank" rel="noopener noreferrer"');
    });
});
