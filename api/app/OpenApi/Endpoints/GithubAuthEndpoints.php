<?php

declare(strict_types=1);

namespace App\OpenApi\Endpoints;

use ApiPlatform\OpenApi\Model\Operation;
use ApiPlatform\OpenApi\Model\PathItem;
use ApiPlatform\OpenApi\OpenApi;
use App\OpenApi\Contracts\DocumentsEndpoints;
use App\OpenApi\Support\Spec;

/**
 * Documents the GitHub login. Both routes are browser pages, not JSON endpoints.
 */
final class GithubAuthEndpoints implements DocumentsEndpoints
{
    private const TAG = 'Auth & Profile';

    public function addTo(OpenApi $openApi): OpenApi
    {
        $openApi = Spec::withTag($openApi, self::TAG, 'Authentication and the signed-in player.');
        $openApi->getPaths()->addPath('/auth/github/redirect', new PathItem(get: $this->redirect()));
        $openApi->getPaths()->addPath('/auth/github/callback', new PathItem(get: $this->callback()));

        return $openApi;
    }

    private function redirect(): Operation
    {
        return new Operation(
            operationId: 'githubRedirect',
            tags: [self::TAG],
            responses: ['302' => Spec::noContent('To GitHub; to /categories if already signed in; or to /auth?error=github_unavailable if GitHub login is not configured, as in local development.')],
            summary: 'Start the GitHub login',
            description: 'Open it as a normal browser link to `/auth/github/redirect`, never with fetch or axios. '
                .'It both registers new players and signs in returning ones.',
        );
    }

    private function callback(): Operation
    {
        return new Operation(
            operationId: 'githubCallback',
            tags: [self::TAG],
            responses: ['302' => Spec::noContent('To /categories when signed in, or to /auth?error=… with one of: github_cancelled, github_email_unverified, github_account_conflict, github_failed.')],
            summary: 'Finish the GitHub login',
            description: 'Only GitHub sends the browser here. If the verified GitHub email belongs to an existing email and password account, '
                .'the two are linked, the password is removed and all earlier sessions of that account end.',
        );
    }
}
