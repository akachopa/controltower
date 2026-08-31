<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import Heading from '@/components/Heading.vue';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Settings', href: '/settings/profile' },
            { title: 'Control Tower', href: '/settings/control-tower' },
        ],
    },
});

defineProps<{
    timezone: string;
    wip: {
        active_development: number;
        limit: number;
        today_max: number;
        today_hard_limit: number;
    };
}>();
</script>

<template>
    <Head title="Control Tower settings" />
    <div class="space-y-4">
        <Heading
            variant="small"
            title="Control Tower"
            description="Batas kerja dan timezone owner."
        />
        <dl class="grid gap-3 text-sm">
            <div>
                <dt class="text-muted-foreground">Timezone</dt>
                <dd class="font-medium">{{ timezone }}</dd>
            </div>
            <div>
                <dt class="text-muted-foreground">Today max / hard limit</dt>
                <dd class="font-medium">
                    {{ wip.today_max }} / {{ wip.today_hard_limit }}
                </dd>
            </div>
            <div>
                <dt class="text-muted-foreground">Active development WIP</dt>
                <dd class="font-medium">
                    {{ wip.active_development }} / {{ wip.limit }}
                </dd>
            </div>
        </dl>
    </div>
</template>
