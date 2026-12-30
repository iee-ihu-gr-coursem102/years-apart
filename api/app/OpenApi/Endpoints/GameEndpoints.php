<?php

namespace App\OpenApi\Endpoints;

use ApiPlatform\OpenApi\Model\Operation;
use ApiPlatform\OpenApi\Model\Parameter;
use ApiPlatform\OpenApi\Model\PathItem;
use ApiPlatform\OpenApi\Model\Response;
use ApiPlatform\OpenApi\OpenApi;
use App\OpenApi\Contracts\DocumentsEndpoints;
use App\OpenApi\Support\Spec;

/**
 * Documents a game from start to end. The Message schema comes from ProfileEndpoints and ValidationError from AuthEndpoints.
 *
 * The fields of an unanswered round are an allow-list: never add a year, a description or the correct artifact.
 */
final class GameEndpoints implements DocumentsEndpoints
{
    private const TAG = 'Game';

    private const SECURITY = [[], [Spec::SESSION_AUTH => []]];

    private const START_NOTE = 'Members send the category_slug of one category. With all, null or no category_slug they play with all the categories.'
        .' Guests send no category and always play with all the categories. Both artifacts of a pair are from the same category.'
        .' Limit: 20 new games per minute, per account or per IP address for guests.';

    private const ANSWER_NOTE = 'Send the artifact you think is older. A second answer in the same round returns the first result again.'
        .' The answer of the final round completes the game.';

    private const CSRF_NOTE = ' Requests from the browser send the XSRF-TOKEN cookie value in the X-XSRF-TOKEN header.';

    public function addTo(OpenApi $openApi): OpenApi
    {
        $openApi = Spec::withTag($openApi, self::TAG, 'The categories and the 10 rounds of a game.');
        $openApi = Spec::withSessionAuth($openApi);

        foreach ($this->schemas() as $name => $schema) {
            $openApi = Spec::withSchema($openApi, $name, $schema);
        }

        $openApi->getPaths()->addPath('/api/games', new PathItem(post: $this->startGame()));
        $openApi->getPaths()->addPath('/api/games/{token}', new PathItem(get: $this->getGame()));
        $openApi->getPaths()->addPath('/api/games/{token}/answer', new PathItem(post: $this->answerRound()));
        $openApi->getPaths()->addPath('/api/games/{token}/next', new PathItem(post: $this->nextRound()));

        return $openApi;
    }

    private function startGame(): Operation
    {
        $responses = [
            '201' => Spec::json('Game created, round 1.', 'UnansweredGameResponse'),
            '409' => Spec::json('Not enough artifacts for all the rounds.', 'Message'),
            '422' => Spec::json('A member sent a category that is not playable, or a guest sent a category.', 'ValidationError'),
            '429' => Spec::json('Too many new games.', 'Message'),
        ];

        return new Operation(
            operationId: 'startGame',
            tags: [self::TAG],
            responses: $responses + $this->writeErrors(),
            summary: 'Start a game',
            description: self::START_NOTE.self::CSRF_NOTE,
            requestBody: Spec::requestBody('StartGameRequest', required: false),
            security: self::SECURITY,
        );
    }

    private function getGame(): Operation
    {
        return new Operation(
            operationId: 'getGame',
            tags: [self::TAG],
            responses: ['200' => Spec::json('The current round, with the result if it is answered.', 'GameResponse')] + $this->gameErrors(),
            summary: 'Get the current round',
            description: 'Use it to continue after a page refresh. A game expires 1 hour after the last action, or 5 minutes after it is completed.',
            parameters: [$this->tokenParameter()],
            security: self::SECURITY,
        );
    }

    private function answerRound(): Operation
    {
        $responses = [
            '200' => Spec::json('The result of the round.', 'AnsweredGameResponse'),
            '409' => Spec::json('Another request for this game is still running.', 'Message'),
            '422' => Spec::json('artifact_id is missing, invalid or not in the current pair.', 'ValidationError'),
        ];

        return new Operation(
            operationId: 'answerRound',
            tags: [self::TAG],
            responses: $responses + $this->gameErrors() + $this->writeErrors(),
            summary: 'Answer the current round',
            description: self::ANSWER_NOTE.self::CSRF_NOTE,
            parameters: [$this->tokenParameter()],
            requestBody: Spec::requestBody('AnswerRequest'),
            security: self::SECURITY,
        );
    }

    private function nextRound(): Operation
    {
        $responses = [
            '200' => Spec::json('The next round.', 'UnansweredGameResponse'),
            '409' => Spec::json('The round is not answered yet, the game is completed, or another request for it is still running.', 'Message'),
        ];

        return new Operation(
            operationId: 'nextRound',
            tags: [self::TAG],
            responses: $responses + $this->gameErrors() + $this->writeErrors(),
            summary: 'Go to the next round',
            description: 'Only after the current round is answered. Send no body.'.self::CSRF_NOTE,
            parameters: [$this->tokenParameter()],
            security: self::SECURITY,
        );
    }

