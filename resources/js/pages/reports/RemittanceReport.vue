<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import dayjs from 'dayjs';
import flatpickr from 'flatpickr';
import { FileDown } from 'lucide-vue-next';
import { onBeforeUnmount, onMounted, ref } from 'vue';

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Remittance Report', href: '/remittance-report' }];

const props = defineProps({
    payments: { type: Object, default: () => ({ data: [] }) },
    grandTotal: { type: [Number, String], default: 0 },
    bankTotal: { type: [Number, String], default: 0 },
    mobileTotal: { type: [Number, String], default: 0 },
    filters: { type: Object, default: () => ({}) },
});

const form = useForm({
    search: props.filters?.search || '',
    channel: props.filters?.channel || '',
    from_date: props.filters?.from_date || '',
    to_date: props.filters?.to_date || '',
});

const fromDateRef = ref<HTMLInputElement | null>(null);
const toDateRef = ref<HTMLInputElement | null>(null);
let fpFrom: flatpickr.Instance | null = null;
let fpTo: flatpickr.Instance | null = null;

onMounted(() => {
    fpFrom = flatpickr(fromDateRef.value!, {
        dateFormat: 'd-m-Y',
        defaultDate: form.from_date || null,
        maxDate: 'today',
        onChange: (_, dateStr) => {
            form.from_date = dateStr;
            if (fpTo) fpTo.set('minDate', dateStr);
        },
    });

    fpTo = flatpickr(toDateRef.value!, {
        dateFormat: 'd-m-Y',
        defaultDate: form.to_date || null,
        maxDate: 'today',
        minDate: form.from_date || null,
        onChange: (_, dateStr) => {
            form.to_date = dateStr;
        },
    });
});

onBeforeUnmount(() => {
    fpFrom?.destroy();
    fpTo?.destroy();
});

function filter() {
    form.get('/remittance-report', { preserveState: true, replace: true });
}

function reset() {
    form.reset();
    fpFrom?.clear();
    fpTo?.clear();
    router.get('/remittance-report');
}

function downloadPdf() {
    const params = new URLSearchParams();
    Object.entries(form.data()).forEach(([key, value]) => {
        if (value) params.set(key, String(value));
    });
    window.open(`/remittance-report/pdf?${params.toString()}`, '_blank');
}

// Channel is inferred from saved FKs (no schema change):
// mobile_bank_id filled -> Mobile Wallet, else Bank (covers all OLD rows)
const channelOf = (p: any) => (p.mobile_bank_id ? 'Mobile Wallet' : 'Bank');

