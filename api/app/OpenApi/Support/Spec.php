<?php

namespace App\OpenApi\Support;

use ApiPlatform\OpenApi\Model\MediaType;
use ApiPlatform\OpenApi\Model\RequestBody;
use ApiPlatform\OpenApi\Model\Response;
use ApiPlatform\OpenApi\Model\SecurityScheme;
use ApiPlatform\OpenApi\Model\Tag;
use ApiPlatform\OpenApi\OpenApi;
use ArrayObject;

/**
 * Small builders shared by the DocumentsEndpoints classes, so each of them only
 * describes its own routes.
 */
final class Spec
{
    public const SESSION_AUTH = 'sanctumSession';

    public static function json(string $description, string $schema): Response
    {
        $content = new ArrayObject([
            'application/json' => new MediaType(new ArrayObject(['$ref' => '#/components/schemas/'.$schema])),
        ]);

        return new Response($description, $content);
    }

    /**
     * A JSON request body described by a component schema.
     */
    public static function requestBody(string $schema, bool $required = true): RequestBody
    {
        return new RequestBody(
            content: new ArrayObject([
                'application/json' => new MediaType(new ArrayObject(['$ref' => '#/components/schemas/'.$schema])),
            ]),
            required: $required,
        );
    }

    /**
     * Laravel's 422 body: a message plus the errors of each field.
     */
    public static function withValidationErrorSchema(OpenApi $openApi): OpenApi
    {
        $messages = ['type' => 'array', 'items' => ['type' => 'string']];

        return self::withSchema($openApi, 'ValidationError', [
            'type' => 'object',
            'required' => ['message', 'errors'],
            'properties' => [
                'message' => ['type' => 'string', 'example' => 'The email field is required.'],
                'errors' => [
                    'type' => 'object',
                    'additionalProperties' => $messages,
                    'example' => ['email' => ['The email field is required.']],
                ],
            ],
        ]);
    }

    public static function noContent(string $description): Response
    {
        return new Response($description);
    }

    /**
     * Adds a component schema. Schemas are allow-lists: only the listed fields may appear.
     */
    public static function withSchema(OpenApi $openApi, string $name, array $schema): OpenApi
    {
        $components = $openApi->getComponents();
        $schemas = $components->getSchemas() ?? new ArrayObject;
        $schemas[$name] = new ArrayObject($schema + ['additionalProperties' => false]);

        return $openApi->withComponents($components->withSchemas($schemas));
    }

    public static function withTag(OpenApi $openApi, string $name, string $description): OpenApi
    {
        foreach ($openApi->getTags() as $tag) {
            if ($tag->getName() === $name) {
                return $openApi;
            }
        }

        return $openApi->withTags([...$openApi->getTags(), new Tag($name, $description)]);
    }

    /**
     * Documents Laravel Sanctum's SPA session cookie as the API's authentication scheme.
     */
    public static function withSessionAuth(OpenApi $openApi): OpenApi
    {
        $components = $openApi->getComponents();
        $schemes = $components->getSecuritySchemes() ?? new ArrayObject;
        $schemes[self::SESSION_AUTH] = new SecurityScheme(
            type: 'apiKey',
            description: 'Laravel Sanctum SPA session cookie, set after a successful login.',
            name: config('session.cookie'),
            in: 'cookie',
        );

        return $openApi->withComponents($components->withSecuritySchemes($schemes));
    }
}
