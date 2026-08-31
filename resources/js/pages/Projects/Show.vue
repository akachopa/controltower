<script setup lang="ts">
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import { ref } from 'vue';
import DoneFlowModal from '@/components/DoneFlowModal.vue';
import HealthBadge from '@/components/HealthBadge.vue';
import Heading from '@/components/Heading.vue';
import LaneBadge from '@/components/LaneBadge.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { formatDate, formatDateTime, formatMoney } from '@/lib/format';
import type { Option, PriorityCard } from '@/types/controltower';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Projects', href: '/projects' },
            { title: 'Detail', href: '/projects' },
        ],
    },
});

const props = defineProps<{
    project: Record<string, any>;
    actions: Array<Record<string, any>>;
    waiting_items: Array<Record<string, any>>;
    contracts: Array<Record<string, any>>;
    opportunities: Array<Record<string, any>>;
    receivables: Array<Record<string, any>>;
    decisions: Array<Record<string, any>>;
    notes: Array<Record<string, any>>;
    timeline: Array<Record<string, any>>;
    options: {
        stages: Option[];
        lanes: Option[];
        categories: Option[];
        action_types: Option[];
        effort_levels: Option[];
    };
}>();

const timezone = usePage().props.auth.user?.timezone ?? 'Asia/Jakarta';
const doneCard = ref<PriorityCard | null>(null);
const showChange = ref(false);

const actionForm = useForm({
    title: '',
    type: 'DO',
    effort_level: 'ONE_HOUR',
    due_at: '',
    is_primary: true,
});

const noteForm = useForm({ body: '' });
const projectForm = useForm({
    stage: props.project.stage as string,
    priority_lane: props.project.lane as string,
    priority_override: props.project.priority_override as number | null,
    priority_override_reason:
        (props.project.priority_override_reason as string | null) ?? '',
});

function start(): void {
    if (!props.project.primary_next_action?.id) {
        return;
    }
    router.post(`/actions/${props.project.primary_next_action.id}/start`);
}

function snooze(): void {
    if (!props.project.primary_next_action?.id) {
        return;
    }
    router.post(`/actions/${props.project.primary_next_action.id}/snooze`);
}

function openDone(): void {
    const action = props.project.primary_next_action;
    if (!action) {
        return;
    }
    doneCard.value = {
        project_id: props.project.id,
        project_name: props.project.name,
        project_slug: props.project.slug,
        action_id: action.id,
        lane: props.project.lane,
        lane_label: props.project.lane_label,
        stage: props.project.stage,
        health: props.project.health,
        health_reason: props.project.health_reason,
        title: action.title,
        why_now: action.why_now ?? [],
        revenue_context: props.project.tracked_net_monthly_formatted,
        tracked_net_monthly: props.project.tracked_net_monthly,
        potential_mrr: props.project.potential_mrr,
        due_at: action.due_at,
        effort: action.effort_level,
        effort_label: action.effort_label,
        priority_score: action.priority_score,
        cash_proximity: action.cash_proximity,
    };
}

function saveAction(): void {
    actionForm.post(`/projects/${props.project.id}/actions`, {
        onSuccess: () => {
            actionForm.reset();
            showChange.value = false;
        },
    });
}

function saveNote(): void {
    noteForm.post(`/projects/${props.project.id}/notes`, {
        onSuccess: () => noteForm.reset(),
    });
}

function saveProject(): void {
    projectForm.patch(`/projects/${props.project.id}`);
}
</script>

