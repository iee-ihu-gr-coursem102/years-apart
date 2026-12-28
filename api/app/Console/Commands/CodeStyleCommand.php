<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;

/**
 * Runs Laravel Pint. It is a development package, so it does not exist in production.
 */
final class CodeStyleCommand extends Command
{
    protected $signature = 'cs {--test : Only report the problems, without changing any file}';

    protected $description = 'Fix the code style with Laravel Pint';

    public function handle(): int
    {
        $pint = base_path('vendor/bin/pint');

        if (! File::exists($pint)) {
            $this->components->error('Laravel Pint is not installed. It is only available in development.');

            return self::FAILURE;
        }

        $command = [PHP_BINARY, $pint, ...($this->option('test') ? ['--test'] : [])];

        return Process::path(base_path())
            ->forever()
            ->run($command, fn (string $type, string $output) => $this->output->write($output))
            ->exitCode();
    }
}
