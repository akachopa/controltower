<script setup lang="ts">
import { Badge } from '@/components/ui/badge';

const props = defineProps<{
    lane: string;
}>();

const variant = () => {
    if (props.lane === 'COLLECT' || props.lane === 'PROTECT') {
        return 'default';
    }

    if (props.lane === 'CLOSE') {
        return 'secondary';
    }

    return 'outline';
};
</script>

<template>
    <Badge :variant="variant()">{{ lane }}</Badge>
</template>
