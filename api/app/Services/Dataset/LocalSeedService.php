<?php

declare(strict_types=1);

namespace App\Services\Dataset;

use App\DTOs\Dataset\DatasetCategory;
use App\DTOs\Dataset\SeedSummary;
use App\DTOs\Users\NewUserData;
use App\Repositories\ArtifactRepository;
use App\Repositories\CategoryRepository;
use App\Repositories\GameRepository;
use App\Repositories\UserRepository;
use App\Services\Dataset\Exceptions\InvalidDatasetException;
use Illuminate\Support\Facades\DB;

/**
 * Fills a local database with the sample dataset, accounts and games. Existing records are never changed.
 */
final class LocalSeedService
{
    public function __construct(
        private readonly SampleDatasetFile $file,
        private readonly SampleMembers $members,
        private readonly CategoryRepository $categories,
        private readonly ArtifactRepository $artifacts,
        private readonly UserRepository $users,
        private readonly GameRepository $games,
    ) {}

    /**
     * @throws InvalidDatasetException
     */
    public function seed(): SeedSummary
    {
        $dataset = $this->file->read();

        return DB::transaction(fn (): SeedSummary => $this->store($dataset));
    }

    /**
     * @param  list<DatasetCategory>  $dataset
     */
    private function store(array $dataset): SeedSummary
    {
        $users = $this->storeAccounts();
        $categories = $this->categories->insertMissing($dataset);
        $categoryIds = $this->categories->idsBySlug();
        $artifacts = $this->storeArtifacts($dataset, $categoryIds);
        $total = array_sum(array_map(fn (DatasetCategory $category): int => count($category->artifacts), $dataset));

        return new SeedSummary($users, $categories, $artifacts, $total - $artifacts, $this->storeGames($categoryIds));
    }

    private function storeAccounts(): int
    {
        $missing = array_filter(
            $this->members->accounts(),
            fn (NewUserData $account): bool => ! $this->users->emailExists($account->email),
        );
        array_walk($missing, fn (NewUserData $account) => $this->users->create($account));

        return count($missing);
    }

    /**
     * @param  list<DatasetCategory>  $dataset
     * @param  array<string, int>  $categoryIds
     */
    private function storeArtifacts(array $dataset, array $categoryIds): int
    {
        return array_sum(array_map(
            fn (DatasetCategory $category): int => $this->artifacts->insertApproved($category->artifacts, $categoryIds[$category->slug]),
            $dataset,
        ));
    }

    /**
     * @param  array<string, int>  $categoryIds
     */
    private function storeGames(array $categoryIds): int
    {
        $emails = array_map(fn (NewUserData $account): string => $account->email, $this->members->accounts());
        $created = 0;

        foreach ($this->users->idsByEmail($emails) as $email => $userId) {
            $created += $this->games->insertMissing($this->members->gamesFor($email, $userId, $categoryIds));
        }

        return $created;
    }
}
