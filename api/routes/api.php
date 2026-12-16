<?php

use Illuminate\Http\Request;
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

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');
