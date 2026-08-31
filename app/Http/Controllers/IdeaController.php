<?php

namespace App\Http\Controllers;

use App\Enums\IdeaStatus;
use App\Exceptions\IdeaActivationBlockedException;
use App\Exceptions\WipLimitExceededException;
use App\Http\Requests\StoreIdeaRequest;
use App\Models\Idea;
use App\Services\IdeaService;
use App\Services\WipLimitService;
use App\Support\Payloads;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class IdeaController extends Controller
{
    public function index(Request $request, WipLimitService $wip): Response
    {
        $ideas = Idea::query()
            ->where('user_id', $request->user()->id)
            ->latest()
            ->get();

        $activeDevelopment = $wip->activeDevelopmentCount($request->user()->id);
        $limit = (int) config('controltower.wip.active_development');

        return Inertia::render('Ideas/Index', [
            'ideas' => $ideas->map(fn (Idea $idea) => Payloads::idea($idea))->values(),
            'wip' => [
                'active_development' => $activeDevelopment,
                'limit' => $limit,
                'full' => $activeDevelopment >= $limit,
            ],
        ]);
    }

    public function store(StoreIdeaRequest $request, IdeaService $ideas): RedirectResponse
    {
        $ideas->capture($request->user(), $request->validated());

        return back()->with('toast', [
            'type' => 'success',
            'message' => 'Ide dicatat. Default tetap parked/captured, bukan development.',
        ]);
    }

    public function update(Request $request, Idea $idea): RedirectResponse
    {
        abort_unless($idea->user_id === $request->user()->id, 403);

        $data = $request->validate([
            'title' => ['sometimes', 'string', 'max:255'],
            'problem' => ['nullable', 'string'],
            'status' => ['sometimes', 'string'],
            'paying_customer_exists' => ['sometimes', 'boolean'],
            'requested_by_client' => ['sometimes', 'boolean'],
            'validated_demand' => ['sometimes', 'boolean'],
            'significant_cost_reduction' => ['sometimes', 'boolean'],
            'evidence' => ['nullable', 'string'],
            'potential_revenue' => ['nullable', 'integer', 'min:0'],
        ]);

        if (isset($data['status'])) {
            $data['status'] = IdeaStatus::from($data['status']);
        }

        $idea->fill($data)->save();

        return back()->with('toast', [
            'type' => 'success',
            'message' => 'Ide diperbarui.',
        ]);
    }

    public function activate(Request $request, Idea $idea, IdeaService $ideas): RedirectResponse
    {
        abort_unless($idea->user_id === $request->user()->id, 403);

        $data = $request->validate([
            'owner_override' => ['sometimes', 'boolean'],
            'reason' => ['nullable', 'string', 'max:500'],
            'wip_override' => ['sometimes', 'boolean'],
        ]);

        try {
            $project = $ideas->activate(
                $idea,
                $request->user(),
                (bool) ($data['owner_override'] ?? false),
                $data['reason'] ?? null,
                (bool) ($data['wip_override'] ?? false),
            );
        } catch (IdeaActivationBlockedException|WipLimitExceededException $e) {
            return back()->withErrors(['activate' => $e->getMessage()])->with('wip_warning', $e->getMessage());
        }

        return redirect()->route('projects.show', $project)->with('toast', [
            'type' => 'success',
            'message' => 'Ide diaktifkan sebagai opportunity, bukan development.',
        ]);
    }
}
