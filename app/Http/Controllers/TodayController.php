<?php

namespace App\Http\Controllers;

use App\Services\TodayPriorityService;
use App\Services\WipLimitService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TodayController extends Controller
{
    public function __invoke(Request $request, TodayPriorityService $today, WipLimitService $wip): Response
    {
        return Inertia::render('Today', [
            ...$today->build($request->user()),
            'wip' => [
                'active_development' => $wip->activeDevelopmentCount($request->user()->id),
                'limit' => (int) config('controltower.wip.active_development'),
            ],
        ]);
    }
}
