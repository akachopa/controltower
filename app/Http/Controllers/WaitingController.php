<?php

namespace App\Http\Controllers;

use App\Enums\WaitingType;
use App\Http\Requests\StoreWaitingRequest;
use App\Models\Project;
use App\Models\WaitingItem;
use App\Services\WaitingService;
use App\Support\Payloads;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Inertia\Inertia;
use Inertia\Response;

class WaitingController extends Controller
{
    public function index(Request $request, WaitingService $waiting): Response
    {
        $waiting->refreshOpenItems();

        $items = WaitingItem::query()
            ->with('project')
            ->whereHas('project', fn ($q) => $q->where('owner_user_id', $request->user()->id)->where('is_archived', false))
            ->when($request->string('status')->toString() !== 'all', function ($q) use ($request): void {
                if ($request->filled('status')) {
                    $q->where('status', $request->string('status'));
                } else {
                    $q->open();
                }
            })
            ->orderByRaw("case when status = 'FOLLOW_UP_DUE' then 0 when status = 'STALE' then 1 else 2 end")
            ->orderBy('next_followup_at')
            ->get();

        $projects = Project::query()
            ->where('owner_user_id', $request->user()->id)
            ->where('is_archived', false)
            ->orderBy('name')
            ->get(['id', 'name']);

        return Inertia::render('Waiting/Index', [
            'items' => $items->map(fn (WaitingItem $item) => Payloads::waiting($item))->values(),
            'projects' => $projects,
            'options' => [
                'types' => WaitingType::options(),
            ],
            'filters' => [
                'status' => $request->string('status')->toString(),
            ],
        ]);
    }

    public function store(StoreWaitingRequest $request, WaitingService $waiting): RedirectResponse
    {
        $project = Project::query()
            ->where('id', $request->string('project_id')->toString())
            ->firstOrFail();
        $this->authorize('update', $project);

        $data = $request->validated();

        $waiting->start(
            $project,
            $data['waiting_for_name'],
            $data['waiting_for_type'],
            isset($data['next_followup_at']) ? Carbon::parse($data['next_followup_at']) : null,
            isset($data['expected_response_at']) ? Carbon::parse($data['expected_response_at']) : null,
            $data['stale_after_days'] ?? null,
            $request->user(),
        );

        return back()->with('toast', [
            'type' => 'success',
            'message' => 'Waiting dicatat.',
        ]);
    }

    public function contacted(Request $request, WaitingItem $waiting, WaitingService $service): RedirectResponse
    {
        $this->authorize('update', $waiting->project);

        $data = $request->validate([
            'next_followup_at' => ['nullable', 'date'],
        ]);

        $service->markContacted(
            $waiting,
            isset($data['next_followup_at']) ? Carbon::parse($data['next_followup_at']) : null,
            $request->user(),
        );

        return back()->with('toast', [
            'type' => 'success',
            'message' => 'Follow-up dicatat.',
        ]);
    }

    public function resolve(Request $request, WaitingItem $waiting, WaitingService $service): RedirectResponse
    {
        $this->authorize('update', $waiting->project);
        $service->resolve($waiting, $request->user());

        return back()->with('toast', [
            'type' => 'success',
            'message' => 'Waiting diselesaikan.',
        ]);
    }

    public function snooze(Request $request, WaitingItem $waiting, WaitingService $service): RedirectResponse
    {
        $this->authorize('update', $waiting->project);

        $data = $request->validate([
            'until' => ['nullable', 'date'],
        ]);

        $until = isset($data['until']) ? Carbon::parse($data['until']) : now()->addDays(2);
        $service->snooze($waiting, $until, $request->user());

        return back()->with('toast', [
            'type' => 'success',
            'message' => 'Waiting di-snooze.',
        ]);
    }
}
