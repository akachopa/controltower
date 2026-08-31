<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import Heading from '@/components/Heading.vue';
import KpiCard from '@/components/KpiCard.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type { Kpis } from '@/types/controltower';

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Money', href: '/money' }],
    },
});

defineProps<{
    kpis: Kpis;
    contracts: Array<Record<string, any>>;
    opportunities: Array<Record<string, any>>;
    receivables: Array<Record<string, any>>;
    projects: Array<{ id: string; name: string; client_id: string | null }>;
}>();

const receivableForm = useForm({
    project_id: '',
    description: '',
    amount: '',
    status: 'EXPECTED',
});

const paymentForms = useForm({
    amount: '',
    paid_at: new Date().toISOString().slice(0, 10),
    payment_method: 'TRANSFER',
    reference: '',
});

function addReceivable(): void {
    receivableForm
        .transform((data) => ({
            ...data,
            amount: data.amount === '' ? null : Number(data.amount),
        }))
        .post('/receivables', {
            onSuccess: () => receivableForm.reset('description', 'amount'),
        });
}

function pay(id: string): void {
    paymentForms
        .transform((data) => ({
            ...data,
            amount: Number(data.amount),
        }))
        .post(`/receivables/${id}/payments`, {
            onSuccess: () => paymentForms.reset('amount', 'reference'),
        });
}
</script>

<template>
    <Head title="Money" />
    <div class="flex flex-1 flex-col gap-6 p-4">
        <Heading
            title="Money"
            description="Angka disimpan sebagai integer Rupiah. Yang tidak diketahui tetap kosong."
        />

        <section class="grid gap-3 sm:grid-cols-2 xl:grid-cols-5">
            <KpiCard label="Active MRR" :value="kpis.active_mrr_formatted" />
            <KpiCard
                label="Potential MRR"
                :value="kpis.potential_mrr_formatted"
            />
            <KpiCard
                label="Weighted Potential"
                :value="kpis.weighted_potential_mrr_formatted"
            />
            <KpiCard label="Receivable" :value="kpis.receivable_formatted" />
            <KpiCard
                label="Collected This Month"
                :value="kpis.collected_this_month_formatted"
            />
        </section>

        <section>
            <h2 class="mb-2 text-sm font-semibold uppercase">
                Active Recurring
            </h2>
            <div class="overflow-x-auto rounded-xl border">
                <table class="w-full text-sm">
                    <thead class="bg-muted/50 text-left">
                        <tr>
                            <th class="px-3 py-2">Project</th>
                            <th class="px-3 py-2">Gross</th>
                            <th class="px-3 py-2">Tracked net / bulan</th>
                            <th class="px-3 py-2">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="item in contracts"
                            :key="item.id"
                            class="border-t"
                        >
                            <td class="px-3 py-2">{{ item.project_name }}</td>
                            <td class="px-3 py-2">
                                {{ item.gross_amount_formatted ?? '—' }}
                            </td>
                            <td class="px-3 py-2">
                                {{ item.tracked_net_amount_formatted ?? '—' }}
                            </td>
                            <td class="px-3 py-2">{{ item.status }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>

        <section>
            <h2 class="mb-2 text-sm font-semibold uppercase">Opportunities</h2>
            <div class="overflow-x-auto rounded-xl border">
                <table class="w-full text-sm">
                    <thead class="bg-muted/50 text-left">
                        <tr>
                            <th class="px-3 py-2">Project</th>
                            <th class="px-3 py-2">Potential MRR</th>
                            <th class="px-3 py-2">Prob</th>
                            <th class="px-3 py-2">Weighted</th>
                            <th class="px-3 py-2">Stage</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="item in opportunities"
                            :key="item.id"
                            class="border-t"
                        >
                            <td class="px-3 py-2">{{ item.project_name }}</td>
                            <td class="px-3 py-2">
                                {{ item.potential_mrr_formatted ?? '—' }}
                            </td>
                            <td class="px-3 py-2">{{ item.probability }}%</td>
                            <td class="px-3 py-2">
                                {{
                                    item.weighted_potential_mrr_formatted ?? '—'
                                }}
                            </td>
                            <td class="px-3 py-2">{{ item.stage }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>

        <section class="space-y-3">
            <h2 class="text-sm font-semibold uppercase">Receivables</h2>
            <form
                class="grid gap-2 rounded-xl border p-4 md:grid-cols-4"
                @submit.prevent="addReceivable"
            >
                <select
                    v-model="receivableForm.project_id"
                    required
                    class="border-input h-9 rounded-md border bg-transparent px-2 text-sm"
                >
                    <option value="" disabled>Project</option>
                    <option
                        v-for="project in projects"
                        :key="project.id"
                        :value="project.id"
                    >
                        {{ project.name }}
                    </option>
                </select>
                <Input
                    v-model="receivableForm.description"
                    placeholder="Deskripsi"
                    required
                />
                <Input
                    v-model="receivableForm.amount"
                    type="number"
                    min="0"
                    placeholder="Jumlah (kosongkan jika belum tahu)"
                />
                <Button type="submit">Catat receivable</Button>
            </form>

            <div class="grid gap-3">
                <article
                    v-for="item in receivables"
                    :key="item.id"
                    class="rounded-xl border p-4"
                >
                    <h3 class="font-medium">
                        {{ item.project_name }} — {{ item.description }}
                    </h3>
                    <p class="text-sm">
                        {{ item.amount_formatted ?? 'jumlah belum diketahui' }}
                        · {{ item.status_label }} · terbayar
                        {{ item.paid_amount_formatted }}
                    </p>
                    <form
                        class="mt-3 flex flex-wrap gap-2"
                        @submit.prevent="pay(item.id)"
                    >
                        <Input
                            v-model="paymentForms.amount"
                            type="number"
                            min="1"
                            placeholder="Nominal payment"
                            class="w-40"
                            required
                        />
                        <Input
                            v-model="paymentForms.paid_at"
                            type="date"
                            class="w-40"
                        />
                        <Button size="sm" type="submit">
                            Konfirmasi payment
                        </Button>
                    </form>
                </article>
            </div>
        </section>
    </div>
</template>
