<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreGoalRequest;
use App\Models\FinancialGoal;
use App\Support\Payloads;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class GoalController extends Controller
{
    public function index(Request $request): Response
    {
        $goals = FinancialGoal::query()
            ->where('user_id', $request->user()->id)
            ->orderBy('target_amount')
            ->get();

        $combinedTarget = (int) $goals->sum('target_amount');
        $combinedCurrent = $goals->contains(fn (FinancialGoal $goal): bool => $goal->current_amount === null)
            ? null
            : (int) $goals->sum('current_amount');

        return Inertia::render('Goals/Index', [
            'goals' => $goals->map(fn (FinancialGoal $goal) => Payloads::goal($goal))->values(),
            'combined_target' => $combinedTarget,
            'combined_current' => $combinedCurrent,
            'combined_remaining' => $combinedCurrent === null ? $combinedTarget : max(0, $combinedTarget - $combinedCurrent),
        ]);
    }

    public function store(StoreGoalRequest $request): RedirectResponse
    {
        FinancialGoal::query()->create([
            ...$request->validated(),
            'user_id' => $request->user()->id,
            'visibility' => 'private',
        ]);

        return back()->with('toast', [
            'type' => 'success',
            'message' => 'Goal disimpan.',
        ]);
    }

    public function update(Request $request, FinancialGoal $goal): RedirectResponse
    {
        abort_unless($goal->user_id === $request->user()->id, 403);

        $data = $request->validate([
            'name' => ['sometimes', 'string', 'max:255'],
            'target_amount' => ['sometimes', 'integer', 'min:1'],
            'current_amount' => ['nullable', 'integer', 'min:0'],
            'target_date' => ['nullable', 'date'],
        ]);

        $goal->fill($data)->save();

        return back()->with('toast', [
            'type' => 'success',
            'message' => 'Goal diperbarui.',
        ]);
    }
}
