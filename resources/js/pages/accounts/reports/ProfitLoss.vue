<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { profit_loss } from '@/routes';
// import axios from 'axios';
import { type BreadcrumbItem } from '@/types';
import { ref, onMounted, onBeforeUnmount } from 'vue'
import { Head, useForm, router} from '@inertiajs/vue3';
import flatpickr from 'flatpickr'


import TabMenu from '@/pages/accounts/reports/Components/TabMenu.vue'

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Profit & Loss Report',
        href: profit_loss().url,
    },
];

const props = defineProps({
    incomeAccounts: {
        type: Array,
        default: () => []
    },
    expenseAccounts: {
        type: Array,
        default: () => []
    },
    totals: {
        type: Object,
        default: () => ({
            total_income: 0,
            total_expense: 0,
            net_profit_loss: 0
        })
    },
    fromDate: {
        type: String,
        default: null
    },
    toDate: {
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
})

const exporting = ref(false)

// Initialize form
const form = useForm({
    from_date: props.filters?.from_date || null,
    to_date: props.filters?.to_date || null,
})

// Refs for flatpickr
const fromDateRef = ref(null)
const toDateRef = ref(null)
let fpFrom = null
let fpTo = null

onMounted(() => {
  // From Date Picker
  if (fromDateRef.value) {
    fpFrom = flatpickr(fromDateRef.value, {
      dateFormat: 'd-m-Y',
      defaultDate: form.from_date || null,
      maxDate: 'today',
      onChange: (_, dateStr) => {
        form.from_date = dateStr
        if (fpTo && dateStr) {
          fpTo.set('minDate', dateStr)
        }
      }
    })
  }

  // To Date Picker
  if (toDateRef.value) {
    fpTo = flatpickr(toDateRef.value, {
      dateFormat: 'd-m-Y',
      defaultDate: form.to_date || null,
      maxDate: 'today',
      minDate: form.from_date || null,
      onChange: (_, dateStr) => {
        form.to_date = dateStr
      }
    })
  }
})

onBeforeUnmount(() => {
  if (fpFrom) fpFrom.destroy()
  if (fpTo) fpTo.destroy()
})

function filter() {
  form.get('/reports/profit-loss', {
    preserveState: true,
    preserveScroll: true,
    onError: (errors) => {
      console.error('Filter error:', errors)
    }
  })
}

function reset() {
  form.from_date = null
  form.to_date = null

  if (fpFrom) fpFrom.clear()
  if (fpTo) fpTo.clear()

  router.get('/reports/profit-loss', {}, {
    preserveState: true,
    preserveScroll: true
  })
}

// async function exportReport() {
//   exporting.value = true
//   try {
//     const response = await axios.post('/reports/profit-loss/export', {
//       from_date: form.from_date,
//       to_date: form.to_date
//     }, {
//       responseType: 'blob'
//     })

//     const url = window.URL.createObjectURL(new Blob([response.data]))
//     const link = document.createElement('a')
//     link.href = url
//     link.setAttribute('download', `profit_loss_${new Date().toISOString().split('T')[0]}.pdf`)
//     document.body.appendChild(link)
//     link.click()
//     link.remove()
//     window.URL.revokeObjectURL(url)

//   } catch (error) {
//     console.error('Export error:', error)
//     alert('Failed to export report')
//   } finally {
//     exporting.value = false
//   }
// }

const formatCurrency = (amount, accountType = null, showDrCr = true) => {
  if (amount === null || amount === undefined) return '০.০০'

  const formattedAmount = new Intl.NumberFormat('en-US', {
    style: 'currency',
    currency: 'BDT',
    minimumFractionDigits: 2,
    maximumFractionDigits: 2,
    currencyDisplay: 'symbol'
  }).format(Math.abs(amount))

  if (!showDrCr) return formattedAmount
  if (amount === 0) return formattedAmount

  const debitText = 'Dr'
  const creditText = 'Cr'

  if (accountType) {
    if (accountType === 'Income') {
      return amount > 0 ? `${formattedAmount} ${creditText}` : `${formattedAmount} ${debitText}`
    } else if (accountType === 'Expense') {
      return amount > 0 ? `${formattedAmount} ${debitText}` : `${formattedAmount} ${creditText}`
    }
  }

  return amount > 0 ? `${formattedAmount} ${creditText}` : `${formattedAmount} ${debitText}`
}

const formatDisplayDate = (dateString) => {
  if (!dateString) return ''
  if (dateString.match(/^\d{4}-\d{2}-\d{2}$/)) {
    const [year, month, day] = dateString.split('-')
    return `${day}-${month}-${year}`
  }
  return dateString
}

</script>

<template>
    <Head title="Profit & Loss Statement" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <TabMenu  class="mt-2 ml-1"/>
        <div class="flex h-full flex-1 flex-col gap-4 overflow-x-auto rounded-xl p-4">
            <!-- 🔍 FILTER PANEL -->
            <div class="bg-gray-200 shadow rounded-lg mb-4">
                <div class="p-4">
                    <!-- Title -->
                    <div class="flex justify-between items-center mb-3">
                        <h6 class="text-gray-900 font-semibold flex items-center">
                            <i class="bi bi-funnel me-1 mr-1"></i> Filter
                        </h6>
                    </div>
                    <form @submit.prevent="filter" class="space-y-6">
                        <div class="grid grid-cols-1 md:grid-cols-12 gap-3 items-end">
                            <!-- From Date -->
                            <div class="md:col-span-4">
                                <label class="block text-xs font-semibold text-gray-700 mb-1">From Date</label>
                                <input
                                ref="fromDateRef"
                                type="text"
                                class="w-full rounded-md border border-indigo-200 bg-white px-3 py-2
                                    text-sm text-gray-900 focus:border-indigo-500 focus:ring-1 focus:ring-indigo-50"
                                placeholder="DD-MM-YYYY"
                                >
                            </div>
                            <!-- To Date -->
                            <div class="md:col-span-4">
                                <label class="block text-xs font-semibold text-gray-700 mb-1">To Date</label>
                                <input
                                    ref="toDateRef"
                                    type="text"
                                    class="w-full rounded-md border border-indigo-200 bg-white px-3 py-2
                                    text-sm text-gray-900 focus:border-indigo-500 focus:ring-1 focus:ring-indigo-50"
                                    placeholder="DD-MM-YYYY"
                                />
                            </div>
                            <!-- Buttons -->
                            <div class="md:col-span-4 flex gap-2">
                                <button
                                    type="submit"
                                    :disabled="form.processing"
                                    class="flex items-center justify-center text-white text-md  rounded rounded-lg bg-blue-900 px-4 py-2 hover:bg-blue-500"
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
            <div class="overflow-x-auto rounded-xl border border-gray-200 bg-white shadow-sm">
                 <!-- Report Display -->
                <div v-if="incomeAccounts.length > 0 || expenseAccounts.length > 0" class="bg-white rounded-lg shadow-md overflow-hidden">
                    <!-- Report Header -->
                    <div class="p-6 border-b bg-gradient-to-r from-blue-50 to-indigo-50">
                        <div class="text-center">
                        <h2 class="text-2xl font-bold text-gray-800">Profit & Loss Statement</h2>
                        <p class="text-gray-600 mt-2">
                            For the period <strong>{{ formatDisplayDate(fromDate) }}</strong> to <strong>  {{ formatDisplayDate(toDate) }}</strong>
                        </p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 p-6">
                        <!-- Income Section -->
                        <div class="border rounded-lg overflow-hidden">
                            <div class="bg-green-50 px-6 py-3 border-b">
                                <h3 class="text-lg font-semibold text-green-800">Income / Revenue</h3>
                            </div>

                            <div class="divide-y">
                                <div v-for="account in incomeAccounts" :key="account.account_id"
                                    class="px-6 py-3 hover:bg-gray-50 transition flex justify-between items-center">
                                <div class="flex-1">
                                    <div class="flex items-center">
                                    <span class="font-medium text-gray-800">{{ account.account_name }}</span>
                                    <span class="ml-2 text-xs text-gray-500">({{ account.account_code }})</span>
                                    </div>
                                    <!-- <div class="text-xs text-gray-500 mt-1">
                                    {{ account.percentage.toFixed(2) }}% of total income
                                    </div> -->
                                </div>
                                <div class="text-right">
                                    <div class="text-lg font-semibold text-green-600">
                                    {{ formatCurrency(account.balance, account.account_type) }}
                                    </div>
                                </div>
                                </div>

                                <div class="bg-green-50 px-6 py-4 flex justify-between items-center font-bold">
                                <span class="text-lg text-gray-900">Total Income</span>
                                <span class="text-xl text-green-700">{{ formatCurrency(totals.total_income, null, false) }} Cr</span>
                                </div>
                            </div>
                        </div>

                        <!-- Expense Section -->
                        <div class="border rounded-lg overflow-hidden">
                        <div class="bg-red-50 px-6 py-3 border-b">
                            <h3 class="text-lg font-semibold text-red-800">Expenses</h3>
                        </div>

                        <div class="divide-y">
                            <div v-for="account in expenseAccounts" :key="account.account_id"
                                class="px-6 py-3 hover:bg-gray-50 transition flex justify-between items-center">
                            <div class="flex-1">
                                <div class="flex items-center">
                                <span class="font-medium text-gray-800">{{ account.account_name }}</span>
                                <span class="ml-2 text-xs text-gray-500">({{ account.account_code }})</span>
                                </div>
                                <!-- <div class="text-xs text-gray-500 mt-1">
                                {{ account.percentage.toFixed(2) }}% of total expense
                                </div> -->
                            </div>
                            <div class="text-right">
                                <div class="text-lg font-semibold text-red-600">
                                {{ formatCurrency(account.balance, account.account_type) }}
                                </div>
                            </div>
                            </div>

                            <div class="bg-red-50 px-6 py-4 flex justify-between items-center font-bold">
                            <span class="text-lg text-gray-900">Total Expenses</span>
                            <span class="text-xl text-red-700">{{ formatCurrency(totals.total_expense, null, false) }} Dr</span>
                            </div>
                        </div>
                        </div>
                    </div>

                    <!-- Summary Section -->
                    <div class="border-t bg-gray-50 p-6">
                        <div class="max-w-md mx-auto">
                        <div class="space-y-3">
                            <div class="flex justify-between items-center pb-2 border-b">
                            <span class="font-semibold text-gray-700">Total Income</span>
                            <span class="text-green-600 font-bold">{{ formatCurrency(totals.total_income, null, false) }} Cr</span>
                            </div>
                            <div class="flex justify-between items-center pb-2 border-b">
                            <span class="font-semibold text-gray-700">Total Expenses</span>
                            <span class="text-red-600 font-bold">{{ formatCurrency(totals.total_expense, null, false) }} Dr</span>
                            </div>
                            <div class="flex justify-between items-center pt-2">
                            <span class="text-xl font-bold text-gray-800">Net Profit / (Loss)</span>
                            <span :class="totals.net_profit_loss >= 0 ? 'text-green-600' : 'text-red-600'" class="text-2xl font-bold">
                                {{ formatCurrency(Math.abs(totals.net_profit_loss), null, false) }}
                                <span class="text-sm">
                                    {{ totals.net_profit_loss >= 0 ? 'Profit' : 'Loss' }}
                                </span>
                            </span>
                            </div>
                        </div>
                        </div>
                    </div>

                    <!-- Financial Ratios -->
                    <!-- <div class="border-t bg-white p-6">
                        <h4 class="text-md font-semibold text-gray-800 mb-4">Financial Ratios</h4>
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div class="bg-blue-50 rounded-lg p-4 text-center">
                            <p class="text-sm text-gray-600">Gross Profit Margin</p>
                            <p class="text-2xl font-bold text-blue-700">
                            {{ totals.total_income > 0 ? ((totals.total_income - totals.total_expense) / totals.total_income * 100).toFixed(2) : '0.00' }}%
                            </p>
                        </div>
                        <div class="bg-purple-50 rounded-lg p-4 text-center">
                            <p class="text-sm text-gray-600">Expense Ratio</p>
                            <p class="text-2xl font-bold text-purple-700">
                            {{ totals.total_income > 0 ? (totals.total_expense / totals.total_income * 100).toFixed(2) : '0.00' }}%
                            </p>
                        </div>
                        <div class="bg-orange-50 rounded-lg p-4 text-center">
                            <p class="text-sm text-gray-600">Net Profit Margin</p>
                            <p class="text-2xl font-bold text-orange-700">
                            {{ totals.total_income > 0
                            ? (totals.net_profit_loss / totals.total_income * 100).toFixed(2)
                            : '0.00' }}%
                            </p>
                        </div>
                        </div>
                    </div> -->
                </div>

                <!-- No Data Message -->
                <div v-else-if="!form.processing && !error" class="bg-white rounded-lg shadow-md p-12 text-center">
                    <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                    </svg>
                    <h3 class="mt-2 text-sm font-medium text-red-900">No data found</h3>
                    <p class="mt-1 text-sm text-gray-500">No income or expense transactions found for the selected period.</p>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