<template>
    <Head :title="project.name" />
    <div class="flex flex-1 flex-col gap-6 p-4">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <Link href="/projects" class="text-muted-foreground text-sm">
                    ← Projects
                </Link>
                <Heading :title="project.name" class="mt-2" />
                <div class="mt-2 flex flex-wrap items-center gap-2">
                    <LaneBadge :lane="project.lane" />
                    <HealthBadge :health="project.health" />
                    <span class="text-muted-foreground text-sm">
                        {{ project.stage_label }} · {{ project.category_label }}
                    </span>
                </div>
                <p class="text-muted-foreground mt-2 max-w-2xl text-sm">
                    {{ project.health_reason }}
                </p>
            </div>
        </div>

        <section class="bg-card rounded-xl border p-4">
            <p class="text-muted-foreground text-xs tracking-wide uppercase">
                Primary Next Action
            </p>
            <h2 class="mt-1 text-xl font-semibold">
                {{
                    project.primary_next_action?.title ??
                    'Belum ada next action'
                }}
            </h2>
            <ul
                v-if="project.primary_next_action?.why_now?.length"
                class="text-muted-foreground mt-2 list-disc pl-5 text-sm"
            >
                <li
                    v-for="reason in project.primary_next_action.why_now"
                    :key="reason"
                >
                    {{ reason }}
                </li>
            </ul>
            <div class="mt-4 flex flex-wrap gap-2">
                <Button class="sticky bottom-20 md:static" @click="start">
                    Start
                </Button>
                <Button variant="secondary" @click="openDone">Done</Button>
                <Button variant="outline" @click="snooze">Snooze</Button>
                <Button variant="ghost" @click="showChange = !showChange">
                    Change
                </Button>
            </div>
            <form
                v-if="showChange"
                class="mt-4 grid gap-2 md:max-w-lg"
                @submit.prevent="saveAction"
            >
                <Label>Next action baru</Label>
                <Input v-model="actionForm.title" required />
                <select
                    v-model="actionForm.type"
                    class="border-input h-9 rounded-md border bg-transparent px-2 text-sm"
                >
                    <option
                        v-for="option in options.action_types"
                        :key="option.value"
                        :value="option.value"
                    >
                        {{ option.label }}
                    </option>
                </select>
                <Button type="submit" :disabled="actionForm.processing">
                    Jadikan primary
                </Button>
            </form>
        </section>

        <div class="grid gap-4 lg:grid-cols-2">
            <section class="rounded-xl border p-4">
                <h3 class="font-semibold">Why Important</h3>
                <p class="text-muted-foreground mt-2 text-sm">
                    {{ project.description || 'Tidak ada catatan.' }}
                </p>
                <p class="mt-2 text-sm">
                    Strategic importance: {{ project.strategic_importance }}
                </p>
            </section>
            <section class="rounded-xl border p-4">
                <h3 class="font-semibold">Money</h3>
                <p class="mt-2 text-sm">
                    MRR:
                    {{
                        project.tracked_net_monthly_formatted ??
                        formatMoney(null)
                    }}
                </p>
                <p class="text-sm">
                    Potential:
                    {{ project.potential_mrr_formatted ?? formatMoney(null) }}
                </p>
                <div class="mt-3 space-y-1 text-sm">
                    <div v-for="item in receivables" :key="item.id">
                        {{ item.description }} —
                        {{ item.amount_formatted ?? 'jumlah belum diketahui' }}
                        ({{ item.status_label }})
                    </div>
                </div>
            </section>
            <section class="rounded-xl border p-4">
                <h3 class="font-semibold">Waiting</h3>
                <div
                    v-for="item in waiting_items"
                    :key="item.id"
                    class="mt-2 text-sm"
                >
                    {{ item.waiting_for_name }} · {{ item.status_label }} ·
                    {{ item.age_days }} hari
                </div>
                <p
                    v-if="waiting_items.length === 0"
                    class="text-muted-foreground mt-2 text-sm"
                >
                    Tidak sedang menunggu.
                </p>
            </section>
            <section class="rounded-xl border p-4">
                <h3 class="font-semibold">Status project</h3>
                <form class="mt-3 grid gap-2" @submit.prevent="saveProject">
                    <select
                        v-model="projectForm.stage"
                        class="border-input h-9 rounded-md border bg-transparent px-2 text-sm"
                    >
                        <option
                            v-for="option in options.stages"
                            :key="option.value"
                            :value="option.value"
                        >
                            {{ option.label }}
                        </option>
                    </select>
                    <select
                        v-model="projectForm.priority_lane"
                        class="border-input h-9 rounded-md border bg-transparent px-2 text-sm"
                    >
                        <option
                            v-for="option in options.lanes"
                            :key="option.value"
                            :value="option.value"
                        >
                            {{ option.label }}
                        </option>
                    </select>
                    <Input
                        v-model="projectForm.priority_override_reason"
                        placeholder="Alasan pin / override"
                    />
                    <Button type="submit" size="sm">Simpan</Button>
                </form>
            </section>
        </div>

        <section class="rounded-xl border p-4">
            <h3 class="font-semibold">Timeline</h3>
            <ol class="mt-3 space-y-2 text-sm">
                <li v-for="item in timeline" :key="item.id">
                    <span class="text-muted-foreground">
                        {{ formatDateTime(item.occurred_at, timezone) }}
                    </span>
                    — {{ item.summary }}
                </li>
            </ol>
        </section>

        <section class="rounded-xl border p-4">
            <h3 class="font-semibold">Decisions</h3>
            <ul class="mt-3 space-y-2 text-sm">
                <li v-for="item in decisions" :key="item.id">
                    {{ item.decision }}
                    <span class="text-muted-foreground">{{ item.reason }}</span>
                </li>
            </ul>
        </section>

        <section class="rounded-xl border p-4">
            <h3 class="font-semibold">Notes</h3>
            <form class="mt-3 grid gap-2" @submit.prevent="saveNote">
                <Textarea v-model="noteForm.body" required />
                <Button type="submit" size="sm" :disabled="noteForm.processing">
                    Simpan catatan
                </Button>
            </form>
            <div class="mt-3 space-y-2 text-sm">
                <p v-for="note in notes" :key="note.id">
                    <span class="font-medium">{{ note.user }}</span>
                    — {{ note.body }}
                </p>
            </div>
        </section>
    </div>
    <DoneFlowModal :card="doneCard" @update:card="doneCard = $event" />
</template>
