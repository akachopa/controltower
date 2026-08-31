<script setup lang="ts">
defineProps<{
    label: string;
    value: string;
    hint?: string;
}>();
</script>

<template>
    <div class="bg-card rounded-xl border p-4">
        <p class="text-muted-foreground text-xs tracking-wide uppercase">
            {{ label }}
        </p>
        <p class="mt-1 text-xl font-semibold tracking-tight">{{ value }}</p>
        <p v-if="hint" class="text-muted-foreground mt-1 text-xs">{{ hint }}</p>
    </div>
</template>
