<?php

namespace App\Http\Controllers;

use App\Services\WipLimitService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AppSettingsController extends Controller
{
    public function __invoke(Request $request, WipLimitService $wip): Response
    {
        return Inertia::render('settings/ControlTower', [
            'timezone' => $request->user()->timezone,
            'wip' => [
                'active_development' => $wip->activeDevelopmentCount($request->user()->id),
                'limit' => (int) config('controltower.wip.active_development'),
                'today_max' => (int) config('controltower.today.max'),
                'today_hard_limit' => (int) config('controltower.today.hard_limit'),
            ],
        ]);
    }
}
