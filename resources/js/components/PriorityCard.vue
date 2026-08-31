<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3';
import { usePage } from '@inertiajs/vue3';
import HealthBadge from '@/components/HealthBadge.vue';
import LaneBadge from '@/components/LaneBadge.vue';
import { Button } from '@/components/ui/button';
import { formatDate } from '@/lib/format';
import type { PriorityCard } from '@/types/controltower';

const props = defineProps<{
    card: PriorityCard;
}>();

const emit = defineEmits<{
    done: [card: PriorityCard];
}>();

const timezone = usePage().props.auth.user?.timezone ?? 'Asia/Jakarta';

function start(): void {
    if (!props.card.action_id) {
        return;
    }

    router.post(`/actions/${props.card.action_id}/start`);
}

function snooze(): void {
    if (!props.card.action_id) {
        return;
    }

    router.post(`/actions/${props.card.action_id}/snooze`);
}
</script>

<template>
    <article class="bg-card flex flex-col gap-3 rounded-xl border p-4">
        <div class="flex flex-wrap items-center gap-2">
            <LaneBadge :lane="card.lane" />
            <HealthBadge :health="card.health" />
            <span class="text-muted-foreground ml-auto text-xs">
                Score {{ card.priority_score }}
            </span>
        </div>
        <div>
            <p class="text-muted-foreground text-xs">{{ card.project_name }}</p>
            <h3 class="text-base leading-snug font-semibold">
                {{ card.title }}
            </h3>
        </div>
        <ul
            v-if="card.why_now.length"
            class="text-muted-foreground list-disc space-y-1 pl-4 text-sm"
        >
            <li v-for="reason in card.why_now" :key="reason">{{ reason }}</li>
        </ul>
        <div
            class="text-muted-foreground flex flex-wrap gap-x-4 gap-y-1 text-xs"
        >
            <span v-if="card.revenue_context">{{ card.revenue_context }}</span>
            <span>Due {{ formatDate(card.due_at, timezone) }}</span>
            <span>{{ card.effort_label }}</span>
        </div>
        <div class="flex flex-wrap gap-2">
            <Button size="sm" @click="start">Start</Button>
            <Button size="sm" variant="secondary" @click="emit('done', card)">
                Done
            </Button>
            <Button size="sm" variant="outline" @click="snooze">Snooze</Button>
            <Button size="sm" variant="ghost" as-child>
                <Link :href="`/projects/${card.project_id}`">Open Project</Link>
            </Button>
        </div>
    </article>
</template>
