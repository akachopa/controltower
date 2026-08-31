<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { reactive } from 'vue';
import Heading from '@/components/Heading.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { formatMoney } from '@/lib/format';

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Goals', href: '/goals' }],
    },
});

const props = defineProps<{
    goals: Array<Record<string, any>>;
    combined_target: number;
    combined_current: number | null;
    combined_remaining: number;
}>();

const form = useForm({
    name: '',
    target_amount: '',
    current_amount: '',
});

const amounts = reactive<Record<string, string>>(
    Object.fromEntries(
        props.goals.map((goal) => [
            goal.id,
            goal.current_amount === null ? '' : String(goal.current_amount),
        ]),
    ),
);

function updateGoal(id: string): void {
    const value = amounts[id];
    router.patch(`/goals/${id}`, {
        current_amount: value === '' ? null : Number(value),
    });
}
</script>

<template>
    <Head title="Goals" />
    <div class="flex flex-1 flex-col gap-4 p-4">
        <Heading
            title="Goals"
            description="Current balance masih diisi manual."
        />

        <div class="grid gap-3 sm:grid-cols-3">
            <div class="rounded-xl border p-4">
                <p class="text-muted-foreground text-xs uppercase">
                    Combined target
                </p>
                <p class="text-xl font-semibold">
                    {{ formatMoney(combined_target) }}
                </p>
            </div>
            <div class="rounded-xl border p-4">
                <p class="text-muted-foreground text-xs uppercase">Current</p>
                <p class="text-xl font-semibold">
                    {{ formatMoney(combined_current) }}
                </p>
            </div>
            <div class="rounded-xl border p-4">
                <p class="text-muted-foreground text-xs uppercase">Remaining</p>
                <p class="text-xl font-semibold">
                    {{ formatMoney(combined_remaining) }}
                </p>
            </div>
        </div>

        <div class="grid gap-3 md:grid-cols-2">
            <article
                v-for="goal in goals"
                :key="goal.id"
                class="rounded-xl border p-4"
            >
                <h3 class="text-lg font-semibold">{{ goal.name }}</h3>
                <p class="text-sm">Target {{ goal.target_amount_formatted }}</p>
                <p class="text-sm">
                    Current {{ goal.current_amount_formatted ?? '—' }}
                </p>
                <p class="text-sm">Sisa {{ goal.remaining_formatted }}</p>
                <p class="text-muted-foreground text-sm">
                    Progress
                    {{
                        goal.progress === null
                            ? 'belum diisi'
                            : `${goal.progress}%`
                    }}
                </p>
                <p class="text-muted-foreground text-xs">
                    Target date {{ goal.target_date ?? '—' }}
                </p>
                <form
                    class="mt-3 flex gap-2"
                    @submit.prevent="updateGoal(goal.id)"
                >
                    <Input
                        v-model="amounts[goal.id]"
                        type="number"
                        min="0"
                        placeholder="Current balance"
                    />
                    <Button size="sm" type="submit">Update</Button>
                </form>
            </article>
        </div>

        <form
            class="grid max-w-xl gap-2 rounded-xl border p-4"
            @submit.prevent="
                form
                    .transform((data) => ({
                        ...data,
                        target_amount: Number(data.target_amount),
                        current_amount:
                            data.current_amount === ''
                                ? null
                                : Number(data.current_amount),
                    }))
                    .post('/goals')
            "
        >
            <Input v-model="form.name" placeholder="Nama goal" required />
            <Input
                v-model="form.target_amount"
                type="number"
                min="1"
                placeholder="Target"
                required
            />
            <Button type="submit">Tambah goal</Button>
        </form>
    </div>
</template>
