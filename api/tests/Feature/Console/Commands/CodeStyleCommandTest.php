<?php

declare(strict_types=1);

use Illuminate\Process\PendingProcess;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;

it('runs Pint and passes on its result', function (string $command, array $options, int $exitCode) {
    Process::fake(['*' => Process::result('Pint output', exitCode: $exitCode)]);

    $this->artisan($command)->assertExitCode($exitCode);

    Process::assertRan(fn (PendingProcess $process): bool => $process->command === [PHP_BINARY, base_path('vendor/bin/pint'), ...$options]);
})->with([
    'fix' => ['cs', [], 0],
    'only check, problems found' => ['cs --test', ['--test'], 1],
]);

it('fails with a clear message when Pint is not installed', function () {
    Process::fake();
    File::partialMock()->shouldReceive('exists')->with(base_path('vendor/bin/pint'))->andReturnFalse();

    $this->artisan('cs')->expectsOutputToContain('Laravel Pint is not installed')->assertFailed();

    Process::assertNothingRan();
});
