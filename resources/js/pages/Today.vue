<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';
import DoneFlowModal from '@/components/DoneFlowModal.vue';
import Heading from '@/components/Heading.vue';
import KpiCard from '@/components/KpiCard.vue';
import PriorityCard from '@/components/PriorityCard.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import type {
    Kpis,
    PriorityCard as PriorityCardType,
} from '@/types/controltower';

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Today', href: '/today' }],
    },
});

defineProps<{
    kpis: Kpis;
    top: PriorityCardType[];
    money_first: PriorityCardType[];
    protect_mrr: PriorityCardType[];
    waiting_too_long: Array<{
        project_id: string;
        project_name: string;
        waiting_id: string;
        waiting_for: string;
        status: string;
        age_days: number;
    }>;
    needs_decision: Array<{
        project_id: string;
        project_name: string;
        health_reason: string | null;
    }>;
    wip: {
        active_development: number;
        limit: number;
    };
}>();

const doneCard = ref<PriorityCardType | null>(null);
const showCreate = ref(false);
const form = useForm({
    name: '',
    description: '',
    category: 'CLIENT_PROJECT',
    stage: 'COMMITTED',
    priority_lane: 'DELIVER',
    primary_next_action: '',
});

function createProject(): void {
    form.post('/projects', {
        onSuccess: () => {
            showCreate.value = false;
            form.reset();
        },
    });
}
</script>

<template>
    <Head title="Today" />

    <div class="flex flex-1 flex-col gap-6 p-4">
        <div class="flex items-start justify-between gap-4">
            <Heading
                title="Today"
                description="Maksimal 5 prioritas. Kerjakan satu, baru pindah."
            />
            <Button
                class="hidden md:inline-flex"
                @click="showCreate = !showCreate"
            >
                Tambah project
            </Button>
        </div>

        <div
            v-if="wip.active_development >= wip.limit"
            class="rounded-lg border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-950 dark:border-amber-800 dark:bg-amber-950 dark:text-amber-100"
        >
            Sudah ada {{ wip.active_development }} development aktif (limit
            {{ wip.limit }}). Pause atau selesaikan salah satu sebelum menambah.
        </div>

        <section class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
            <KpiCard label="Active MRR" :value="kpis.active_mrr_formatted" />
            <KpiCard
                label="Potential MRR"
                :value="kpis.potential_mrr_formatted"
            />
            <KpiCard label="Receivable" :value="kpis.receivable_formatted" />
            <KpiCard
                label="Waiting Due"
                :value="String(kpis.waiting_due ?? 0)"
            />
        </section>

        <form
            v-if="showCreate"
            class="bg-card grid gap-3 rounded-xl border p-4 md:max-w-xl"
            @submit.prevent="createProject"
        >
            <Label>Nama project</Label>
            <Input v-model="form.name" required />
            <Label>Primary next action</Label>
            <Input v-model="form.primary_next_action" />
            <Label>Catatan</Label>
            <Textarea v-model="form.description" />
            <div class="flex gap-2">
                <Button type="submit" :disabled="form.processing"
                    >Simpan</Button
                >
                <Button
                    type="button"
                    variant="ghost"
                    @click="showCreate = false"
                >
                    Batal
                </Button>
            </div>
        </form>

        <section class="space-y-3">
            <h2 class="text-sm font-semibold tracking-wide uppercase">
                Top 5 Today
            </h2>
            <div class="grid gap-3 lg:grid-cols-2">
                <PriorityCard
                    v-for="card in top"
                    :key="card.action_id ?? card.project_id"
                    :card="card"
                    @done="doneCard = $event"
                />
            </div>
            <p v-if="top.length === 0" class="text-muted-foreground text-sm">
                Tidak ada prioritas aktif.
            </p>
        </section>

        <section class="space-y-3">
            <h2 class="text-sm font-semibold tracking-wide uppercase">
                Money First
            </h2>
            <div class="grid gap-3 lg:grid-cols-2">
                <PriorityCard
                    v-for="card in money_first"
                    :key="`money-${card.action_id}`"
                    :card="card"
                    @done="doneCard = $event"
                />
            </div>
        </section>

        <section class="space-y-3">
            <h2 class="text-sm font-semibold tracking-wide uppercase">
                Protect MRR
            </h2>
            <div class="grid gap-3 lg:grid-cols-2">
                <PriorityCard
                    v-for="card in protect_mrr"
                    :key="`protect-${card.action_id}`"
                    :card="card"
                    @done="doneCard = $event"
                />
            </div>
        </section>

        <section class="space-y-3">
            <h2 class="text-sm font-semibold tracking-wide uppercase">
                Waiting Too Long
            </h2>
            <div class="grid gap-2">
                <Link
                    v-for="item in waiting_too_long"
                    :key="item.waiting_id"
                    :href="`/projects/${item.project_id}`"
                    class="hover:bg-accent rounded-lg border px-3 py-2 text-sm"
                >
                    {{ item.project_name }} — {{ item.waiting_for }} ({{
                        item.age_days
                    }}
                    hari, {{ item.status }})
                </Link>
            </div>
        </section>

        <section class="space-y-3">
            <h2 class="text-sm font-semibold tracking-wide uppercase">
                Needs Decision
            </h2>
            <div class="grid gap-2">
                <Link
                    v-for="item in needs_decision"
                    :key="item.project_id"
                    :href="`/projects/${item.project_id}`"
                    class="hover:bg-accent rounded-lg border px-3 py-2 text-sm"
                >
                    {{ item.project_name }}
                    <span class="text-muted-foreground">
                        — {{ item.health_reason }}
                    </span>
                </Link>
            </div>
        </section>
    </div>

    <DoneFlowModal :card="doneCard" @update:card="doneCard = $event" />
</template>
