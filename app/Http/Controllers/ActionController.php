<?php

namespace App\Http\Controllers;

use App\Enums\DoneNextState;
use App\Exceptions\WipLimitExceededException;
use App\Http\Requests\CompleteActionRequest;
use App\Models\ProjectAction;
use App\Services\ActionWorkflowService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class ActionController extends Controller
{
    public function update(Request $request, ProjectAction $action): RedirectResponse
    {
        $this->authorize('update', $action->project);

        $data = $request->validate([
            'title' => ['sometimes', 'string', 'max:255'],
            'type' => ['sometimes', 'string'],
            'due_at' => ['nullable', 'date'],
            'effort_level' => ['sometimes', 'string'],
        ]);

        $action->fill($data)->save();

        return back()->with('toast', [
            'type' => 'success',
            'message' => 'Action diperbarui.',
        ]);
    }

    public function start(Request $request, ProjectAction $action, ActionWorkflowService $workflow): RedirectResponse
    {
        $this->authorize('update', $action->project);

        try {
            $workflow->start($action, $request->user(), $request->boolean('wip_override'));
        } catch (WipLimitExceededException $e) {
            return back()->withErrors(['wip' => $e->getMessage()])->with('wip_warning', $e->getMessage());
        }

        return back()->with('toast', [
            'type' => 'success',
            'message' => 'Action dimulai.',
        ]);
    }

    public function complete(CompleteActionRequest $request, ProjectAction $action, ActionWorkflowService $workflow): RedirectResponse
    {
        $this->authorize('update', $action->project);

        $data = $request->validated();

        try {
            $workflow->complete(
                $action,
                $request->user(),
                DoneNextState::from($data['next_state']),
                $data,
                (bool) ($data['wip_override'] ?? false),
            );
        } catch (WipLimitExceededException $e) {
            return back()->withErrors(['wip' => $e->getMessage()])->with('wip_warning', $e->getMessage());
        }

        return back()->with('toast', [
            'type' => 'success',
            'message' => 'Action selesai.',
        ]);
    }

    public function snooze(Request $request, ProjectAction $action, ActionWorkflowService $workflow): RedirectResponse
    {
        $this->authorize('update', $action->project);

        $data = $request->validate([
            'until' => ['nullable', 'date'],
        ]);

        $until = isset($data['until']) ? Carbon::parse($data['until']) : now()->addDay();
        $workflow->snooze($action, $until, $request->user());

        return back()->with('toast', [
            'type' => 'success',
            'message' => 'Action di-snooze.',
        ]);
    }
}
