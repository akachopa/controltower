<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type { PriorityCard } from '@/types/controltower';

const props = defineProps<{
    card: PriorityCard | null;
}>();

const emit = defineEmits<{
    'update:card': [value: PriorityCard | null];
}>();

const open = computed({
    get: () => props.card !== null,
    set: (value: boolean) => {
        if (!value) {
            emit('update:card', null);
        }
    },
});

const nextState = ref('ADD_NEXT_ACTION');
const nextTitle = ref('');
const waitingName = ref('');

watch(
    () => props.card,
    () => {
        nextState.value = 'ADD_NEXT_ACTION';
        nextTitle.value = '';
        waitingName.value = '';
    },
);

const options = [
    { value: 'ADD_NEXT_ACTION', label: 'Tambah next action' },
    { value: 'START_WAITING', label: 'Mulai waiting' },
    { value: 'INTERNAL_REVIEW', label: 'Pindah ke Internal Review' },
    { value: 'CLIENT_REVIEW', label: 'Pindah ke Client Review' },
    { value: 'COLLECTION', label: 'Pindah ke Collection' },
    { value: 'CLOSE_PROJECT', label: 'Tutup project' },
    { value: 'DECIDE_LATER', label: 'Putuskan nanti' },
];

function submit(): void {
    if (!props.card?.action_id) {
        return;
    }

    router.post(
        `/actions/${props.card.action_id}/complete`,
        {
            next_state: nextState.value,
            next_action_title: nextTitle.value,
            waiting_for_name: waitingName.value || 'Client',
            waiting_for_type: 'CLIENT',
        },
        {
            onSuccess: () => emit('update:card', null),
        },
    );
}
</script>

<template>
    <Dialog :open="open" @update:open="open = $event">
        <DialogContent>
            <DialogHeader>
                <DialogTitle>Action completed.</DialogTitle>
                <DialogDescription>What next?</DialogDescription>
            </DialogHeader>
            <div class="grid gap-3">
                <button
                    v-for="option in options"
                    :key="option.value"
                    type="button"
                    class="hover:bg-accent rounded-md border px-3 py-2 text-left text-sm"
                    :class="
                        nextState === option.value
                            ? 'border-primary bg-accent'
                            : ''
                    "
                    @click="nextState = option.value"
                >
                    {{ option.label }}
                </button>
                <div v-if="nextState === 'ADD_NEXT_ACTION'" class="grid gap-2">
                    <Label for="next-title">Next action</Label>
                    <Input
                        id="next-title"
                        v-model="nextTitle"
                        placeholder="Apa langkah berikutnya?"
                    />
                </div>
                <div v-if="nextState === 'START_WAITING'" class="grid gap-2">
                    <Label for="waiting-name">Menunggu siapa?</Label>
                    <Input
                        id="waiting-name"
                        v-model="waitingName"
                        placeholder="Nama client / pihak"
                    />
                </div>
                <Button class="mt-2" @click="submit">Lanjut</Button>
            </div>
        </DialogContent>
    </Dialog>
</template>
