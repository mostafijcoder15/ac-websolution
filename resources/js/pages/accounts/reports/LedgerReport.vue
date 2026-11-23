<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { ledger_report } from '@/routes';
// import axios from 'axios';
import { type BreadcrumbItem } from '@/types';
import { Head, router, useForm } from '@inertiajs/vue3';
import { FileDown } from 'lucide-vue-next';
import Treeselect from '@zanmato/vue3-treeselect';
import dayjs from 'dayjs';
import flatpickr from 'flatpickr';
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';

import TabMenu from '@/pages/accounts/reports/Components/TabMenu.vue';

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Ledger Report',
        href: ledger_report().url,
    },
];

interface Account {
    id: number;
    account_name: string;
    account_type: string;
    parent_id?: number | null;
}

interface LedgerTransaction {
    voucher_no: string;
    date: string;
    type: string;
    description?: string;
    debit: number;
    credit: number;
    balance: number;
}

interface Summary {
    total_debit: number | string;
    total_credit: number | string;
    total_transactions: number;
    net_change: number | string;
}

interface Filters {
    account_id?: number | string | null;
    from_date?: string | null;
    to_date?: string | null;
}

// ── Props ─────────────────────────────────────────────────────────────────────

const props = defineProps<{
    accounts: Account[];
    account: Account | null;
    ledger: LedgerTransaction[];
    opening_balance: number | string; // ✅ Laravel returns "500000.00" (string)
    closing_balance: number | string; // ✅ same
    summary: Summary;
    filters: Filters;
}>();

const form = useForm({
    account_id: props.filters.account_id ?? props.account.id,
    from_date: props.filters.from_date ?? null,
    to_date: props.filters.to_date ?? null,
});

// Refs for flatpickr
const fromDateRef = ref<HTMLInputElement | null>(null);
const toDateRef = ref<HTMLInputElement | null>(null);
let fpFrom: flatpickr.Instance | null = null;
let fpTo: flatpickr.Instance | null = null;

onMounted(() => {
    // From Date
    fpFrom = flatpickr(fromDateRef.value!, {
        dateFormat: 'd-m-Y',
        defaultDate: form.from_date || null, // ✅ NO auto today
        maxDate: 'today',
        onChange: (_, dateStr) => {
            form.from_date = dateStr;

            if (fpTo) {
                fpTo.set('minDate', dateStr);
            }
        },
    });

    // To Date
    fpTo = flatpickr(toDateRef.value!, {
        dateFormat: 'd-m-Y',
        defaultDate: form.to_date || null, // ✅ NO auto today
        maxDate: 'today',
        minDate: form.from_date || null,
        onChange: (_, dateStr) => {
            form.to_date = dateStr;
        },
    });
});

onBeforeUnmount(() => {
    if (fpFrom) fpFrom.destroy();
    if (fpTo) fpTo.destroy();
});

function filter() {
    form.get('/reports/ledger');
}

function reset() {
    form.reset(); // reset all fields
    router.get('/reports/ledger'); // no params sent
}

// PDF params computed for the download link
const pdfParams = computed(() => {
    const p = new URLSearchParams();
    if (form.account_id)  p.set('account_id', String(form.account_id));
    if (form.from_date)   p.set('from_date',  form.from_date);
    if (form.to_date)     p.set('to_date',    form.to_date);
    return p.toString();
});

// ✅ Show PDF button only when at least one filter is applied
const hasFilter = computed(() => {
    return !!form.account_id || !!form.from_date || !!form.to_date;
});

// function formatBalance(amount) {
//     const num = Number(amount) || 0

//     const formatted = num.toLocaleString(undefined, {
//         minimumFractionDigits: 2,
//         maximumFractionDigits: 2
//     })

//     return num >= 0 ? `${formatted} Dr` : `${Math.abs(num).toLocaleString(undefined, { minimumFractionDigits: 2 })} Cr`
// }

