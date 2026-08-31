<?php

namespace App\Http\Controllers;

use App\Models\ProjectActivity;
use App\Support\Payloads;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ActivityController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $activities = ProjectActivity::query()
            ->with('project')
            ->where(function ($q) use ($request): void {
                $q->whereHas('project', fn ($p) => $p->where('owner_user_id', $request->user()->id))
                    ->orWhereNull('project_id');
            })
            ->latest('occurred_at')
            ->paginate(30)
            ->withQueryString();

        return Inertia::render('Activity/Index', [
            'activities' => [
                'data' => $activities->getCollection()->map(fn (ProjectActivity $activity) => Payloads::activity($activity))->values(),
                'links' => $activities->linkCollection(),
                'meta' => [
                    'current_page' => $activities->currentPage(),
                    'last_page' => $activities->lastPage(),
                    'total' => $activities->total(),
                ],
            ],
        ]);
    }
}
