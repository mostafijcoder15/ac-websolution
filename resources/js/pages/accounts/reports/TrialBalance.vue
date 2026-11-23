<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { trail_balance } from '@/routes';
// import axios from 'axios';
import { type BreadcrumbItem } from '@/types';
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { Head, useForm, router} from '@inertiajs/vue3';
import flatpickr from 'flatpickr'


import TabMenu from '@/pages/accounts/reports/Components/TabMenu.vue'

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Trial Balance Report',
        href: trail_balance().url,
    },
];

const props = defineProps({
     trialBalance: {
        type: Array,
        default: () => []
    },
    totals: {
        type: Object,
        default: () => ({
            total_debit: 0,
            total_credit: 0,
            total_accounts: 0,
            difference: 0
        })
    },
    asAtDate: {
        type: String,
        default: null
    },
    accountTypes: {
        type: Array,
        default: () => []
    },
    filters: {
        type: Object,
        default: () => ({})
    },
    error: {
        type: String,
        default: null
    }
});

const form = useForm({
    as_at_date: props.filters?.as_at_date || null,
    account_type: props.filters?.account_type || '',
})


 // Refs for flatpickr
const asAtDateRef = ref(null)
let fpAsAtDate = null


onMounted(() => {
  if (asAtDateRef.value) {
    fpAsAtDate = flatpickr(asAtDateRef.value, {
      dateFormat: 'd-m-Y',
      defaultDate: form.as_at_date || null,
      maxDate: 'today',
      onChange: (_, dateStr) => {
        form.as_at_date = dateStr
      }
    })
  }
})

onBeforeUnmount(() => {
  if (fpAsAtDate) fpAsAtDate.destroy()
})

function filter() {
    form.get('/reports/trial-balance')
}

// PDF params for download
const pdfParams = computed(() => {
    const p = new URLSearchParams()
    if (form.as_at_date)   p.set('as_at_date', form.as_at_date)
    if (form.account_type) p.set('account_type', form.account_type)
    return p.toString()
})

function reset() {

    form.reset()
    router.get('/reports/trial-balance')
}



const formatCurrency = (amount, accountType = null, showDrCr = true) => {
    if (amount === null || amount === undefined) return '0.00';

    // Use bn-BD for Bengali number formatting, or en-US for English numbers
    const formattedAmount = new Intl.NumberFormat('en-US', {
        style: 'currency',
        currency: 'BDT',
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
        currencyDisplay: 'symbol' // 'symbol', 'code', or 'name'
    }).format(Math.abs(amount));

    if (!showDrCr) return formattedAmount;

    if (amount === 0) return formattedAmount;

    // Dr/Cr in English or Bengali
    const debitText = 'Dr';
    const creditText = 'Cr';
    // OR for Bengali: const debitText = 'ডেবিট'; const creditText = 'ক্রেডিট';

    if (accountType) {
        if (['Asset', 'Expense'].includes(accountType)) {
            return amount > 0 ? `${formattedAmount} ${debitText}` : `${formattedAmount} ${creditText}`;
        }
        else if (['Liability', 'Equity', 'Income'].includes(accountType)) {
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
        maximumFractionDigits: 2
    }).format(Math.abs(amount));

    if (!showDrCr) return formattedAmount;

    const debitText = '(Dr)';
    const creditText = '(Cr)';

    if (accountType) {
        if (['Asset', 'Expense'].includes(accountType)) {
            return amount > 0
                ? `${formattedAmount} ${debitText}`
                : `${formattedAmount} ${creditText}`;
        }
        else if (['Liability', 'Equity', 'Income'].includes(accountType)) {
            return amount > 0
                ? `${formattedAmount} ${creditText}`
                : `${formattedAmount} ${debitText}`;
        }
    }

    return amount > 0
        ? `${formattedAmount} ${debitText}`
        : `${formattedAmount} ${creditText}`;
};

const formatAmount = (amount) => {
    if (!amount || Number(amount) === 0) return '';

    return new Intl.NumberFormat('en-US', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2
    }).format(Math.abs(amount));
};


const getBalanceClass = (balance) => {
    if (balance > 0) return 'text-green-600'
    if (balance < 0) return 'text-red-600'
    return 'text-gray-600'
}

const getAccountTypeLabel = (type) => {
    const labels = {
        Asset: 'Assets',
        Liability: 'Liabilities',
        Equity: 'Equity',
        Income: 'Income',
        Expense: 'Expenses'
    }
    return labels[type] || type
}

const getTypeBadgeClass = (type) => {
    const classes = {
        Asset: 'bg-blue-100 text-blue-800',
        Liability: 'bg-yellow-100 text-yellow-800',
        Equity: 'bg-purple-100 text-purple-800',
        Income: 'bg-green-100 text-green-800',
        Expense: 'bg-red-100 text-red-800'
    }
    return classes[type] || 'bg-gray-100 text-gray-800'
}

