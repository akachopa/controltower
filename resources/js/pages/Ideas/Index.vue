<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import Heading from '@/components/Heading.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Ideas', href: '/ideas' }],
    },
});

defineProps<{
    ideas: Array<Record<string, any>>;
    wip: { active_development: number; limit: number; full: boolean };
}>();

const form = useForm({
    title: '',
    problem: '',
    status: 'CAPTURED',
});

function park(id: string): void {
    router.patch(`/ideas/${id}`, { status: 'PARKED' });
}

function activate(id: string, canActivate: boolean): void {
    router.post(`/ideas/${id}/activate`, {
        owner_override: !canActivate,
        reason: canActivate ? 'Activation gate terpenuhi' : 'Owner override',
    });
}
</script>

<template>
    <Head title="Ideas" />
    <div class="flex flex-1 flex-col gap-4 p-4">
        <Heading
            title="Ideas"
            description="Ide baru default captured/parked. Jangan langsung masuk development."
        />

        <div
            v-if="wip.full"
            class="rounded-lg border border-amber-300 bg-amber-50 px-4 py-3 text-sm dark:border-amber-800 dark:bg-amber-950"
        >
            Sudah ada {{ wip.active_development }} development aktif. Pause atau
            selesaikan salah satu sebelum mengaktifkan ide menjadi project
            development.
        </div>

        <form
            class="grid max-w-xl gap-2 rounded-xl border p-4"
            @submit.prevent="
                form.post('/ideas', { onSuccess: () => form.reset() })
            "
        >
            <Label>Judul</Label>
            <Input v-model="form.title" required />
            <Label>Problem</Label>
            <Textarea v-model="form.problem" />
            <Button type="submit" :disabled="form.processing">Catat ide</Button>
        </form>

        <div class="grid gap-3">
            <article
                v-for="idea in ideas"
                :key="idea.id"
                class="rounded-xl border p-4"
            >
                <div class="flex flex-wrap items-center gap-2">
                    <h3 class="font-semibold">{{ idea.title }}</h3>
                    <span class="text-muted-foreground text-xs">
                        {{ idea.status_label }}
                    </span>
                </div>
                <p class="text-muted-foreground mt-1 text-sm">
                    {{ idea.problem }}
                </p>
                <div class="mt-3 flex flex-wrap gap-2">
                    <Button size="sm" variant="outline" @click="park(idea.id)">
                        Park
                    </Button>
                    <Button
                        size="sm"
                        @click="activate(idea.id, idea.can_activate)"
                    >
                        Activate
                    </Button>
                </div>
            </article>
        </div>
    </div>
</template>