const formatAccountBalance = (balance, accountType = null) => {
    const num = Number(balance) || 0;
    const abs = Math.abs(num);

    const formatted = new Intl.NumberFormat('en-US', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    }).format(abs);

    if (num === 0) return '-';

    const sign = num < 0 ? '-' : '';
    const suffix = accountType === 'Asset' || accountType === 'Expense'
        ? (num >= 0 ? ' (Dr)' : ' (Cr)')
        : (num >= 0 ? ' (Cr)' : ' (Dr)');

    return sign + formatted + suffix;
};

const formatCurrency = (amount, accountType = null, showDrCr = true) => {
    if (amount === null || amount === undefined) return '0.00';

    // Use bn-BD for Bengali number formatting, or en-US for English numbers
    const formattedAmount = new Intl.NumberFormat('en-US', {
        style: 'currency',
        currency: 'BDT',
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
        currencyDisplay: 'symbol', // 'symbol', 'code', or 'name'
    }).format(Math.abs(amount));

    if (!showDrCr) return formattedAmount;

    if (amount === 0) return formattedAmount;

    // Dr/Cr in English or Bengali
    const debitText = '(Dr)';
    const creditText = '(Cr)';
    // OR for Bengali: const debitText = 'ডেবিট'; const creditText = 'ক্রেডিট';

    if (accountType) {
        if (['Asset', 'Expense'].includes(accountType)) {
            return amount > 0 ? `${formattedAmount} ${debitText}` : `${formattedAmount} ${creditText}`;
        } else if (['Liability', 'Equity', 'Income'].includes(accountType)) {
            return amount > 0 ? `${formattedAmount} ${creditText}` : `${formattedAmount} ${debitText}`;
        }
    }

    return amount > 0 ? `${formattedAmount} ${debitText}` : `${formattedAmount} ${creditText}`;
};

const formatAccountType = (amount, accountType = null, showDrCr = true) => {
    // null / undefined / 0 হলে কিছুই দেখাবে না
    if (!amount || Number(amount) === 0) return '';

    const formattedAmount = new Intl.NumberFormat('en-US', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    }).format(Math.abs(amount));

    if (!showDrCr) return formattedAmount;

    const debitText = '(Dr)';
    const creditText = '(Cr)';

    if (accountType) {
        if (['Asset', 'Expense'].includes(accountType)) {
            return amount > 0 ? `${formattedAmount} ${debitText}` : `${formattedAmount} ${creditText}`;
        } else if (['Liability', 'Equity', 'Income'].includes(accountType)) {
            return amount > 0 ? `${formattedAmount} ${creditText}` : `${formattedAmount} ${debitText}`;
        }
    }

    return amount > 0 ? `${formattedAmount} ${debitText}` : `${formattedAmount} ${creditText}`;
};

function buildTree(list) {
    const map = {};
    const roots = [];

    // First pass
    list.forEach((item) => {
        map[item.id] = {
            id: Number(item.id),
            label: item.account_name,
            account_type: item.account_type,
            parent_id: item.parent_id ? Number(item.parent_id) : null,
            children: [],
        };
    });

    // Second pass (attach children)
    list.forEach((item) => {
        const id = Number(item.id);
        const parentId = item.parent_id ? Number(item.parent_id) : null;

        if (parentId && map[parentId]) {
            map[parentId].children.push(map[id]);
        } else {
            roots.push(map[id]);
        }
    });

    // 🔥 Remove empty children property
    function clean(nodes) {
        nodes.forEach((node) => {
            if (node.children.length === 0) {
                delete node.children; // ← only here delete
            } else {
                clean(node.children);
            }
        });
    }

    clean(roots);

    return roots;
}

const treeOptions = computed(() => {
    if (!props.accounts) return [];
    return buildTree(props.accounts);
});

// const transactionTypeCycleLabel = (cycle) => {
//   if (cycle === 'sale') return 'Sale'
//   if (cycle === 'purchase') return 'Purchase'
//   if (cycle === 'payment') return 'Payment'
//   if (cycle === 'receipt') return 'Receipt'
//   return '-'
// }

const getBalanceClass = (balance) => {
    if (balance > 0) return 'text-green-600';
    if (balance < 0) return 'text-red-600';
    return 'text-gray-600';
};

