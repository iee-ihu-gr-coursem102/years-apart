<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| Feature tests boot the Laravel application and run against the MySQL
| `years_apart_testing` database (see phpunit.xml), refreshed per test.
|
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

/*
|--------------------------------------------------------------------------
| Europeana fixtures
|--------------------------------------------------------------------------
|
| Real Europeana Search API responses (profile=rich), captured once, trimmed
| and with the API key redacted. Tests never call Europeana live.
|
*/

/**
 * @return array<string, mixed>
 */
function europeanaFixture(string $name): array
{
    return json_decode((string) file_get_contents(__DIR__."/Fixtures/europeana/{$name}.json"), true, flags: JSON_THROW_ON_ERROR);
}

/**
 * @return list<array<string, mixed>>
 */
function europeanaItems(string $name): array
{
    return europeanaFixture($name)['items'];
}

/*
|--------------------------------------------------------------------------
| Session helpers
|--------------------------------------------------------------------------
|
| Requests in one test share the signed-in user in memory. These helpers make
| a request depend only on its session cookie, like a real browser.
|
*/

/**
 * Send the next requests from the SPA's origin, with the given session cookie or none.
 */
function fromSpa(?string $sessionId = null): TestCase
{
    config(['sanctum.stateful' => ['spa.test']]);
    app('auth')->forgetGuards();
    app()->forgetInstance('auth.driver');
    app('session.store')->flush();

    return test()
        ->withHeader('Origin', 'https://spa.test')
        ->withCredentials()
        ->withCookie(config('session.cookie'), $sessionId ?? 'no-session');
}

/**
 * @param  TestResponse<Response>  $response
 */
function sessionIdOf(TestResponse $response): string
{
    return $response->getCookie(config('session.cookie'))->getValue();
}