const calculateTotalOpeningBalance = () => {
    return props.trialBalance.reduce((sum, account) => sum + account.opening_balance, 0)
}

const calculateTotalBalance = () => {
    return props.trialBalance.reduce((sum, account) => sum + account.balance, 0)
}

</script>

<template>
    <Head title="Trial Balance Report" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <TabMenu  class="mt-2 ml-1"/>
        <div class="flex h-full flex-1 flex-col gap-4 overflow-x-auto rounded-xl p-4">
            <!-- 🔍 FILTER PANEL -->
            <div class="bg-gray-200 shadow rounded-lg mb-4">
                <div class="p-4">
                    <!-- Title -->
                    <div class="flex justify-between items-center mb-3">
                        <h6 class="text-gray-900 font-semibold flex items-center">
                            <i class="bi bi-funnel me-1 mr-1"></i> Filter Trial Balance
                        </h6>
                    </div>
                    <form @submit.prevent="filter" class="space-y-6">
                        <div class="grid grid-cols-1 md:grid-cols-12 gap-3 items-end">
                            <!-- Account -->
                            <div class="md:col-span-4">
                                <label class="block text-xs font-semibold text-gray-700 mb-1">Account Type</label>
                                <select
                                    v-model="form.account_type"
                                    class="w-full bg-color border border-indigo-200 placeholder-gray-400 text-gray-900 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm py-2 px-3"
                                    >
                                    <option value="">All Account Types</option>
                                    <option
                                        v-for="type in accountTypes"
                                        :key="type"
                                        :value="type"
                                    >
                                        {{ getAccountTypeLabel(type) }}
                                    </option>
                                </select>

                            </div>
                            <!-- From Date -->
                            <div class="md:col-span-3">
                                <label class="block text-xs font-semibold text-gray-700 mb-1">As At Date</label>
                                <input
                                ref="asAtDateRef"
                                type="text"
                                class="w-full rounded-md border border-indigo-200 bg-white px-3 py-2
                                    text-sm text-gray-900 focus:border-indigo-500 focus:ring-1 focus:ring-indigo-50"
                                placeholder="DD-MM-YYYY"
                                >
                            </div>
                            <!-- To Date -->
                            <!-- <div class="md:col-span-3">
                                <label class="block text-xs font-semibold text-gray-700 mb-1">To Date</label>
                                <input
                                    ref="toDateRef"
                                    type="text"
                                    class="w-full rounded-md border border-indigo-200 bg-white px-3 py-2
                                    text-sm text-gray-900 focus:border-indigo-500 focus:ring-1 focus:ring-indigo-50"
                                    placeholder="Select to date"
                                />
                            </div> -->
                            <!-- Buttons -->
                            <div class="md:col-span-3 flex gap-2">
                                <button
                                    type="submit"
                                    :disabled="form.processing"
                                    class="flex items-center justify-center text-white text-md px-3 py-2 rounded rounded-lg bg-blue-900 px-4 py-2 hover:bg-blue-500"
                                >
                                    <i class="bi bi-search mr-1"></i> Generate
                                </button>
                                <button
                                    type="button"
                                    @click="reset"
                                    class="flex items-center justify-center text-md rounded-lg border border-gray-300 px-4 py-2 text-white-700 bg-red-700 hover:bg-red-400"
                                >
                                    Reset
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Summary Cards -->

            <!-- Summary Cards -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 p-6 bg-gray-50 border-b">

                <div class="bg-white rounded-lg p-4 shadow-sm">
                    <p class="text-sm text-gray-600">Total Debit</p>
                    <p class="text-2xl font-bold text-red-600">
                        {{ formatCurrency(totals.total_debit, null, false) }}
                    </p>
                </div>
                <div class="bg-white rounded-lg p-4 shadow-sm">
                <p class="text-sm text-gray-600">Total Credit</p>
                <p class="text-2xl font-bold text-green-600">
                    {{ formatCurrency(totals.total_credit, null, false) }}
                </p>
                </div>
                <div class="bg-white rounded-lg p-4 shadow-sm">
                <p class="text-sm text-gray-600">Difference</p>
                <p :class="totals.difference === 0 ? 'text-green-600' : 'text-red-600'" class="text-2xl font-bold">
                    {{ formatCurrency(totals.difference, null, false) }}
                    <span v-if="totals.difference !== 0" class="text-sm">
                    ({{ totals.difference > 0 ? 'Dr' : 'Cr' }})
                    </span>
                </p>
                <p v-if="totals.difference === 0" class="text-xs text-green-600 mt-1">
                    ✓ In Balance
                </p>
                <p v-else class="text-xs text-red-600 mt-1">
                    ✗ Out of Balance
                </p>
                </div>
            </div>

            <!-- Ledger Table -->
            <div class="overflow-x-auto rounded-xl border border-gray-200 bg-white shadow-sm">
                <!-- PDF Toolbar -->
                <div class="flex items-center justify-between border-b bg-gray-50 px-4 py-2">
                    <span class="text-xs text-gray-500">
                        {{ trialBalance.length }} accounts
                        <template v-if="form.as_at_date"> · As at: {{ form.as_at_date }}</template>
                        <template v-if="form.account_type"> · Type: {{ form.account_type }}</template>
                    </span>
                    <a :href="`/reports/trial-balance/pdf?${pdfParams}`"
                       target="_blank"
                       class="inline-flex items-center gap-1.5 px-4 py-2 rounded-md bg-slate-800 text-white text-xs font-semibold hover:bg-slate-700 transition">
                        📄 Download PDF
                    </a>
                </div>
                <table class="min-w-full border-collapse text-left text-sm table-fixed">
                    <thead class="sticky top-0 bg-blue-900 text-gray-100 text-bold">
                        <tr>
                            <!-- <th class="px-4 py-2 border w-15"> Code </th> -->
                            <th class="px-4 py-2 border w-25">Account Name</th>
                            <!-- <th class="px-4 py-2 border w-5"> Type</th> -->
                            <th class="px-4 py-2 border w-15">Opening Balance</th>
                            <th class="px-4 py-2 border w-15 text-end">Debit</th>
                            <th class="px-4 py-2 border w-15 text-end">Credit</th>
                            <th class="px-4 py-2 border w-15 text-end">Balance</th>
                        </tr>
                    </thead>

                    <tbody class="bg-white divide-y divide-gray-200">
                        <tr v-for="(account, index) in trialBalance" :key="index" class="hover:bg-gray-50">
                            <!-- <td class="px-6 py-4 border text-sm font-mono text-gray-900">
                                {{ account.account_code }}
                            </td> -->
                            <!-- <td class="px-6 py-4 text-sm text-gray-900" :class="{ 'pl-8': account.level > 1 }">
                                <span v-for="i in account.level - 1" :key="i" class="inline-block w-4">→</span>
                                {{ account.account_name }}
                            </td> -->
                            <td class="px-6 py-4 border text-sm text-gray-900">
                                {{ account.account_name }}
                            </td>
                            <!-- <td class="px-6 py-4 border">
                                <span :class="getTypeBadgeClass(account.account_type)" class="px-2 py-1 rounded text-xs font-medium">
                                {{ getAccountTypeLabel(account.account_type) }}
                                </span>
                            </td> -->
                            <td class="px-6 py-4 border text-sm text-right text-gray-600">
                                <!-- {{ formatCurrency(account.opening_balance, account.account_type) }} -->
                                  {{ formatAmount(account.opening_balance) }}
                            </td>
                            <td class="px-6 py-4 border text-sm text-right text-red-600">
                                {{ account.debit > 0 ? formatAmount(account.debit, null, false)  : '-' }}
                            </td>
                            <td class="px-6 py-4 border text-sm text-right text-green-600">
                                {{ account.credit > 0 ? formatAmount(account.credit, null, false) : '-' }}
                            </td>
                            <td class="px-6 py-4 border text-sm text-right font-medium" :class="getBalanceClass(account.balance)">
                                {{ formatAccountType(account.balance, account.account_type) }}
                            </td>
                        </tr>
                    </tbody>
                    <tfoot class="bg-gray-50">
                        <tr class="font-bold">
                        <td colspan="1" class="px-6 py-3 border text-right text-gray-900">Totals:</td>
                        <td class="px-6 py-3 border text-right text-gray-900">{{ formatCurrency(calculateTotalOpeningBalance(), null, false) }}</td>
                        <td class="px-6 py-3 border text-right text-red-600">{{ formatCurrency(totals.total_debit, null, false) }} </td>
                        <td class="px-6 py-3 border text-right text-green-600">{{ formatCurrency(totals.total_credit, null, false) }} </td>
                        <td class="px-6 py-3 border text-right font-bold"
                            :class="totals.difference !== 0 ? 'text-red-600' : 'text-green-600'">
                            {{ formatCurrency(totals.difference, null, false) }}
                            <span v-if="totals.difference !== 0" class="text-xs">({{ totals.difference > 0 ? 'Dr' : 'Cr' }})</span>
                            <span v-else class="text-xs text-gray-500">—</span>
                        </td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </AppLayout>
</template>
