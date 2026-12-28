<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Games\AnswerRequest;
use App\Http\Requests\Games\StartGameRequest;
use App\Http\Resources\GameResource;
use App\Services\Games\GameService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Open to guests and members, so the player is read from Sanctum and may be null.
 */
final class GameController extends Controller
{
    public function __construct(private readonly GameService $games) {}

    public function store(StartGameRequest $request): JsonResponse
    {
        $round = $this->games->start($this->playerId($request), $request->validated('category_slug'));

        return GameResource::make($round)->response()->setStatusCode(Response::HTTP_CREATED);
    }

    public function show(Request $request, string $token): GameResource
    {
        return GameResource::make($this->games->current($token, $this->playerId($request)));
    }

    public function answer(AnswerRequest $request, string $token): GameResource
    {
        $artifactId = (int) $request->validated('artifact_id');

        return GameResource::make($this->games->answer($token, $artifactId, $this->playerId($request)));
    }

    public function next(Request $request, string $token): GameResource
    {
        return GameResource::make($this->games->next($token, $this->playerId($request)));
    }

    private function playerId(Request $request): ?int
    {
        return $request->user('sanctum')?->id;
    }
}