const getTypeClass = (type) => {
    const classes = {
        sale: 'bg-blue-100 text-blue-800',
        purchase: 'bg-purple-100 text-purple-800',
        payment: 'bg-red-100 text-red-800',
        receipt: 'bg-green-100 text-green-800',
    };
    return classes[type] || 'bg-gray-100 text-gray-800';
};

const transactionTypeLabel = (type) => {
    const labels = {
        sale: 'Sale',
        purchase: 'Purchase',
        payment: 'Payment',
        receipt: 'Receipt',
    };
    return labels[type] || type;
};

// Group ledger rows by month (e.g. "March 2026", "June 2026")
// Backend already returns ledger sorted ASC by (transaction_date, id) and running
// balance is computed in that order — so groups MUST stay ASC, otherwise the
// running balance column looks shuffled (Feb balance shown before Jan).
const groupedLedger = computed(() => {
    const groups: Record<string, { key: string; label: string; rows: (LedgerTransaction & { sl: number })[] }> = {};

    // props.ledger is already ASC from backend; iterate in order so SL is continuous
    let sl = 0;
    const sorted = [...props.ledger].sort((a, b) => {
        const d = dayjs(a.date).valueOf() - dayjs(b.date).valueOf();
        if (d !== 0) return d;
        return String(a.voucher_no).localeCompare(String(b.voucher_no));
    });

    sorted.forEach((transaction) => {
        const key = dayjs(transaction.date).format('YYYY-MM'); // sort key
        const label = dayjs(transaction.date).format('MMMM YYYY'); // "March 2026"

        if (!groups[key]) {
            groups[key] = { key, label, rows: [] };
        }
        sl += 1;
        groups[key].rows.push({ ...transaction, sl });
    });

    // Chronological (ASC) — matches running-balance calculation order
    return Object.values(groups).sort((a, b) => a.key.localeCompare(b.key));
});
</script>

