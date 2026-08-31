<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import HealthBadge from '@/components/HealthBadge.vue';
import Heading from '@/components/Heading.vue';
import LaneBadge from '@/components/LaneBadge.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { formatDate, formatMoney } from '@/lib/format';
import type { Option } from '@/types/controltower';

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Projects', href: '/projects' }],
    },
});

const props = defineProps<{
    projects: {
        data: Array<Record<string, unknown>>;
        meta: {
            current_page: number;
            last_page: number;
            total: number;
            from: number | null;
            to: number | null;
        };
        links: Array<{ url: string | null; label: string; active: boolean }>;
    };
    filters: {
        search: string;
        stage: string;
        lane: string;
        category: string;
        health: string;
        sort: string;
        direction: string;
    };
    options: {
        stages: Option[];
        lanes: Option[];
        categories: Option[];
    };
}>();

const search = ref(props.filters.search);
const stage = ref(props.filters.stage);
const lane = ref(props.filters.lane);

function apply(): void {
    router.get(
        '/projects',
        {
            search: search.value,
            stage: stage.value,
            lane: lane.value,
            sort: props.filters.sort,
            direction: props.filters.direction,
        },
        { preserveState: true, replace: true },
    );
}

function sortBy(column: string): void {
    const direction =
        props.filters.sort === column && props.filters.direction === 'desc'
            ? 'asc'
            : 'desc';
    router.get(
        '/projects',
        { ...props.filters, sort: column, direction },
        { preserveState: true, replace: true },
    );
}

const rows = computed(() => props.projects.data);
</script>

<template>
    <Head title="Projects" />
    <div class="flex flex-1 flex-col gap-4 p-4">
        <Heading
            title="Projects"
            description="Portfolio aktif, waiting, dan parked."
        />

        <form class="grid gap-2 md:grid-cols-4" @submit.prevent="apply">
            <Input v-model="search" placeholder="Cari project..." />
            <select
                v-model="stage"
                class="border-input h-9 rounded-md border bg-transparent px-2 text-sm"
            >
                <option value="">Semua stage</option>
                <option
                    v-for="option in options.stages"
                    :key="option.value"
                    :value="option.value"
                >
                    {{ option.label }}
                </option>
            </select>
            <select
                v-model="lane"
                class="border-input h-9 rounded-md border bg-transparent px-2 text-sm"
            >
                <option value="">Semua lane</option>
                <option
                    v-for="option in options.lanes"
                    :key="option.value"
                    :value="option.value"
                >
                    {{ option.label }}
                </option>
            </select>
            <Button type="submit">Filter</Button>
        </form>

        <div class="hidden overflow-x-auto rounded-xl border md:block">
            <table class="w-full text-sm">
                <thead class="bg-muted/50 text-left">
                    <tr>
                        <th class="px-3 py-2">No</th>
                        <th class="px-3 py-2">
                            <button type="button" @click="sortBy('name')">
                                Project
                            </button>
                        </th>
                        <th class="px-3 py-2">Category</th>
                        <th class="px-3 py-2">Stage</th>
                        <th class="px-3 py-2">Lane</th>
                        <th class="px-3 py-2">Health</th>
                        <th class="px-3 py-2">Primary Next Action</th>
                        <th class="px-3 py-2">MRR</th>
                        <th class="px-3 py-2">Potential</th>
                        <th class="px-3 py-2">Waiting</th>
                        <th class="px-3 py-2">Last Activity</th>
                        <th class="px-3 py-2">
                            <button type="button" @click="sortBy('priority')">
                                Priority
                            </button>
                        </th>
                        <th class="px-3 py-2">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="(project, index) in rows"
                        :key="String(project.id)"
                        class="border-t"
                    >
                        <td class="px-3 py-2">
                            {{
                                (projects.meta.from ?? 1) + index
                            }}
                        </td>
                        <td class="px-3 py-2 font-medium">
                            {{ project.name }}
                        </td>
                        <td class="px-3 py-2">{{ project.category_label }}</td>
                        <td class="px-3 py-2">{{ project.stage_label }}</td>
                        <td class="px-3 py-2">
                            <LaneBadge :lane="String(project.lane)" />
                        </td>
                        <td class="px-3 py-2">
                            <HealthBadge :health="String(project.health)" />
                        </td>
                        <td class="max-w-56 px-3 py-2">
                            {{
                                (project.primary_next_action as { title?: string } | null)
                                    ?.title ?? '—'
                            }}
                        </td>
                        <td class="px-3 py-2">
                            {{
                                formatMoney(
                                    project.tracked_net_monthly as number | null,
                                )
                            }}
                        </td>
                        <td class="px-3 py-2">
                            {{
                                formatMoney(
                                    project.potential_mrr as number | null,
                                )
                            }}
                        </td>
                        <td class="px-3 py-2">
                            {{
                                (project.waiting as { waiting_for_name?: string } | null)
                                    ?.waiting_for_name ?? '—'
                            }}
                        </td>
                        <td class="px-3 py-2">
                            {{ formatDate(project.last_activity_at as string) }}
                        </td>
                        <td class="px-3 py-2">{{ project.priority_score ?? '—' }}</td>
                        <td class="px-3 py-2">
                            <Button size="sm" variant="outline" as-child>
                                <Link :href="`/projects/${project.id}`">
                                    Open
                                </Link>
                            </Button>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div class="grid gap-3 md:hidden">
            <Link
                v-for="project in rows"
                :key="String(project.id)"
                :href="`/projects/${project.id}`"
                class="bg-card rounded-xl border p-4"
            >
                <div class="flex items-center gap-2">
                    <LaneBadge :lane="String(project.lane)" />
                    <HealthBadge :health="String(project.health)" />
                </div>
                <h3 class="mt-2 font-semibold">{{ project.name }}</h3>
                <p class="text-muted-foreground mt-1 text-sm">
                    {{
                        (project.primary_next_action as { title?: string } | null)
                            ?.title ?? 'Tidak ada next action'
                    }}
                </p>
            </Link>
        </div>

        <div class="flex flex-wrap gap-2">
            <Button
                v-for="link in projects.links"
                :key="link.label"
                size="sm"
                variant="outline"
                :disabled="!link.url"
                @click="link.url && router.visit(link.url)"
            >
                <span v-html="link.label" />
            </Button>
        </div>
    </div>
</template>
