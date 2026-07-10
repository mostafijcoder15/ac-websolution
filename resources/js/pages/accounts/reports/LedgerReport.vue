<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { ledger_report } from '@/routes';
// import axios from 'axios';
import { type BreadcrumbItem } from '@/types';
import { ref, onMounted, onBeforeUnmount, computed } from 'vue'
import { Head, useForm, router} from '@inertiajs/vue3';
import flatpickr from 'flatpickr'
import Treeselect from '@zanmato/vue3-treeselect'
import dayjs from 'dayjs'

import TabMenu from '@/pages/accounts/reports/Components/TabMenu.vue'

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Ledger Report',
        href: ledger_report().url,
    },
];



interface Account {
    id: number
    account_name: string
    account_type: string
    parent_id?: number | null
}

interface LedgerTransaction {
    voucher_no: string
    date: string
    type: string
    description?: string
    debit: number
    credit: number
    balance: number
}

interface Summary {
    total_debit: number | string
    total_credit: number | string
    total_transactions: number
    net_change: number | string
}

interface Filters {
    account_id?: number | string | null
    from_date?: string | null
    to_date?: string | null
}

// ── Props ─────────────────────────────────────────────────────────────────────

const props = defineProps<{
    accounts: Account[]
    account: Account | null
    ledger: LedgerTransaction[]
    opening_balance: number | string   // ✅ Laravel returns "500000.00" (string)
    closing_balance: number | string   // ✅ same
    summary: Summary
    filters: Filters
}>()


const form = useForm({
    account_id: props.filters.account_id ?? props.account.id,
    from_date: props.filters.from_date ?? null,
    to_date: props.filters.to_date ?? null,
})

// Refs for flatpickr
const fromDateRef = ref<HTMLInputElement | null>(null)
const toDateRef = ref<HTMLInputElement | null>(null)
let fpFrom: flatpickr.Instance | null = null
let fpTo: flatpickr.Instance | null = null

onMounted(() => {

  // From Date
  fpFrom = flatpickr(fromDateRef.value!, {
    dateFormat: 'd-m-Y',
    defaultDate: form.from_date || null, // ✅ NO auto today
    maxDate: 'today',
    onChange: (_, dateStr) => {
      form.from_date = dateStr

      if (fpTo) {
        fpTo.set('minDate', dateStr)
      }
    }
  })

  // To Date
  fpTo = flatpickr(toDateRef.value!, {
    dateFormat: 'd-m-Y',
    defaultDate: form.to_date || null, // ✅ NO auto today
    maxDate: 'today',
    minDate: form.from_date || null,
    onChange: (_, dateStr) => {
      form.to_date = dateStr
    }
  })
})

onBeforeUnmount(() => {
  if (fpFrom) fpFrom.destroy()
  if (fpTo) fpTo.destroy()
})

function filter() {
    form.get('/reports/ledger')
}

function reset() {
    form.reset() // reset all fields
    router.get('/reports/ledger') // no params sent
}

// function formatBalance(amount) {
//     const num = Number(amount) || 0

//     const formatted = num.toLocaleString(undefined, {
//         minimumFractionDigits: 2,
//         maximumFractionDigits: 2
//     })

//     return num >= 0 ? `${formatted} Dr` : `${Math.abs(num).toLocaleString(undefined, { minimumFractionDigits: 2 })} Cr`
// }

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
    const debitText = '(Dr)';
    const creditText = '(Cr)';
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

function buildTree(list) {
    const map = {}
    const roots = []

    // First pass
    list.forEach(item => {
        map[item.id] = {
            id: Number(item.id),
            label: item.account_name,
            account_type: item.account_type,
            parent_id: item.parent_id ? Number(item.parent_id) : null,
            children: []
        }
    })

    // Second pass (attach children)
    list.forEach(item => {
        const id = Number(item.id)
        const parentId = item.parent_id ? Number(item.parent_id) : null

        if (parentId && map[parentId]) {
            map[parentId].children.push(map[id])
        } else {
            roots.push(map[id])
        }
    })

    // 🔥 Remove empty children property
    function clean(nodes) {
        nodes.forEach(node => {
            if (node.children.length === 0) {
                delete node.children   // ← only here delete
            } else {
                clean(node.children)
            }
        })
    }

    clean(roots)

    return roots
}