    /**
     * @return array<int, Response>
     */
    private function writeErrors(): array
    {
        return [
            '400' => Spec::json('Invalid JSON.', 'Message'),
            '419' => Spec::json('Missing or expired CSRF token.', 'Message'),
        ];
    }

    /**
     * @return array<int, Response>
     */
    private function gameErrors(): array
    {
        return [
            '403' => Spec::json('The game belongs to another player.', 'Message'),
            '404' => Spec::json('The game does not exist or has expired.', 'Message'),
        ];
    }

    private function tokenParameter(): Parameter
    {
        return new Parameter('token', 'path', 'The session_token of the game.', true, schema: ['type' => 'string', 'format' => 'uuid']);
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function schemas(): array
    {
        return [
            'StartGameRequest' => $this->objectSchema(['category_slug' => ['type' => ['string', 'null'], 'example' => 'paintings']], required: false),
            'AnswerRequest' => $this->objectSchema(['artifact_id' => ['type' => 'integer', 'example' => 14]]),
            'HiddenArtifact' => $this->objectSchema($this->hiddenArtifact()),
            'RevealedArtifact' => $this->objectSchema($this->hiddenArtifact() + $this->artifactDetails()),
            'UnansweredGame' => $this->objectSchema($this->progress(false)),
            'AnsweredGame' => $this->objectSchema($this->progress(true) + $this->result()),
            'UnansweredGameResponse' => $this->objectSchema(['data' => $this->ref('UnansweredGame')]),
            'AnsweredGameResponse' => $this->objectSchema(['data' => $this->ref('AnsweredGame')]),
            'GameResponse' => $this->objectSchema(['data' => ['oneOf' => [$this->ref('UnansweredGame'), $this->ref('AnsweredGame')]]]),
        ];
    }

    private function progress(bool $answered): array
    {
        return [
            'session_token' => ['type' => 'string', 'format' => 'uuid', 'example' => '9b1deb4d-3b7d-4bad-9bdd-2b0d7b3dcb6d'],
            'round' => ['type' => 'integer', 'minimum' => 1, 'maximum' => 10, 'example' => 1],
            'total_rounds' => ['type' => 'integer', 'example' => 10],
            'score' => ['type' => 'integer', 'example' => $answered ? 100 : 0],
            'correct' => ['type' => 'integer', 'description' => 'Correct answers so far.', 'example' => $answered ? 1 : 0],
            'status' => ['type' => 'string', 'enum' => $answered ? ['active', 'completed'] : ['active'], 'example' => 'active'],
            'answered' => ['type' => 'boolean', 'enum' => [$answered], 'example' => $answered],
            'current_pair' => $this->pair('HiddenArtifact'),
        ];
    }

    private function result(): array
    {
        return [
            'is_correct' => ['type' => 'boolean', 'example' => true],
            'correct_artifact_id' => ['type' => 'integer', 'description' => 'The older artifact.', 'example' => 14],
            'chosen_artifact_id' => ['type' => 'integer', 'example' => 14],
            'revealed_artifacts' => $this->pair('RevealedArtifact'),
            'next_image_urls' => [
                'type' => 'array',
                'maxItems' => 2,
                'items' => ['type' => 'string', 'format' => 'uri'],
                'description' => 'The two images of the next round, to load them early. Empty in the final round.',
            ],
        ];
    }

    private function hiddenArtifact(): array
    {
        return [
            'id' => ['type' => 'integer', 'example' => 14],
            'title' => ['type' => 'string', 'example' => 'Attic red-figure vase'],
            'image_url' => ['type' => 'string', 'format' => 'uri'],
        ];
    }

    private function artifactDetails(): array
    {
        return [
            'year' => ['type' => 'integer', 'description' => 'Negative for BCE.', 'example' => -478],
            'material' => ['type' => ['string', 'null'], 'example' => null],
            'description' => ['type' => ['string', 'null'], 'example' => 'A vase for wine.'],
            'data_provider' => ['type' => ['string', 'null'], 'example' => 'Example Museum'],
            'rights_url' => ['type' => ['string', 'null'], 'format' => 'uri'],
            'source_url' => ['type' => ['string', 'null'], 'format' => 'uri'],
        ];
    }

    private function pair(string $schema): array
    {
        return ['type' => 'array', 'minItems' => 2, 'maxItems' => 2, 'items' => $this->ref($schema)];
    }

    private function ref(string $schema): array
    {
        return ['$ref' => '#/components/schemas/'.$schema];
    }

    private function objectSchema(array $properties, bool $required = true): array
    {
        return ['type' => 'object', 'properties' => $properties] + ($required ? ['required' => array_keys($properties)] : []);
    }
}
