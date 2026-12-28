<?php

use App\Http\Controllers\Api\AuthController;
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

Route::middleware('auth:sanctum')->group(function (): void {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/user', [AuthController::class, 'user']);
});