const treeOptions = computed(() => {
    if (!props.accounts) return []
    return buildTree(props.accounts)
})

// const transactionTypeCycleLabel = (cycle) => {
//   if (cycle === 'sale') return 'Sale'
//   if (cycle === 'purchase') return 'Purchase'
//   if (cycle === 'payment') return 'Payment'
//   if (cycle === 'receipt') return 'Receipt'
//   return '-'
// }

const getBalanceClass = (balance) => {
    if (balance > 0) return 'text-green-600'
    if (balance < 0) return 'text-red-600'
    return 'text-gray-600'
}

const getTypeClass = (type) => {
    const classes = {
        sale: 'bg-blue-100 text-blue-800',
        purchase: 'bg-purple-100 text-purple-800',
        payment: 'bg-red-100 text-red-800',
        receipt: 'bg-green-100 text-green-800'
    }
    return classes[type] || 'bg-gray-100 text-gray-800'
}

const transactionTypeLabel = (type) => {
    const labels = {
        sale: 'Sale',
        purchase: 'Purchase',
        payment: 'Payment',
        receipt: 'Receipt'
    }
    return labels[type] || type
}

// Group ledger rows by month (e.g. "March 2026", "June 2026")
const groupedLedger = computed(() => {
    const groups: Record<string, { key: string; label: string; rows: LedgerTransaction[] }> = {}

    props.ledger.forEach((transaction) => {
        const key = dayjs(transaction.date).format('YYYY-MM')      // sort key
        const label = dayjs(transaction.date).format('MMMM YYYY')   // "March 2026"

        if (!groups[key]) {
            groups[key] = { key, label, rows: [] }
        }
        groups[key].rows.push(transaction)
    })

    // Chronological order — pass { desc: true } style if you want newest month first
    // return Object.values(groups).sort((a, b) => a.key.localeCompare(b.key))
    return Object.values(groups).sort((a, b) => b.key.localeCompare(a.key))
})

</script>

