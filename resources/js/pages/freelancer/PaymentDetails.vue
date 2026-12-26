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

const props = defineProps<{
    journal: {
        id: number;
        voucher_no: string;
        transaction_date: string;
        description: string | null;
        freelancer?: {
            id: number;
            name: string;
            phone?: string | null;
            email?: string | null;
            project_name?: string | null;
        } | null;
        details: Detail[];
    };
}>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Freelancer Payment Report', href: route('freelancer.payment-report') },
    { title: 'Details', href: route('freelancer.payment.show', props.journal.id) },
];

const totalDebit = computed(() =>
    props.journal.details.reduce((sum, d) => sum + Number(d.debit || 0), 0),
);

const totalCredit = computed(() =>
    props.journal.details.reduce((sum, d) => sum + Number(d.credit || 0), 0),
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
</script>

<template>
    <Head :title="`Payment Details - ${journal.voucher_no}`" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="w-full space-y-6 px-6 py-4">
            <!-- Header bar -->
            <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl bg-blue-900 px-6 py-4 text-white shadow">
                <div>
                    <h1 class="text-xl font-semibold">Freelancer Payment Details</h1>
                    <p class="text-sm opacity-80">Voucher No: {{ journal.voucher_no }}</p>
                </div>
                <div class="flex gap-2">
                    <Link
                        :href="route('freelancer.payment-report')"
                        class="rounded-lg bg-white/10 px-4 py-2 text-sm hover:bg-white/20"
                    >
                        Back
                    </Link>

                    <a
                        :href="route('freelancer.payment.pdf', journal.id)"
                        target="_blank"
                        class="rounded-lg bg-orange-500 px-4 py-2 text-sm font-medium text-white transition hover:bg-orange-600"
                    >
                        ⬇ PDF
                    </a>

                    <Link
                        :href="route('freelancer.payment.edit', journal.id)"
                        class="rounded-lg bg-green-600 px-4 py-2 text-sm font-medium hover:bg-green-700"
                    >
                        Edit Payment
                    </Link>
                </div>
            </div>

            <!-- Info + summary -->
            <div class="grid grid-cols-1 gap-6 xl:grid-cols-4">
                <div class="space-y-6 xl:col-span-3">
                    <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                        <!-- Freelancer Info -->
                        <div class="space-y-3 rounded-xl border bg-white p-6 shadow-sm">
                            <p class="border-b pb-2 text-sm font-semibold text-indigo-900">
                                Freelancer Information
                            </p>
                            <p class="text-sm font-medium text-gray-900">
                                {{ journal.freelancer?.name ?? '—' }}
                            </p>
                            <p v-if="journal.freelancer?.phone" class="text-xs text-gray-900">
                                Phone: {{ journal.freelancer.phone }}
                            </p>
                            <p v-if="journal.freelancer?.email" class="text-xs text-gray-900">
                                Email: {{ journal.freelancer.email }}
                            </p>
                            <p v-if="journal.freelancer?.project_name" class="text-xs text-gray-900">
                                Project: {{ journal.freelancer.project_name }}
                            </p>
                        </div>

                        <!-- Payment Info -->
                        <div class="space-y-3 rounded-xl border bg-white p-6 shadow-sm">
                            <p class="border-b pb-2 text-sm font-semibold text-indigo-900">
                                Payment Information
                            </p>
                            <p class="text-gray-900">
                                <span class="font-semibold">Voucher No:</span> {{ journal.voucher_no }}
                            </p>
                            <p class="text-gray-900">
                                <span class="font-semibold">Date:</span>
                                {{ dayjs(journal.transaction_date).format('DD MMM YYYY') }}
                            </p>
                            <p class="text-gray-900">
                                <span class="font-semibold">Type:</span>
                                <span class="ml-1 inline-flex rounded-full border border-red-200 bg-red-50 px-3 py-1 text-xs font-medium text-red-700">
                                    Payment
                                </span>
                            </p>
                            <p class="text-gray-900">
                                <span class="font-semibold">Description:</span> {{ journal.description ?? '-' }}
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Summary card -->
                <div class="flex flex-col justify-between rounded-xl bg-gradient-to-br from-green-600 to-emerald-600 p-6 text-white shadow">
                    <div>
                        <p class="text-sm opacity-80">Total Debit</p>
                        <p class="mt-1 text-2xl font-bold">{{ formatCurrency(totalDebit) }}</p>

                        <p class="mt-3 text-sm opacity-80">Total Credit</p>
                        <p class="mt-1 text-2xl font-bold">{{ formatCurrency(totalCredit) }}</p>
                    </div>
                </div>
            </div>

            <!-- Entry table -->
            <div class="overflow-x-auto rounded-xl border bg-white shadow-sm">
                <table class="min-w-full text-sm">
                    <thead class="bg-blue-900 text-white">
                        <tr>
                            <th class="px-4 py-3 text-left">#</th>
                            <th class="px-4 py-3 text-left">Account</th>
                            <th class="px-4 py-3 text-right">Debit</th>
                            <th class="px-4 py-3 text-right">Credit</th>
                            <th class="px-4 py-3 text-left">Remarks</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        <tr v-if="journal.details.length === 0">
                            <td colspan="5" class="py-4 text-center text-gray-500">No line items</td>
                        </tr>
                        <tr v-for="(detail, index) in journal.details" :key="detail.id" class="hover:bg-gray-50">
                            <td class="border px-4 py-3 font-medium text-black">{{ index + 1 }}</td>
                            <td class="border px-4 py-3 text-gray-900">
                                <template v-if="detail.account">
                                    <span class="font-medium">{{ detail.account.account_code }}</span>
                                    - {{ detail.account.account_name }}
                                </template>
                                <template v-else>—</template>
                            </td>
                            <td class="border px-4 py-3 text-right font-medium text-black">
                                {{ formatAmount(detail.debit) }}
                            </td>
                            <td class="border px-4 py-3 text-right font-medium text-black">
                                {{ formatAmount(detail.credit) }}
                            </td>
                            <td class="border px-4 py-3 text-gray-700">{{ detail.remarks ?? '' }}</td>
                        </tr>
                    </tbody>
                    <tfoot>
                        <tr class="border-t bg-slate-50 font-semibold text-black">
                            <td colspan="2" class="px-4 py-3 text-right">Total</td>
                            <td class="px-4 py-3 text-right">{{ totalDebit.toFixed(2) }}</td>
                            <td class="px-4 py-3 text-right">{{ totalCredit.toFixed(2) }}</td>
                            <td></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </AppLayout>
</template>
