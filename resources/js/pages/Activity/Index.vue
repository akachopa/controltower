<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { usePage } from '@inertiajs/vue3';
import Heading from '@/components/Heading.vue';
import { Button } from '@/components/ui/button';
import { formatDateTime } from '@/lib/format';

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Activity', href: '/activity' }],
    },
});

defineProps<{
    activities: {
        data: Array<Record<string, any>>;
        links: Array<{ url: string | null; label: string; active: boolean }>;
        meta: { current_page: number; last_page: number; total: number };
    };
}>();

const timezone = usePage().props.auth.user?.timezone ?? 'Asia/Jakarta';
</script>

<template>
    <Head title="Activity" />
    <div class="flex flex-1 flex-col gap-4 p-4">
        <Heading
            title="Activity"
            description="Jejak kerja dari sistem dan input manual."
        />
        <ol class="space-y-3">
            <li
                v-for="item in activities.data"
                :key="item.id"
                class="rounded-xl border p-4 text-sm"
            >
                <p class="text-muted-foreground text-xs">
                    {{ formatDateTime(item.occurred_at, timezone) }} ·
                    {{ item.source }}
                </p>
                <p class="mt-1">{{ item.summary }}</p>
                <Link
                    v-if="item.project_id"
                    :href="`/projects/${item.project_id}`"
                    class="text-primary text-xs"
                >
                    {{ item.project_name }}
                </Link>
            </li>
        </ol>
        <div class="flex flex-wrap gap-2">
            <Button
                v-for="link in activities.links"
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
