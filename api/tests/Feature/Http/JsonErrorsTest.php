<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Testing\TestResponse;

/**
 * Sends the request like a client that does not ask for JSON.
 */
function apiRequest(string $method, string $path, string $accept, string $body = '{}'): TestResponse
{
    return test()->call($method, $path, server: ['CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => $accept], content: $body);
}

dataset('accept headers', ['any' => '*/*', 'web page' => 'text/html', 'none' => '', 'json' => 'application/json']);

it('returns 401 as JSON when nobody is signed in', function (string $accept, string $method, string $path) {
    apiRequest($method, $path, $accept)
        ->assertUnauthorized()
        ->assertExactJson(['message' => 'Unauthenticated.']);
})->with('accept headers')->with([
    ['GET', '/api/dashboard'],
    ['GET', '/api/me'],
    ['POST', '/api/logout'],
    ['PATCH', '/api/profile/nickname'],
    ['PATCH', '/api/profile/password'],
    ['DELETE', '/api/profile'],
]);

it('returns validation errors as JSON and never redirects', function (string $accept) {
    $message = 'Guests cannot choose a category.';

    apiRequest('POST', '/api/games', $accept, '{"category_slug":"paintings"}')
        ->assertUnprocessable()
        ->assertExactJson(['message' => $message, 'errors' => ['category_slug' => [$message]]]);
})->with('accept headers');

it('returns the other errors as JSON', function (string $accept, string $method, string $path, string $body, int $status, string $message) {
    config(['app.debug' => false]);

    apiRequest($method, $path, $accept, $body)->assertStatus($status)->assertExactJson(['message' => $message]);
})->with('accept headers')->with([
    'unknown address' => ['GET', '/api/unknown', '', 404, 'The route api/unknown could not be found.'],
    'wrong method' => ['PUT', '/api/me', '{}', 405, 'The PUT method is not supported for route api/me. Supported methods: GET, HEAD.'],
    'invalid JSON' => ['POST', '/api/games', '{x', 400, 'The request body is not valid JSON.'],
]);

it('returns the dashboard to a member who does not ask for JSON', function (string $accept) {
    $this->actingAs(User::factory()->create());

    apiRequest('GET', '/api/dashboard', $accept)->assertOk()->assertJsonStructure(['data' => ['stats', 'recent_games', 'leaderboard']]);
})->with('accept headers');

it('keeps the API documentation and the admin panel as they are', function (string $path, string $accept, int $status, string $type) {
    $response = $this->get($path, ['Accept' => $accept])->assertStatus($status);

    expect($response->headers->get('Content-Type'))->toStartWith($type);
})->with([
    'documentation page' => ['/api/docs', 'text/html', 200, 'text/html'],
    'documentation file' => ['/api/docs.jsonopenapi', '*/*', 200, 'application/vnd.openapi+json'],
    'documentation context' => ['/api/contexts/Entrypoint', '*/*', 200, 'application/ld+json'],
    'admin panel' => ['/admin', 'text/html', 302, 'text/html'],
]);