<template>
    <Head title="Ledger Report" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <TabMenu  class="mt-2 ml-1"/>
        <div class="flex h-full flex-1 flex-col gap-4 overflow-x-auto rounded-xl p-4">
            <!-- 🔍 FILTER PANEL -->
            <div class="bg-gray-200 shadow rounded-lg mb-4">
                <div class="p-4">
                    <!-- Title -->
                    <div class="flex justify-between items-center mb-3">
                        <h6 class="text-gray-900 font-semibold flex items-center">
                            <i class="bi bi-funnel me-1 mr-1"></i> Filter Ledger
                        </h6>
                    </div>
                    <form @submit.prevent="filter" class="space-y-6">
                        <div class="grid grid-cols-1 md:grid-cols-12 gap-3 items-end">
                            <!-- Account -->
                            <div class="md:col-span-4">
                                <label class="block text-xs font-semibold text-gray-700 mb-1">Account</label>
                                <Treeselect
                                    v-model="form.account_id"
                                    :options="treeOptions"
                                    :multiple="false"
                                    :disable-branch-nodes="true"
                                    :searchable="true"
                                    :clearable="true"
                                    placeholder="Select Account"
                                    class="text-gray-900"
                                />
                            </div>
                            <!-- From Date -->
                            <div class="md:col-span-3">
                                <label class="block text-xs font-semibold text-gray-700 mb-1">From Date</label>
                                <input
                                    ref="fromDateRef"
                                    type="text"
                                    class="w-full rounded-md border border-indigo-200 bg-white px-3 py-2
                                    text-sm text-gray-900 focus:border-indigo-500 focus:ring-1 focus:ring-indigo-50"
                                    placeholder="Select from date"
                                />
                            </div>
                            <!-- To Date -->
                            <div class="md:col-span-3">
                                <label class="block text-xs font-semibold text-gray-700 mb-1">To Date</label>
                                <input
                                    ref="toDateRef"
                                    type="text"
                                    class="w-full rounded-md border border-indigo-200 bg-white px-3 py-2
                                    text-sm text-gray-900 focus:border-indigo-500 focus:ring-1 focus:ring-indigo-50"
                                    placeholder="Select to date"
                                />
                            </div>
                            <!-- Buttons -->
                            <div class="md:col-span-2 flex gap-2">
                                <button
                                    type="submit"
                                    class="flex items-center justify-center text-white text-xs px-3 py-2 rounded rounded-lg bg-blue-900 px-4 py-2 hover:bg-blue-500"
                                >
                                    <i class="bi bi-search mr-1"></i> Apply
                                </button>
                                <button
                                    type="button"
                                    @click="reset"
                                    class="flex items-center justify-center rounded-lg border border-gray-300 px-4 py-2 text-white-700 bg-red-700 hover:bg-red-400"
                                >
                                    Reset
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Summary Cards -->
            <div v-if="ledger.length > 0" class="grid grid-cols-1 md:grid-cols-4 gap-4 p-6 bg-gray-50 border-b">
                <div class="bg-white rounded-lg p-4 shadow-sm">
                <p class="text-sm text-gray-600">Total Debit</p>
                <p class="text-2xl font-bold text-red-600">
                    {{ formatCurrency(summary.total_debit, null, false) }}
                </p>
                </div>
                <div class="bg-white rounded-lg p-4 shadow-sm">
                <p class="text-sm text-gray-600">Total Credit</p>
                <p class="text-2xl font-bold text-green-600">
                    {{ formatCurrency(summary.total_credit, null, false) }}
                </p>
                </div>

                <div class="bg-white rounded-lg p-4 shadow-sm">
                    <p class="text-sm text-gray-600">Transactions</p>
                    <p class="text-2xl font-bold text-blue-600">{{ summary.total_transactions }}</p>
                </div>
            </div>
            <!-- Ledger Table -->
            <div class="overflow-x-auto rounded-xl border border-gray-200 bg-white shadow-sm">
                <table class="min-w-full border-collapse text-left text-sm table-fixed">
                    <thead class="sticky top-0 bg-blue-900 text-gray-100 text-bold">
                        <tr>
                            <th class="px-4 py-2 border w-20">Dates </th>
                            <th class="px-4 py-2 border w-15">Voucher No</th>
                            <th class="px-4 py-2 border w-5">Account Type</th>
                            <th class="px-4 py-2 border w-29">Description</th>
                            <th class="px-4 py-2 border w-8 text-end">Debit</th>
                            <th class="px-4 py-2 border w-8 text-end">Credit</th>
                            <th class="px-4 py-2 border w-15 text-end">Balance</th>
                        </tr>
                    </thead>

                    <tbody>
                        <!-- Opening -->
                        <tr>
                            <td colspan="6" class="px-4 py-3 border text-red-900"><strong>Opening Balance</strong></td>
                            <td class="px-4 py-3 border text-gray-900 text-end"><strong>{{ formatCurrency(opening_balance, account.account_type) }}</strong></td>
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
                                <td colspan="7" class="px-4 py-2 border font-bold text-indigo-900">
                                    {{ group.label }}
                                </td>
                            </tr>

                            <tr v-for="transaction in group.rows" :key="transaction.voucher_no + transaction.date">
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
                            </tr>
                        </template>

                        <!-- Closing -->
                        <tr>
                            <td colspan="6" class="px-4 py-3 border text-red-900"><strong>Closing Balance</strong></td>
                            <td class="px-4 py-3 border text-red-600 text-end font-bold">
                                {{ formatCurrency(closing_balance, account.account_type) }}
                            </td>
                        </tr>
                        <!-- No Data -->
                        <tr v-if="ledger.length === 0">
                            <td colspan="7" class="px-4 py-3 border font-bold text-center text-red-900"><strong>No data found</strong></td>
                        </tr>
                    </tbody>
                    <tfoot class="border" v-if="ledger.length > 0">
                        <tr>
                            <td colspan="4" class="px-6 py-3 text-right font-bold text-gray-900">Totals:</td>
                            <td class="px-6 py-3 text-right font-bold text-red-600">
                                {{ formatCurrency(summary.total_debit, null, false) }} (Dr)
                            </td>
                            <td class="px-6 py-3 text-right font-bold text-green-600">
                                {{ formatCurrency(summary.total_credit, null, false) }} (Cr)
                            </td>
                            <td class="px-6 py-3 text-right font-bold">

                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </AppLayout>
</template>
