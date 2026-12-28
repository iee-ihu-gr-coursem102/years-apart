<?php

declare(strict_types=1);

namespace App\Http\Exceptions;

use App\Services\Games\Exceptions\ArtifactNotInRoundException;
use App\Services\Games\Exceptions\GameAlreadyCompletedException;
use App\Services\Games\Exceptions\GameSessionForbiddenException;
use App\Services\Games\Exceptions\GameSessionNotFoundException;
use App\Services\Games\Exceptions\GuestCategoryNotAllowedException;
use App\Services\Games\Exceptions\InsufficientArtifactsException;
use App\Services\Games\Exceptions\MemberCategoryRequiredException;
use App\Services\Games\Exceptions\RoundNotAnsweredException;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Throwable;

/**
 * Turns every game exception into its status code. The services do not know about HTTP.
 *
 * These are render callbacks because the error handler of API Platform ignores Exceptions::map() in the response.
 */
final class GameExceptionRenderer
{
    private const array STATUSES = [
        GameSessionForbiddenException::class => Response::HTTP_FORBIDDEN,
        GameSessionNotFoundException::class => Response::HTTP_NOT_FOUND,
        GameAlreadyCompletedException::class => Response::HTTP_CONFLICT,
        InsufficientArtifactsException::class => Response::HTTP_CONFLICT,
        LockTimeoutException::class => Response::HTTP_CONFLICT,
        RoundNotAnsweredException::class => Response::HTTP_CONFLICT,
    ];

    private const array INVALID_FIELDS = [
        ArtifactNotInRoundException::class => 'artifact_id',
        GuestCategoryNotAllowedException::class => 'category_slug',
        MemberCategoryRequiredException::class => 'category_slug',
    ];

    public static function register(Exceptions $exceptions): void
    {
        $exceptions->dontReport(array_keys(self::STATUSES + self::INVALID_FIELDS));
        $exceptions->render(fn (Throwable $e): ?JsonResponse => self::statusResponse($e) ?? self::validationResponse($e));
    }

    private static function statusResponse(Throwable $e): ?JsonResponse
    {
        $status = self::STATUSES[$e::class] ?? null;
        $message = $e instanceof LockTimeoutException
            ? 'Another request for this game is still running. Try again.'
            : $e->getMessage();

        return $status === null ? null : response()->json(['message' => $message], $status);
    }

    /**
     * The same body as a failed validation rule.
     */
    private static function validationResponse(Throwable $e): ?JsonResponse
    {
        $field = self::INVALID_FIELDS[$e::class] ?? null;

        return $field === null ? null : response()->json([
            'message' => $e->getMessage(),
            'errors' => [$field => [$e->getMessage()]],
        ], Response::HTTP_UNPROCESSABLE_ENTITY);
    }
}
