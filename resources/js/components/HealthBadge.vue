<script setup lang="ts">
const props = defineProps<{
    health: string;
}>();
</script>

<template>
    <span
        class="inline-flex items-center gap-1.5 rounded-full border px-2 py-0.5 text-xs font-medium"
        :class="{
            'border-emerald-200 bg-emerald-50 text-emerald-800 dark:border-emerald-900 dark:bg-emerald-950 dark:text-emerald-300':
                health === 'GREEN',
            'border-amber-200 bg-amber-50 text-amber-800 dark:border-amber-900 dark:bg-amber-950 dark:text-amber-300':
                health === 'YELLOW',
            'border-red-200 bg-red-50 text-red-800 dark:border-red-900 dark:bg-red-950 dark:text-red-300':
                health === 'RED',
        }"
    >
        <span
            class="size-1.5 rounded-full"
            :class="{
                'bg-emerald-500': health === 'GREEN',
                'bg-amber-500': health === 'YELLOW',
                'bg-red-500': health === 'RED',
            }"
        />
        {{ health }}
    </span>
</template>