const fmtAmount = (val: number | string) =>
    new Intl.NumberFormat('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }).format(Number(val || 0));

const pageTotal = () =>
    (props.payments?.data || []).reduce((sum: number, p: any) => sum + Number(p.amount || 0), 0);
</script>

<template>
    <Head title="Remittance Report" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-4 overflow-x-auto rounded-xl p-4">
            <!-- Filter -->
            <div class="mb-2 rounded-lg bg-gray-200 shadow">
                <div class="p-4">
                    <div class="mb-3 flex items-center justify-between">
                        <h6 class="flex items-center font-semibold text-gray-900"><i class="bi bi-funnel me-1 mr-1"></i> Filter</h6>
                    </div>

                    <form @submit.prevent="filter" class="space-y-6">
                        <div class="grid grid-cols-1 items-end gap-3 md:grid-cols-12">
                            <div class="md:col-span-4">
                                <label class="mb-1 block text-xs font-semibold text-gray-700">Search (Invoice / Client / Account)</label>
                                <input
                                    v-model="form.search"
                                    type="text"
                                    placeholder="Invoice no, client, account..."
                                    class="w-full rounded-md border border-indigo-200 bg-white px-3 py-2 text-sm text-gray-900 focus:border-indigo-500 focus:ring-1 focus:ring-indigo-50"
                                />
                            </div>

                            <div class="md:col-span-2">
                                <label class="mb-1 block text-xs font-semibold text-gray-700">Channel</label>
                                <select
                                    v-model="form.channel"
                                    class="w-full rounded-md border border-indigo-200 bg-white px-3 py-2 text-sm text-gray-900 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                >
                                    <option value="">All Channels</option>
                                    <option value="Bank">Bank</option>
                                    <option value="Mobile Wallet">Mobile Wallet</option>
                                </select>
                            </div>

                            <div class="md:col-span-2">
                                <label class="mb-1 block text-xs font-semibold text-gray-700">From Date</label>
                                <input
                                    ref="fromDateRef"
                                    type="text"
                                    placeholder="Select from date"
                                    class="w-full rounded-md border border-indigo-200 bg-white px-3 py-2 text-sm text-gray-900 focus:border-indigo-500 focus:ring-1 focus:ring-indigo-50"
                                />
                            </div>

                            <div class="md:col-span-2">
                                <label class="mb-1 block text-xs font-semibold text-gray-700">To Date</label>
                                <input
                                    ref="toDateRef"
                                    type="text"
                                    placeholder="Select to date"
                                    class="w-full rounded-md border border-indigo-200 bg-white px-3 py-2 text-sm text-gray-900 focus:border-indigo-500 focus:ring-1 focus:ring-indigo-50"
                                />
                            </div>

                            <div class="flex gap-2 md:col-span-2">
                                <button
                                    type="submit"
                                    :disabled="form.processing"
                                    class="flex items-center justify-center rounded-lg bg-blue-900 px-4 py-2 text-white hover:bg-blue-500"
                                >
                                    <i class="bi bi-search mr-1"></i> Generate
                                </button>
                                <button
                                    type="button"
                                    @click="reset"
                                    class="flex items-center justify-center rounded-lg border border-gray-300 bg-red-700 px-4 py-2 text-white hover:bg-red-400"
                                >
                                    Reset
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Title + PDF + totals -->
            <div class="mt-2 mb-1 flex w-full items-center">
                <h2 class="text-xl font-bold tracking-wide text-gray-800">Remittance Report</h2>
                <div class="ml-auto flex items-center gap-2">
                    <span class="rounded-full bg-blue-50 px-3 py-1 text-xs font-semibold text-blue-700">Bank: {{ fmtAmount(bankTotal) }}</span>
                    <span class="rounded-full bg-pink-50 px-3 py-1 text-xs font-semibold text-pink-700"
                        >Mobile Wallet: {{ fmtAmount(mobileTotal) }}</span
                    >
                    <button
                        type="button"
                        @click="downloadPdf"
                        class="inline-flex items-center gap-1.5 rounded-lg bg-green-600 px-4 py-2 text-sm font-semibold text-white shadow transition hover:bg-green-700"
                    >
                        <FileDown class="h-4 w-4" /> Download PDF
                    </button>
                </div>
            </div>

            <!-- Table -->
            <div class="overflow-x-auto rounded-xl border border-gray-200 bg-white shadow-sm">
                <table class="min-w-full border-collapse text-left text-sm">
                    <thead class="sticky top-0 bg-blue-900 text-gray-100">
                        <tr>
                            <th class="border px-4 py-2">Date</th>
                            <th class="border px-4 py-2">Invoice No</th>
                            <th class="border px-4 py-2">Client</th>
                            <th class="border px-4 py-2 text-center">Channel</th>
                            <th class="border px-4 py-2">Bank / Mobile Details</th>
                            <th class="border px-4 py-2 text-right">Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                        <template v-if="!payments?.data?.length">
                            <tr>
                                <td colspan="6" class="py-8 text-center font-medium text-red-600">⚠️ No remittance found</td>
                            </tr>
                        </template>

                        <tr v-for="p in payments?.data" :key="p.id" class="hover:bg-gray-50">
                            <td class="border px-4 py-2 text-gray-900">{{ dayjs(p.payment_date).format('DD-MM-YYYY') }}</td>
                            <td class="border px-4 py-2 font-medium text-gray-900">{{ p.invoice_no }}</td>
                            <td class="border px-4 py-2 text-gray-900">{{ p.client_name }}</td>
                            <td class="border px-4 py-2 text-center">
                                <span
                                    v-if="channelOf(p) === 'Bank'"
                                    class="inline-flex rounded-full border border-indigo-200 bg-indigo-50 px-3 py-1 text-xs font-medium text-indigo-700"
                                    >Bank</span
                                >
                                <span
                                    v-else
                                    class="inline-flex rounded-full border border-pink-200 bg-pink-50 px-3 py-1 text-xs font-medium text-pink-700"
                                    >Mobile Wallet</span
                                >
                            </td>
                            <td class="border px-4 py-2">
                                <template v-if="channelOf(p) === 'Bank'">
                                    <div class="space-y-1">
                                        <div class="text-xs text-gray-500">{{ p.bank?.bank_name ?? '-' }}</div>
                                        <div class="text-xs text-gray-500">{{ p.branch?.name ?? '-' }}</div>
                                        <div class="text-xs text-gray-500">{{ p.account_no ?? '-' }}</div>
                                    </div>
                                </template>
                                <template v-else>
                                    <div class="space-y-1">
                                        <div class="text-xs text-gray-500">{{ p.mobile_bank?.bank_name ?? '-' }}</div>
                                        <div class="text-xs text-gray-500">{{ p.mobile_account?.bank_account_no ?? '-' }}</div>
                                        <div class="text-xs text-gray-500">{{ p.mobile_account_no ?? '-' }}</div>
                                    </div>
                                </template>
                            </td>
                            <td class="border px-4 py-2 text-right font-semibold text-green-700">{{ fmtAmount(p.amount) }}</td>
                        </tr>
                    </tbody>
                    <tfoot v-if="payments?.data?.length">
                        <tr class="bg-gray-50 font-semibold">
                            <td colspan="5" class="border px-4 py-2 text-right text-gray-700">Page Total</td>
                            <td class="border px-4 py-2 text-right text-gray-900">{{ fmtAmount(pageTotal()) }}</td>
                        </tr>
                        <tr class="bg-blue-900 font-bold text-white">
                            <td colspan="5" class="border px-4 py-2 text-right">Grand Total (all filtered)</td>
                            <td class="border px-4 py-2 text-right">{{ fmtAmount(grandTotal) }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>

            <!-- Pagination -->
            <div v-if="payments?.links?.length > 3" class="flex flex-wrap items-center gap-1">
                <template v-for="(link, i) in payments.links" :key="i">
                    <Link
                        v-if="link.url"
                        :href="link.url"
                        v-html="link.label"
                        class="rounded-md border px-3 py-1.5 text-xs font-medium"
                        :class="link.active ? 'border-blue-900 bg-blue-900 text-white' : 'border-gray-300 bg-white text-gray-700 hover:bg-gray-100'"
                    />
                    <span v-else v-html="link.label" class="rounded-md border border-gray-200 px-3 py-1.5 text-xs text-gray-400" />
                </template>
            </div>
        </div>
    </AppLayout>
</template>
