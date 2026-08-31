<?php

namespace App\Http\Controllers;

use App\Enums\ContractStatus;
use App\Enums\OpportunityStage;
use App\Enums\ReceivableStatus;
use App\Http\Requests\StoreContractRequest;
use App\Http\Requests\StoreOpportunityRequest;
use App\Http\Requests\StorePaymentRequest;
use App\Http\Requests\StoreReceivableRequest;
use App\Models\Contract;
use App\Models\Payment;
use App\Models\Project;
use App\Models\Receivable;
use App\Models\RevenueOpportunity;
use App\Services\ProjectActivityService;
use App\Services\RevenueSummaryService;
use App\Support\AuditLogger;
use App\Support\Payloads;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class MoneyController extends Controller
{
    public function index(Request $request, RevenueSummaryService $revenue): Response
    {
        $userId = $request->user()->id;

        $contracts = Contract::query()
            ->with('project')
            ->where('status', ContractStatus::Active->value)
            ->whereHas('project', fn ($q) => $q->where('owner_user_id', $userId))
            ->orderByDesc('tracked_net_amount')
            ->get();

        $opportunities = RevenueOpportunity::query()
            ->with('project')
            ->whereNotIn('stage', [OpportunityStage::Won->value, OpportunityStage::Lost->value])
            ->whereHas('project', fn ($q) => $q->where('owner_user_id', $userId))
            ->orderByDesc('potential_mrr')
            ->get();

        $receivables = Receivable::query()
            ->with(['project', 'client'])
            ->whereNotIn('status', [ReceivableStatus::Paid->value, ReceivableStatus::Cancelled->value])
            ->whereHas('project', fn ($q) => $q->where('owner_user_id', $userId))
            ->orderBy('due_at')
            ->get();

        $projects = Project::query()
            ->where('owner_user_id', $userId)
            ->where('is_archived', false)
            ->orderBy('name')
            ->get(['id', 'name', 'client_id']);

        return Inertia::render('Money/Index', [
            'kpis' => $revenue->summarize($request->user()),
            'contracts' => $contracts->map(fn (Contract $contract) => Payloads::contract($contract))->values(),
            'opportunities' => $opportunities->map(fn (RevenueOpportunity $opportunity) => Payloads::opportunity($opportunity))->values(),
            'receivables' => $receivables->map(fn (Receivable $receivable) => Payloads::receivable($receivable))->values(),
            'projects' => $projects,
        ]);
    }

    public function storeContract(StoreContractRequest $request, ProjectActivityService $activity): RedirectResponse
    {
        $project = Project::query()
            ->where('id', $request->string('project_id')->toString())
            ->firstOrFail();
        $this->authorize('update', $project);

        $contract = Contract::query()->create($request->validated());
        AuditLogger::record($contract, 'created', null, $contract->toArray(), $project->id);
        $activity->record($project, 'CONTRACT_CREATED', 'Contract dicatat', $request->user());

        return back()->with('toast', [
            'type' => 'success',
            'message' => 'Contract disimpan.',
        ]);
    }

    public function storeOpportunity(StoreOpportunityRequest $request, ProjectActivityService $activity): RedirectResponse
    {
        $project = Project::query()
            ->where('id', $request->string('project_id')->toString())
            ->firstOrFail();
        $this->authorize('update', $project);

        $opportunity = RevenueOpportunity::query()->create($request->validated());
        AuditLogger::record($opportunity, 'created', null, $opportunity->toArray(), $project->id);
        $activity->record($project, 'OPPORTUNITY_CREATED', 'Opportunity dicatat', $request->user());

        return back()->with('toast', [
            'type' => 'success',
            'message' => 'Opportunity disimpan.',
        ]);
    }

    public function storeReceivable(StoreReceivableRequest $request, ProjectActivityService $activity): RedirectResponse
    {
        $project = Project::query()
            ->where('id', $request->string('project_id')->toString())
            ->firstOrFail();
        $this->authorize('update', $project);

        $receivable = Receivable::query()->create($request->validated());
        AuditLogger::record($receivable, 'created', null, $receivable->toArray(), $project->id);
        $activity->record($project, 'RECEIVABLE_CREATED', 'Receivable dicatat', $request->user());

        return back()->with('toast', [
            'type' => 'success',
            'message' => 'Receivable disimpan.',
        ]);
    }

    public function storePayment(
        StorePaymentRequest $request,
        Receivable $receivable,
        ProjectActivityService $activity,
    ): RedirectResponse {
        $this->authorize('update', $receivable->project);

        $data = $request->validated();
        $before = $receivable->toArray();

        $payment = Payment::query()->create([
            'project_id' => $receivable->project_id,
            'receivable_id' => $receivable->id,
            'amount' => $data['amount'],
            'paid_at' => $data['paid_at'],
            'payment_method' => $data['payment_method'] ?? null,
            'reference' => $data['reference'] ?? null,
            'confirmed_by' => $request->user()->id,
        ]);

        $paidAmount = $receivable->paid_amount + $data['amount'];
        $status = $receivable->amount !== null && $paidAmount >= $receivable->amount
            ? ReceivableStatus::Paid
            : ReceivableStatus::Partial;

        $receivable->forceFill([
            'paid_amount' => $paidAmount,
            'paid_at' => $status === ReceivableStatus::Paid ? $data['paid_at'] : $receivable->paid_at,
            'status' => $status,
        ])->save();

        AuditLogger::record($payment, 'created', null, $payment->toArray(), $receivable->project_id);
        AuditLogger::record($receivable, 'payment_applied', $before, $receivable->fresh()->toArray(), $receivable->project_id);
        $activity->record($receivable->project, 'PAYMENT_RECORDED', 'Payment dikonfirmasi', $request->user());

        return back()->with('toast', [
            'type' => 'success',
            'message' => 'Payment dikonfirmasi.',
        ]);
    }
}
