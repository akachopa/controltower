<?php

namespace App\Http\Controllers;

use App\Enums\ActionStatus;
use App\Enums\ActionType;
use App\Enums\ActivitySource;
use App\Enums\EffortLevel;
use App\Enums\PriorityLane;
use App\Enums\ProjectCategory;
use App\Enums\ProjectStage;
use App\Exceptions\WipLimitExceededException;
use App\Http\Requests\StoreActionRequest;
use App\Http\Requests\StoreProjectRequest;
use App\Http\Requests\UpdateProjectRequest;
use App\Models\Client;
use App\Models\Project;
use App\Models\ProjectAction;
use App\Models\ProjectNote;
use App\Services\ActionWorkflowService;
use App\Services\PriorityScoringService;
use App\Services\ProjectActivityService;
use App\Services\ProjectHealthService;
use App\Services\StageTransitionService;
use App\Services\WipLimitService;
use App\Support\Payloads;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ProjectController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorize('viewAny', Project::class);

        $sort = $request->string('sort')->toString() ?: 'priority';
        $direction = $request->string('direction')->toString() === 'asc' ? 'asc' : 'desc';

        $query = Project::query()
            ->with(['client', 'primaryNextAction', 'waitingItems', 'contracts', 'opportunities'])
            ->where('projects.owner_user_id', $request->user()->id)
            ->when($request->filled('search'), function ($q) use ($request): void {
                $search = $request->string('search')->toString();
                $q->where(function ($inner) use ($search): void {
                    $inner->where('projects.name', 'like', '%'.$search.'%')
                        ->orWhere('projects.description', 'like', '%'.$search.'%');
                });
            })
            ->when($request->filled('stage'), fn ($q) => $q->where('projects.stage', $request->string('stage')))
            ->when($request->filled('lane'), fn ($q) => $q->where('projects.priority_lane', $request->string('lane')))
            ->when($request->filled('category'), fn ($q) => $q->where('projects.category', $request->string('category')))
            ->when($request->filled('health'), fn ($q) => $q->where('projects.health', $request->string('health')))
            ->when(! $request->boolean('archived'), fn ($q) => $q->where('projects.is_archived', false));

        $sortMap = [
            'name' => 'name',
            'stage' => 'stage',
            'lane' => 'priority_lane',
            'health' => 'health',
            'activity' => 'last_activity_at',
            'category' => 'category',
        ];

        if ($sort === 'priority') {
            $query->orderBy(
                ProjectAction::query()
                    ->select('priority_score')
                    ->whereColumn('actions.id', 'projects.primary_next_action_id')
                    ->limit(1),
                $direction,
            );
        } else {
            $query->orderBy('projects.'.($sortMap[$sort] ?? 'name'), $direction);
        }

        $projects = $query->paginate(15)->withQueryString();

        return Inertia::render('Projects/Index', [
            'projects' => [
                'data' => $projects->getCollection()->map(fn (Project $project) => Payloads::project($project))->values(),
                'links' => $projects->linkCollection(),
                'meta' => [
                    'current_page' => $projects->currentPage(),
                    'last_page' => $projects->lastPage(),
                    'per_page' => $projects->perPage(),
                    'total' => $projects->total(),
                    'from' => $projects->firstItem(),
                    'to' => $projects->lastItem(),
                ],
            ],
            'filters' => [
                'search' => $request->string('search')->toString(),
                'stage' => $request->string('stage')->toString(),
                'lane' => $request->string('lane')->toString(),
                'category' => $request->string('category')->toString(),
                'health' => $request->string('health')->toString(),
                'sort' => $sort,
                'direction' => $direction,
            ],
            'options' => [
                'stages' => ProjectStage::options(),
                'lanes' => PriorityLane::options(),
                'categories' => ProjectCategory::options(),
            ],
        ]);
    }

    public function store(
        StoreProjectRequest $request,
        ActionWorkflowService $actions,
        ProjectActivityService $activity,
        WipLimitService $wip,
    ): RedirectResponse {
        $this->authorize('create', Project::class);

        $data = $request->validated();

        $project = new Project([
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'category' => $data['category'],
            'stage' => $data['stage'],
            'priority_lane' => $data['priority_lane'],
            'strategic_importance' => $data['strategic_importance'] ?? 50,
            'client_id' => $data['client_id'] ?? null,
            'owner_user_id' => $request->user()->id,
            'target_date' => $data['target_date'] ?? null,
            'last_activity_at' => now(),
            'stage_changed_at' => now(),
        ]);

        try {
            $wip->guard($project, (bool) ($data['wip_override'] ?? false), $project->stage);
            $project->save();
        } catch (WipLimitExceededException $e) {
            return back()->withErrors(['wip' => $e->getMessage()])->with('wip_warning', $e->getMessage());
        }

        $activity->record($project, 'PROJECT_CREATED', 'Project dibuat: '.$project->name, $request->user());

        if (! empty($data['primary_next_action'])) {
            $action = ProjectAction::query()->create([
                'project_id' => $project->id,
                'title' => $data['primary_next_action'],
                'type' => ActionType::Do,
                'status' => ActionStatus::Open,
                'owner_user_id' => $request->user()->id,
                'effort_level' => EffortLevel::Unknown,
                'source' => ActivitySource::Manual,
            ]);
            $actions->makePrimary($project, $action);
        }

        return redirect()->route('projects.show', $project)->with('toast', [
            'type' => 'success',
            'message' => 'Project disimpan.',
        ]);
    }

    public function show(Request $request, Project $project, PriorityScoringService $scoring, ProjectHealthService $health): Response
    {
        $this->authorize('view', $project);

        $project->load([
            'client',
            'primaryNextAction',
            'actions' => fn ($q) => $q->latest(),
            'waitingItems' => fn ($q) => $q->latest(),
            'contracts',
            'opportunities',
            'receivables.client',
            'decisions' => fn ($q) => $q->latest('decided_at'),
            'notes' => fn ($q) => $q->latest()->with('user'),
            'activity' => fn ($q) => $q->latest('occurred_at')->limit(30),
        ]);

        if ($project->primaryNextAction) {
            $scoring->apply($project, $project->primaryNextAction);
            $project->setRelation('primaryNextAction', $project->primaryNextAction->fresh());
        }

        $health->refresh($project);

        return Inertia::render('Projects/Show', [
            'project' => Payloads::project($project),
            'actions' => $project->actions->map(fn (ProjectAction $action) => Payloads::action($action))->values(),
            'waiting_items' => $project->waitingItems->map(fn ($item) => Payloads::waiting($item))->values(),
            'contracts' => $project->contracts->map(fn ($item) => Payloads::contract($item))->values(),
            'opportunities' => $project->opportunities->map(fn ($item) => Payloads::opportunity($item))->values(),
            'receivables' => $project->receivables->map(fn ($item) => Payloads::receivable($item))->values(),
            'decisions' => $project->decisions->map(fn ($decision) => [
                'id' => $decision->id,
                'decision' => $decision->decision,
                'reason' => $decision->reason,
                'decided_at' => $decision->decided_at->toIso8601String(),
            ])->values(),
            'notes' => $project->notes->map(fn (ProjectNote $note) => [
                'id' => $note->id,
                'body' => $note->body,
                'user' => $note->user?->name,
                'created_at' => $note->created_at?->toIso8601String(),
            ])->values(),
            'timeline' => $project->activity->map(fn ($item) => Payloads::activity($item))->values(),
            'clients' => Client::query()->orderBy('name')->get(['id', 'name']),
            'options' => [
                'stages' => ProjectStage::options(),
                'lanes' => PriorityLane::options(),
                'categories' => ProjectCategory::options(),
                'action_types' => ActionType::options(),
                'effort_levels' => EffortLevel::options(),
            ],
        ]);
    }

    public function update(
        UpdateProjectRequest $request,
        Project $project,
        StageTransitionService $stages,
        ProjectActivityService $activity,
    ): RedirectResponse {
        $this->authorize('update', $project);

        $data = $request->validated();
        $wipOverride = (bool) ($data['wip_override'] ?? false);

        try {
            if (isset($data['stage']) && $data['stage'] !== $project->stage->value) {
                $stages->transition(
                    $project,
                    ProjectStage::from($data['stage']),
                    $request->user(),
                    $wipOverride,
                    $data['wip_override_reason'] ?? null,
                );
                unset($data['stage']);
            }
        } catch (WipLimitExceededException $e) {
            return back()->withErrors(['wip' => $e->getMessage()])->with('wip_warning', $e->getMessage());
        }

        unset($data['wip_override'], $data['wip_override_reason']);
        $project->fill($data);
        $project->last_activity_at = now();
        $project->save();

        $activity->record($project, 'PROJECT_UPDATED', 'Project diperbarui', $request->user());

        return back()->with('toast', [
            'type' => 'success',
            'message' => 'Project diperbarui.',
        ]);
    }

    public function storeAction(StoreActionRequest $request, Project $project, ActionWorkflowService $actions): RedirectResponse
    {
        $this->authorize('update', $project);

        $data = $request->validated();

        $action = ProjectAction::query()->create([
            'project_id' => $project->id,
            'title' => $data['title'],
            'type' => $data['type'],
            'status' => ActionStatus::Open,
            'owner_user_id' => $request->user()->id,
            'due_at' => $data['due_at'] ?? null,
            'effort_level' => $data['effort_level'] ?? EffortLevel::Unknown->value,
            'source' => ActivitySource::Manual,
        ]);

        if ($request->boolean('is_primary') || $project->primary_next_action_id === null) {
            $actions->makePrimary($project, $action);
        }

        return back()->with('toast', [
            'type' => 'success',
            'message' => 'Action ditambahkan.',
        ]);
    }

    public function storeNote(Request $request, Project $project, ProjectActivityService $activity): RedirectResponse
    {
        $this->authorize('update', $project);

        $data = $request->validate([
            'body' => ['required', 'string'],
        ]);

        ProjectNote::query()->create([
            'project_id' => $project->id,
            'user_id' => $request->user()->id,
            'body' => $data['body'],
        ]);

        $activity->record($project, 'NOTE_ADDED', 'Catatan ditambahkan', $request->user());

        return back()->with('toast', [
            'type' => 'success',
            'message' => 'Catatan disimpan.',
        ]);
    }

    public function storeDecision(Request $request, Project $project, ProjectActivityService $activity): RedirectResponse
    {
        $this->authorize('update', $project);

        $data = $request->validate([
            'decision' => ['required', 'string'],
            'reason' => ['nullable', 'string'],
        ]);

        $project->decisions()->create([
            'decision' => $data['decision'],
            'reason' => $data['reason'] ?? null,
            'decided_by' => $request->user()->id,
            'decided_at' => now(),
        ]);

        $activity->record($project, 'DECISION_MADE', $data['decision'], $request->user());

        return back()->with('toast', [
            'type' => 'success',
            'message' => 'Keputusan dicatat.',
        ]);
    }
}
