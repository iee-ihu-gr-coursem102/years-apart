<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\GameController;
use App\Http\Controllers\Api\ProfileController;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\Route;

/*
| Infrastructure smoke check (SCRUM-32): proves Laravel/FrankenPHP can reach
| MySQL and Redis, and that the Vite dev proxy forwards /api to this container.
*/
Route::get('/health', fn () => response()->json([
    'app' => config('app.name'),
    'php' => PHP_VERSION,
    'laravel' => app()->version(),
    'server' => $_SERVER['SERVER_SOFTWARE'] ?? php_sapi_name(),
    'mysql' => DB::scalar('select version()'),
    'redis' => Redis::connection()->info('server')['redis_version'] ?? null,
]));

Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:register');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login');

Route::get('/categories', [CategoryController::class, 'index']);

Route::post('/games', [GameController::class, 'store'])->middleware('throttle:start-game');
Route::get('/games/{token}', [GameController::class, 'show']);
Route::post('/games/{token}/answer', [GameController::class, 'answer']);
Route::post('/games/{token}/next', [GameController::class, 'next']);

Route::middleware('auth:sanctum')->group(function (): void {
    Route::post('/logout', [AuthController::class, 'logout']);

    Route::get('/dashboard', [DashboardController::class, 'show']);

    Route::get('/me', [ProfileController::class, 'show']);
    Route::patch('/profile/nickname', [ProfileController::class, 'updateNickname']);
    Route::patch('/profile/password', [ProfileController::class, 'updatePassword'])->middleware('throttle:current-password');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->middleware('throttle:current-password');
});
