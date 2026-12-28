<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\DTOs\Dataset\SeedSummary;
use App\Services\Dataset\Exceptions\InvalidDatasetException;
use App\Services\Dataset\LocalSeedService;
use App\Services\Dataset\SampleMembers;
use Illuminate\Console\Command;

/**
 * JSON file -> local database, plus sample accounts and games. Safe to repeat; refuses to run in production.
 */
final class DevSeedCommand extends Command
{
    protected $signature = 'dev:seed';

    protected $description = 'Fill the local database with categories, approved artifacts, sample accounts and games (never in production)';

    public function handle(LocalSeedService $seeder): int
    {
        if ($this->laravel->isProduction()) {
            $this->components->error('dev:seed is for local development only and refuses to run in production.');

            return self::FAILURE;
        }

        try {
            $this->report($seeder->seed());
        } catch (InvalidDatasetException $exception) {
            $this->components->error($exception->getMessage());

            return self::FAILURE;
        }

        return self::SUCCESS;
    }

    private function report(SeedSummary $summary): void
    {
        $this->components->info('Local database seeded.');
        $this->components->twoColumnDetail('Users created', (string) $summary->users);
        $this->components->twoColumnDetail('Categories created', (string) $summary->categories);
        $this->components->twoColumnDetail('Artifacts created', (string) $summary->artifacts);
        $this->components->twoColumnDetail('Artifacts skipped (already in the database)', (string) $summary->skippedArtifacts);
        $this->components->twoColumnDetail('Games created', (string) $summary->games);
        $this->components->twoColumnDetail('Admin login for /admin', SampleMembers::ADMIN_EMAIL.' / '.SampleMembers::PASSWORD);
    }
}
