<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\DashboardResource;
use App\Services\Dashboard\DashboardService;
use Illuminate\Http\Request;

final class DashboardController extends Controller
{
    public function show(Request $request, DashboardService $dashboard): DashboardResource
    {
        return DashboardResource::make($dashboard->for($request->user()->id));
    }
}
