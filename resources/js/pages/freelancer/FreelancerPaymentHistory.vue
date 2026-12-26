<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { type BreadcrumbItem } from '@/types';
import { computed } from 'vue';
import dayjs from 'dayjs';

interface Detail {
    id: number;
    account_id: number;
    debit: number | string;
    credit: number | string;
    remarks?: string | null;
    account?: { id: number; account_code: string; account_name: string } | null;
}

interface Journal {
    id: number;
    voucher_no: string;
    transaction_date: string;
    description: string | null;
    details: Detail[];
}

const props = defineProps<{
    freelancer: {
        id: number;
        name: string;
        phone?: string | null;
        email?: string | null;
        project_name?: string | null;
        project_type?: string | null;
    };
    journals: Journal[];
}>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Freelancer List', href: route('freelancer.index') },
    { title: 'Payments', href: route('freelancer.payments', props.freelancer.id) },
];

const totalDebit = computed(() =>
    props.journals.reduce(
        (sum, j) => sum + j.details.reduce((s, d) => s + Number(d.debit || 0), 0),
        0,
    ),
);

const totalCredit = computed(() =>
    props.journals.reduce(
        (sum, j) => sum + j.details.reduce((s, d) => s + Number(d.credit || 0), 0),
        0,
    ),
);

function formatAmount(value: number | string | null | undefined) {
    return Number(value || 0).toFixed(2);
}

function formatCurrency(value: number) {
    return new Intl.NumberFormat('en-BD', {
        style: 'currency',
        currency: 'BDT',
        minimumFractionDigits: 2,
    }).format(value || 0);
}

function journalTotal(journal: Journal, field: 'debit' | 'credit') {
    return journal.details.reduce((sum, d) => sum + Number(d[field] || 0), 0);
}
</script>