<template>
    <Head title="Ledger Report" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <TabMenu class="mt-2 ml-1" />
        <div class="flex h-full flex-1 flex-col gap-4 overflow-x-auto rounded-xl p-4">
            <!-- 🔍 FILTER PANEL -->
            <div class="mb-4 rounded-lg bg-gray-200 shadow">
                <div class="p-4">
                    <!-- Title -->
                    <div class="mb-3 flex items-center justify-between">
                        <h6 class="flex items-center font-semibold text-gray-900"><i class="bi bi-funnel me-1 mr-1"></i> Filter Ledger</h6>
                    </div>
                    <form @submit.prevent="filter" class="space-y-6">
                        <div class="grid grid-cols-1 items-end gap-3 md:grid-cols-12">
                            <!-- Account -->
                            <div class="md:col-span-4">
                                <label class="mb-1 block text-xs font-semibold text-gray-700">Account</label>
                                <Treeselect
                                    v-model="form.account_id"
                                    :options="treeOptions"
                                    :multiple="false"
                                    :disable-branch-nodes="true"
                                    :searchable="true"
                                    :clearable="true"
                                    :append-to-body="true"
                                    :max-height="300"
                                    :z-index="9999"
                                    placeholder="Select Account"
                                    class="journal-treeselect text-gray-900"
                                />
                            </div>
                            <!-- From Date -->
                            <div class="md:col-span-3">
                                <label class="mb-1 block text-xs font-semibold text-gray-700">From Date</label>
                                <input
                                    ref="fromDateRef"
                                    type="text"
                                    class="w-full rounded-md border border-indigo-200 bg-white px-3 py-2 text-sm text-gray-900 focus:border-indigo-500 focus:ring-1 focus:ring-indigo-50"
                                    placeholder="Select from date"
                                />
                            </div>
                            <!-- To Date -->
                            <div class="md:col-span-3">
                                <label class="mb-1 block text-xs font-semibold text-gray-700">To Date</label>
                                <input
                                    ref="toDateRef"
                                    type="text"
                                    class="w-full rounded-md border border-indigo-200 bg-white px-3 py-2 text-sm text-gray-900 focus:border-indigo-500 focus:ring-1 focus:ring-indigo-50"
                                    placeholder="Select to date"
                                />
                            </div>
                            <!-- Buttons -->
                            <div class="flex gap-2 md:col-span-2">
                                <button
                                    type="submit"
                                    class="flex items-center justify-center rounded rounded-lg bg-blue-900 px-3 px-4 py-2 text-xs text-white hover:bg-blue-500"
                                >
                                    <i class="bi bi-search mr-1"></i> Apply
                                </button>
                                <button
                                    type="button"
                                    @click="reset"
                                    class="text-white-700 flex items-center justify-center rounded-lg border border-gray-300 bg-red-700 px-4 py-2 hover:bg-red-400"
                                >
                                    Reset
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Summary Cards -->
            <div v-if="ledger.length > 0" class="grid grid-cols-1 gap-4 border-b bg-gray-50 p-6 md:grid-cols-4">
                <div class="rounded-lg bg-white p-4 shadow-sm">
                    <p class="text-sm text-gray-600">Total Debit</p>
                    <p class="text-2xl font-bold text-red-600">
                        {{ formatCurrency(summary.total_debit, null, false) }}
                    </p>
                </div>
                <div class="rounded-lg bg-white p-4 shadow-sm">
                    <p class="text-sm text-gray-600">Total Credit</p>
                    <p class="text-2xl font-bold text-green-600">
                        {{ formatCurrency(summary.total_credit, null, false) }}
                    </p>
                </div>

                <div class="rounded-lg bg-white p-4 shadow-sm">
                    <p class="text-sm text-gray-600">Transactions</p>
                    <p class="text-2xl font-bold text-blue-600">{{ summary.total_transactions }}</p>
                </div>
            </div>
            <!-- Ledger Table -->
            <div class="overflow-x-auto rounded-xl border border-gray-200 bg-white shadow-sm">
                <!-- PDF Download (shows only when filters are applied) -->
                <div v-if="hasFilter && ledger.length > 0" class="flex items-center justify-between border-b bg-gray-50 px-4 py-2">
                    <span class="text-xs text-gray-500">
                        Account: <strong>{{ account.account_name }}</strong>
                        <span v-if="form.from_date"> · From: {{ form.from_date }}</span>
                        <span v-if="form.to_date"> · To: {{ form.to_date }}</span>
                    </span>
                    <a :href="`/reports/ledger/pdf?${pdfParams}`" target="_blank"
                        class="inline-flex items-center gap-1.5 rounded-lg bg-slate-800 px-3 py-1.5 text-xs font-semibold text-white hover:bg-slate-700"
                    >
                        <FileDown class="h-4 w-4" /> Download PDF
                    </a>
                </div>
                <table class="min-w-full table-fixed border-collapse text-left text-sm">
                    <thead class="text-bold sticky top-0 bg-blue-900 text-gray-100">
                        <tr>
                            <th class="w-12 border px-4 py-2">SL</th>
                            <th class="w-20 border px-4 py-2">Dates</th>
                            <th class="w-20 border px-4 py-2">Voucher No</th>
                            <th class="w-20 border px-4 py-2">Account Type</th>
                            <th class="w-48 border px-4 py-2">Description</th>
                            <th class="w-24 border px-4 py-2 text-right">Debit</th>
                            <th class="w-24 border px-4 py-2 text-right">Credit</th>
                            <th class="w-24 border px-4 py-2 text-right">Balance</th>
                        </tr>
                    </thead>

                    <tbody>
                        <!-- Opening -->
                        <tr>
                            <td colspan="6" class="border px-4 py-3 text-red-900"><strong>Opening Balance</strong></td>
                            <td class="border px-4 py-3 text-end text-gray-900">
                                <strong>{{ formatCurrency(opening_balance, account.account_type) }}</strong>
                            </td>
                        </tr>

                        <!-- Transactions -->
                        <!-- <tr v-for="transaction in ledger" :key="transaction.voucher_no + transaction.date">
                            <td class="px-4 py-3 border text-gray-900">{{ dayjs(transaction.date).format('DD MMM YYYY') }}</td>
                            <td class="px-4 py-3 border text-gray-900">{{ transaction.voucher_no }}</td>
                            <td class="px-4 py-3 border text-gray-900">
                                <span :class="getTypeClass(transaction.type)" class="px-2 py-1 rounded text-xs font-medium">
                                {{ transactionTypeLabel(transaction.type) }}
                                </span>
                            </td>
                            <td class="px-4 py-3 border text-gray-900">{{ transaction.description || '-' }}</td>
                            <td class="px-4 py-3 border text-gray-900 text-end">{{ transaction.debit > 0 ? transaction.debit : '-' }}</td>
                            <td class="px-4 py-3 border text-gray-900 text-end">{{ transaction.credit > 0 ? transaction.credit : '-' }}</td>
                            <td class="px-4 py-3 border text-gray-900 text-end" :class="getBalanceClass(transaction.balance)">{{ formatAccountType(transaction.balance, account.account_type) }}</td>
                        </tr> -->

                        <!-- Transactions grouped by month -->
                        <template v-for="group in groupedLedger" :key="group.key">
                            <!-- Month header -->
                            <tr class="bg-indigo-50">
                                <td colspan="7" class="border px-4 py-2 font-bold text-indigo-900">
                                    {{ group.label }}
                                    <span class="text-xs font-normal text-blue-500 ml-1"> ({{ group.rows.length }} entries)</span>
                                </td>
                            </tr>

                            <tr v-for="transaction in group.rows" :key="transaction.voucher_no + transaction.date + transaction.sl">
                                <td class="border px-4 py-3 text-center text-gray-600">{{ transaction.sl }}</td>
                                <td class="border px-4 py-3 text-gray-900">{{ dayjs(transaction.date).format('DD MMM YYYY') }}</td>
                                <td class="border px-4 py-3 text-gray-900 font-medium">{{ transaction.voucher_no }}</td>
                                <td class="border px-4 py-3 text-gray-900">
                                    <span :class="getTypeClass(transaction.type)" class="rounded px-2 py-1 text-xs font-medium">
                                        {{ transactionTypeLabel(transaction.type) }}
                                    </span>
                                </td>
                                <td class="border px-4 py-3 text-gray-900">{{ transaction.description || '-' }}</td>
                                <td class="border px-4 py-3 text-end text-gray-900">{{ transaction.debit > 0 ? transaction.debit : '-' }}</td>
                                <td class="border px-4 py-3 text-end text-gray-900">{{ transaction.credit > 0 ? transaction.credit : '-' }}</td>
                                <td class="border px-4 py-3 text-end font-medium"
                                    :class="transaction.balance < 0 ? 'text-red-600' : 'text-gray-900'">
                                    {{ formatAccountBalance(transaction.balance, account.account_type) }}
                                </td>
                            </tr>
                        </template>

                        <!-- Closing -->
                        <tr>
                            <td colspan="6" class="border px-4 py-3 text-red-900"><strong>Closing Balance</strong></td>
                            <td class="border px-4 py-3 text-end font-bold text-red-600">
                                {{ formatCurrency(closing_balance, account.account_type) }}
                            </td>
                        </tr>
                        <!-- No Data -->
                        <tr v-if="ledger.length === 0">
                            <td colspan="8" class="border px-4 py-3 text-center font-bold text-red-900"><strong>No data found</strong></td>
                        </tr>
                    </tbody>
                    <tfoot class="border" v-if="ledger.length > 0">
                        <tr>
                            <td colspan="5" class="px-6 py-3 text-right font-bold text-gray-900">Totals:</td>
                            <td class="px-6 py-3 text-right font-bold text-red-600">{{ formatCurrency(summary.total_debit, null, false) }} (Dr)</td>
                            <td class="px-6 py-3 text-right font-bold text-green-600">
                                {{ formatCurrency(summary.total_credit, null, false) }} (Cr)
                            </td>
                            <td class="px-6 py-3 text-right font-bold"></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </AppLayout>
</template>
