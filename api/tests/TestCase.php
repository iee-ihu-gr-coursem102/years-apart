<?php

namespace Tests;

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Http;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    /**
     * Refuse to boot tests unless they target the testing environment and a `*_testing` database,
     * so RefreshDatabase can never wipe the development database.
     */
    public function createApplication(): Application
    {
        $app = parent::createApplication();
        $connection = $app['config']->get('database.default');
        $database = (string) $app['config']->get("database.connections.{$connection}.database");

        if (! $app->runningUnitTests() || ! str_ends_with($database, '_testing')) {
            throw new RuntimeException("Refusing to run tests in environment [{$app->environment()}] against database [{$database}]. Check the <env>/<server> entries in phpunit.xml.");
        }

        return $app;
    }

    /**
     * Any outgoing HTTP request without a matching Http::fake() fails, so no test ever reaches Europeana or a museum server.
     */
    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
    }
}