<template>
    <Head :title="`Payments - ${freelancer.name}`" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="w-full space-y-6 px-6 py-4">
            <!-- Header bar -->
            <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl bg-blue-900 px-6 py-4 text-white shadow">
                <div>
                    <h1 class="text-xl font-semibold">Freelancer Payment History</h1>
                    <p class="text-sm opacity-80">{{ freelancer.name }} · {{ journals.length }} payments</p>
                </div>
                <div class="flex gap-2">
                    <Link
                        :href="route('freelancer.index')"
                        class="rounded-lg bg-white/10 px-4 py-2 text-sm hover:bg-white/20"
                    >
                        Back
                    </Link>

                    <a
                        :href="route('freelancer.payments.pdf', freelancer.id)"
                        target="_blank"
                        class="rounded-lg bg-orange-500 px-4 py-2 text-sm font-medium text-white transition hover:bg-orange-600"
                    >
                        ⬇ PDF
                    </a>
                </div>
            </div>

            <!-- Info + summary -->
            <div class="grid grid-cols-1 gap-6 xl:grid-cols-4">
                <div class="space-y-3 rounded-xl border bg-white p-6 shadow-sm xl:col-span-3">
                    <p class="border-b pb-2 text-sm font-semibold text-indigo-900">
                        Freelancer Information
                    </p>
                    <p class="text-sm font-medium text-gray-900">{{ freelancer.name }}</p>
                    <p v-if="freelancer.phone" class="text-xs text-gray-900">Phone: {{ freelancer.phone }}</p>
                    <p v-if="freelancer.email" class="text-xs text-gray-900">Email: {{ freelancer.email }}</p>
                    <p v-if="freelancer.project_name" class="text-xs text-gray-900">
                        Project: {{ freelancer.project_name }}
                    </p>
                </div>

                <div class="flex flex-col justify-between rounded-xl bg-gradient-to-br from-green-600 to-emerald-600 p-6 text-white shadow">
                    <div>
                        <p class="text-sm opacity-80">Total Payments</p>
                        <p class="mt-1 text-2xl font-bold">{{ journals.length }}</p>

                        <p class="mt-3 text-sm opacity-80">Total Payment</p>
                        <p class="mt-1 text-2xl font-bold">{{ formatCurrency(totalDebit) }}</p>
                    </div>
                </div>
            </div>

            <!-- Payments with details -->
            <div v-if="journals.length === 0" class="rounded-xl border bg-white p-8 text-center text-sm text-gray-500 shadow-sm">
                No payments found for this freelancer.
            </div>

            <div
                v-for="journal in journals"
                :key="journal.id"
                class="overflow-x-auto rounded-xl border bg-white shadow-sm"
            >
                <div class="flex flex-wrap items-center justify-between gap-2 bg-slate-50 px-4 py-3">
                    <div>
                        <p class="text-sm font-semibold text-black">
                            {{ journal.voucher_no }}
                            <span class="ml-2 font-normal text-gray-600">
                                {{ dayjs(journal.transaction_date).format('DD MMM YYYY') }}
                            </span>
                        </p>
                        <p v-if="journal.description" class="text-xs text-gray-600">
                            {{ journal.description }}
                        </p>
                    </div>
                    <div class="flex gap-2">
                        <Link
                            :href="route('freelancer.payment.show', journal.id)"
                            class="rounded-md border border-blue-200 px-3 py-1.5 text-xs font-medium text-blue-600 hover:bg-blue-50"
                        >
                            Details
                        </Link>
                        <a
                            :href="route('freelancer.payment.pdf', journal.id)"
                            target="_blank"
                            class="rounded-md border border-orange-200 px-3 py-1.5 text-xs font-medium text-orange-600 hover:bg-orange-50"
                        >
                            PDF
                        </a>
                    </div>
                </div>

                <table class="min-w-full text-sm">
                    <thead class="bg-blue-900 text-white">
                        <tr>
                            <th class="px-4 py-2 text-left">#</th>
                            <th class="px-4 py-2 text-left">Account</th>
                            <th class="px-4 py-2 text-right">Debit</th>
                            <th class="px-4 py-2 text-right">Credit</th>
                            <th class="px-4 py-2 text-left">Remarks</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        <tr v-for="(detail, index) in journal.details" :key="detail.id" class="hover:bg-gray-50">
                            <td class="border px-4 py-2 font-medium text-black">{{ index + 1 }}</td>
                            <td class="border px-4 py-2 text-gray-900">
                                <template v-if="detail.account">
                                    <span class="font-medium">{{ detail.account.account_code }}</span>
                                    - {{ detail.account.account_name }}
                                </template>
                                <template v-else>—</template>
                            </td>
                            <td class="border px-4 py-2 text-right font-medium text-black">
                                {{ formatAmount(detail.debit) }}
                            </td>
                            <td class="border px-4 py-2 text-right font-medium text-black">
                                {{ formatAmount(detail.credit) }}
                            </td>
                            <td class="border px-4 py-2 text-gray-700">{{ detail.remarks ?? '' }}</td>
                        </tr>
                    </tbody>
                    <tfoot>
                        <tr class="border-t bg-slate-50 font-semibold text-black">
                            <td colspan="2" class="px-4 py-2 text-right">Total</td>
                            <td class="px-4 py-2 text-right">{{ journalTotal(journal, 'debit').toFixed(2) }}</td>
                            <td class="px-4 py-2 text-right">{{ journalTotal(journal, 'credit').toFixed(2) }}</td>
                            <td></td>
                        </tr>
                    </tfoot>
                </table>
            </div>

            <div v-if="journals.length > 0" class="flex justify-end rounded-xl border bg-slate-50 px-6 py-4 text-sm font-bold text-black shadow-sm">
                <span class="mr-6">Grand Total Debit: {{ totalDebit.toFixed(2) }}</span>
                <span>Grand Total Credit: {{ totalCredit.toFixed(2) }}</span>
            </div>
        </div>
    </AppLayout>
</template>
