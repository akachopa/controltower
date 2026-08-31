<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import Heading from '@/components/Heading.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { formatDate } from '@/lib/format';
import type { Option, WaitingCard } from '@/types/controltower';

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Waiting', href: '/waiting' }],
    },
});

defineProps<{
    items: WaitingCard[];
    projects: Array<{ id: string; name: string }>;
    options: { types: Option[] };
    filters: { status: string };
}>();

const form = useForm({
    project_id: '',
    waiting_for_name: '',
    waiting_for_type: 'CLIENT',
    next_followup_at: '',
});
</script>

<template>
    <Head title="Waiting" />
    <div class="flex flex-1 flex-col gap-4 p-4">
        <Heading
            title="Waiting"
            description="Pisahkan pekerjaan aktif dari yang sedang menunggu orang lain."
        />

        <form
            class="bg-card grid gap-2 rounded-xl border p-4 md:grid-cols-2"
            @submit.prevent="form.post('/waiting')"
        >
            <div class="grid gap-1">
                <Label>Project</Label>
                <select
                    v-model="form.project_id"
                    required
                    class="border-input h-9 rounded-md border bg-transparent px-2 text-sm"
                >
                    <option value="" disabled>Pilih project</option>
                    <option
                        v-for="project in projects"
                        :key="project.id"
                        :value="project.id"
                    >
                        {{ project.name }}
                    </option>
                </select>
            </div>
            <div class="grid gap-1">
                <Label>Menunggu</Label>
                <Input v-model="form.waiting_for_name" required />
            </div>
            <div class="grid gap-1">
                <Label>Tipe</Label>
                <select
                    v-model="form.waiting_for_type"
                    class="border-input h-9 rounded-md border bg-transparent px-2 text-sm"
                >
                    <option
                        v-for="option in options.types"
                        :key="option.value"
                        :value="option.value"
                    >
                        {{ option.label }}
                    </option>
                </select>
            </div>
            <div class="flex items-end">
                <Button type="submit" :disabled="form.processing">
                    Simpan waiting
                </Button>
            </div>
        </form>

        <div class="grid gap-3">
            <article
                v-for="item in items"
                :key="item.id"
                class="bg-card rounded-xl border p-4"
            >
                <div class="flex flex-wrap items-center gap-2">
                    <span
                        class="rounded-full border px-2 py-0.5 text-xs"
                        :class="{
                            'border-amber-300 text-amber-800':
                                item.status === 'FOLLOW_UP_DUE',
                            'border-red-300 text-red-800':
                                item.status === 'STALE',
                        }"
                    >
                        {{ item.status_label }}
                    </span>
                    <span class="text-muted-foreground text-xs">
                        {{ item.waiting_for_type_label }}
                    </span>
                </div>
                <h3 class="mt-2 font-semibold">{{ item.project_name }}</h3>
                <p class="text-sm">Menunggu {{ item.waiting_for_name }}</p>
                <p class="text-muted-foreground text-xs">
                    Sejak {{ formatDate(item.waiting_since) }} · follow-up
                    {{ formatDate(item.next_followup_at) }} · {{ item.age_days }}
                    hari
                </p>
                <div class="mt-3 flex flex-wrap gap-2">
                    <Button
                        size="sm"
                        @click="
                            router.post(`/waiting/${item.id}/contacted`)
                        "
                    >
                        Mark Contacted
                    </Button>
                    <Button
                        size="sm"
                        variant="outline"
                        @click="router.post(`/waiting/${item.id}/snooze`)"
                    >
                        Snooze
                    </Button>
                    <Button
                        size="sm"
                        variant="secondary"
                        @click="router.post(`/waiting/${item.id}/resolve`)"
                    >
                        Response Received
                    </Button>
                    <Button size="sm" variant="ghost" as-child>
                        <Link :href="`/projects/${item.project_id}`">
                            Open Project
                        </Link>
                    </Button>
                </div>
            </article>
        </div>
    </div>
</template>
