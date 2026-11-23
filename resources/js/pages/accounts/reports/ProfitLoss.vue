<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { profit_loss } from '@/routes';
// import axios from 'axios';
import { type BreadcrumbItem } from '@/types';
import { ref, computed, onMounted, onBeforeUnmount } from 'vue'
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
            net_profit_loss: 0,
            is_profit: false,
            charitable_fund_rate: 5,
            staff_bonus_rate: 5,
            //govt_tax_rate: 27,
            // govt_tax: 0,
            // profit_after_tax: 0,
            charitable_fund: 0,
            staff_profit_bonus: 0,
            total_appropriations: 0,
            total_deductions: 0,
            profit_after_appropriation: 0,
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

const toDisplayDate = (dateString) => {
  if (!dateString) return null
  if (String(dateString).match(/^\d{4}-\d{2}-\d{2}$/)) {
    const [year, month, day] = String(dateString).split('-')
    return `${day}-${month}-${year}`
  }
  return dateString
}

// Initialize form
const form = useForm({
    from_date: props.filters?.from_date || toDisplayDate(props.fromDate),
    to_date: props.filters?.to_date || toDisplayDate(props.toDate),
    charitable_fund_rate: props.filters?.charitable_fund_rate ?? 5,
    staff_bonus_rate: props.filters?.staff_bonus_rate ?? 5,
    //govt_tax_rate: props.filters?.govt_tax_rate ?? 27,
})

const pdfParams = computed(() => {
    const p = new URLSearchParams()
    if (form.from_date) p.set('from_date', form.from_date)
    if (form.to_date)   p.set('to_date',   form.to_date)
    if (form.charitable_fund_rate !== null && form.charitable_fund_rate !== '') {
        p.set('charitable_fund_rate', String(form.charitable_fund_rate))
    }
    if (form.staff_bonus_rate !== null && form.staff_bonus_rate !== '') {
        p.set('staff_bonus_rate', String(form.staff_bonus_rate))
    }
    // if (form.govt_tax_rate !== null && form.govt_tax_rate !== '') {
    //     p.set('govt_tax_rate', String(form.govt_tax_rate))
    // }
    return p.toString()
})

const hasDateFilter = computed(() => !!form.from_date && !!form.to_date)

const isProfit = computed(() => Number(props.totals?.net_profit_loss ?? 0) > 0)
const charitableRate = computed(() => props.totals?.charitable_fund_rate ?? 5)
const staffBonusRate = computed(() => props.totals?.staff_bonus_rate ?? 5)
// const govtTaxRate = computed(() => props.totals?.govt_tax_rate ?? 27)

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
    preserveState: false,
    preserveScroll: true,
    onError: (errors) => {
      console.error('Filter error:', errors)
    }
  })
}

function reset() {
  form.from_date = null
  form.to_date = null
  form.charitable_fund_rate = 5
  form.staff_bonus_rate = 5
  //form.govt_tax_rate = 27

  if (fpFrom) fpFrom.clear()
  if (fpTo) fpTo.clear()

  router.get('/reports/profit-loss', {}, {
    preserveState: false,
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
                    <form @submit.prevent="filter">
                        <div class="flex flex-wrap items-end gap-3">
                            <div class="min-w-[140px] flex-1">
                                <label class="block text-xs font-semibold text-gray-700 mb-1">From Date</label>
                                <input
                                    ref="fromDateRef"
                                    type="text"
                                    class="w-full rounded-md border border-indigo-200 bg-white px-3 py-2
                                        text-sm text-gray-900 focus:border-indigo-500 focus:ring-1 focus:ring-indigo-50"
                                    placeholder="DD-MM-YYYY"
                                >
                            </div>
                            <div class="min-w-[140px] flex-1">
                                <label class="block text-xs font-semibold text-gray-700 mb-1">To Date</label>
                                <input
                                    ref="toDateRef"
                                    type="text"
                                    class="w-full rounded-md border border-indigo-200 bg-white px-3 py-2
                                        text-sm text-gray-900 focus:border-indigo-500 focus:ring-1 focus:ring-indigo-50"
                                    placeholder="DD-MM-YYYY"
                                />
                            </div>
                            <div class="w-[110px] shrink-0">
                                <label class="block text-xs font-semibold text-gray-700 mb-1">Charitable %</label>
                                <input
                                    v-model.number="form.charitable_fund_rate"
                                    type="number"
                                    min="0"
                                    max="100"
                                    step="0.01"
                                    class="w-full rounded-md border border-indigo-200 bg-white px-3 py-2
                                        text-sm text-gray-900 focus:border-indigo-500 focus:ring-1 focus:ring-indigo-50"
                                />
                            </div>
                            <div class="w-[110px] shrink-0">
                                <label class="block text-xs font-semibold text-gray-700 mb-1">Staff Bonus %</label>
                                <input
                                    v-model.number="form.staff_bonus_rate"
                                    type="number"
                                    min="0"
                                    max="100"
                                    step="0.01"
                                    class="w-full rounded-md border border-indigo-200 bg-white px-3 py-2
                                        text-sm text-gray-900 focus:border-indigo-500 focus:ring-1 focus:ring-indigo-50"
                                />
                            </div>
                            <!-- <div class="w-[110px] shrink-0">
                                <label class="block text-xs font-semibold text-gray-700 mb-1">Gov Tax %</label>
                                <input
                                    v-model.number="form.govt_tax_rate"
                                    type="number"
                                    min="0"
                                    max="100"
                                    step="0.01"
                                    class="w-full rounded-md border border-indigo-200 bg-white px-3 py-2
                                        text-sm text-gray-900 focus:border-indigo-500 focus:ring-1 focus:ring-indigo-50"
                                />
                            </div> -->
                            <div class="flex gap-2 shrink-0">
                                <button
                                    type="submit"
                                    :disabled="form.processing"
                                    class="flex items-center justify-center text-white text-md rounded-lg bg-blue-900 px-4 py-2 hover:bg-blue-500"
                                >
                                    <i class="bi bi-search mr-1"></i> Generate
                                </button>
                                <button
                                    type="button"
                                    @click="reset"
                                    class="flex items-center justify-center text-md rounded-lg border border-gray-300 px-4 py-2 text-white bg-red-700 hover:bg-red-400"
                                >
                                    Reset
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
            <div class="flex justify-end -mt-2 mb-2">
                <a
                    :href="`/reports/profit-loss/pdf?${pdfParams}`"
                    target="_blank"
                    class="inline-flex items-center justify-center text-white text-sm font-semibold rounded-lg bg-slate-800 px-4 py-2 hover:bg-slate-600"
                >
                    📄 Download PDF
                </a>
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
                    <div class="border-t bg-slate-50 p-6">
                        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-4 mb-6">
                            <div class="rounded-xl border border-emerald-100 bg-white px-5 py-4">
                                <p class="text-xs font-medium uppercase tracking-wide text-emerald-600">Total Income</p>
                                <p class="mt-1 text-xl font-bold text-emerald-700">{{ formatCurrency(totals.total_income, null, false) }}</p>
                            </div>
                            <div class="rounded-xl border border-rose-100 bg-white px-5 py-4">
                                <p class="text-xs font-medium uppercase tracking-wide text-rose-600">Total Expenses</p>
                                <p class="mt-1 text-xl font-bold text-rose-700">{{ formatCurrency(totals.total_expense, null, false) }}</p>
                            </div>
                            <div class="rounded-xl border bg-white px-5 py-4" :class="totals.net_profit_loss >= 0 ? 'border-indigo-100' : 'border-rose-100'">
                                <p class="text-xs font-medium uppercase tracking-wide" :class="totals.net_profit_loss >= 0 ? 'text-indigo-600' : 'text-rose-600'">Net Profit / (Loss)</p>
                                <p class="mt-1 text-xl font-bold" :class="totals.net_profit_loss >= 0 ? 'text-indigo-700' : 'text-rose-700'">
                                    {{ formatCurrency(Math.abs(totals.net_profit_loss), null, false) }}
                                    <span class="text-sm font-semibold">{{ totals.net_profit_loss >= 0 ? 'Profit' : 'Loss' }}</span>
                                </p>
                            </div>
                            <!-- <div class="rounded-xl border border-orange-100 bg-white px-5 py-4">
                                <p class="text-xs font-medium uppercase tracking-wide text-orange-700">Gov Tax Cut</p>
                                <p class="mt-1 text-xl font-bold text-orange-800">{{ formatCurrency(totals.govt_tax || 0, null, false) }}</p>
                            </div> -->
                            <div class="rounded-xl border border-amber-100 bg-white px-5 py-4">
                                <p class="text-xs font-medium uppercase tracking-wide text-amber-700">Total Fund Allocated</p>
                                <p class="mt-1 text-xl font-bold text-amber-800">{{ formatCurrency(totals.total_appropriations || 0, null, false) }}</p>
                            </div>
                        </div>

                        <div v-if="isProfit" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                            <div class="mb-4">
                                <h4 class="text-base font-semibold text-slate-900">Profit Appropriations</h4>
                                <p class="text-xs text-slate-500 mt-0.5">Charitable fund and staff bonus are cut from net profit first. Government tax is then calculated on the remaining profit.</p>
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div class="rounded-xl bg-gradient-to-br from-violet-50 to-white border border-violet-100 p-4">
                                    <div class="flex items-center justify-between mb-3">
                                        <span class="text-sm font-medium text-slate-700">Charitable Fund Contribution</span>
                                        <span class="rounded-full bg-violet-100 px-2 py-0.5 text-xs font-semibold text-violet-700">{{ charitableRate }}%</span>
                                    </div>
                                    <p class="text-2xl font-bold text-violet-800">{{ formatCurrency(totals.charitable_fund, null, false) }}</p>
                                    <p class="text-xs text-slate-500 mt-1">of net profit allocated to charitable fund</p>
                                </div>
                                <div class="rounded-xl bg-gradient-to-br from-sky-50 to-white border border-sky-100 p-4">
                                    <div class="flex items-center justify-between mb-3">
                                        <span class="text-sm font-medium text-slate-700">Staff Profit Bonus</span>
                                        <span class="rounded-full bg-sky-100 px-2 py-0.5 text-xs font-semibold text-sky-700">{{ staffBonusRate }}%</span>
                                    </div>
                                    <p class="text-2xl font-bold text-sky-800">{{ formatCurrency(totals.staff_profit_bonus, null, false) }}</p>
                                    <p class="text-xs text-slate-500 mt-1">of net profit allocated as staff bonus</p>
                                </div>
                            </div>

                            <div class="mt-4 flex flex-wrap items-center justify-between gap-2 rounded-xl bg-amber-50 border border-amber-200 px-5 py-4">
                                <div>
                                    <p class="text-sm font-semibold text-amber-900">Total Fund Allocated</p>
                                    <p class="text-xs text-amber-700 mt-0.5">Charitable Fund + Staff Profit Bonus</p>
                                </div>
                                <span class="text-2xl font-bold text-amber-800">{{ formatCurrency(totals.total_appropriations, null, false) }}</span>
                            </div>

                            <div class="mt-3 flex flex-wrap items-center justify-between gap-2 rounded-xl bg-slate-100 border border-slate-200 px-5 py-4">
                                <span class="text-sm font-medium text-slate-700">Profit after appropriation</span>
                                <span class="text-xl font-bold text-slate-900">{{ formatCurrency(totals.profit_after_appropriation, null, false) }}</span>
                            </div>

                            <!-- <div class="mt-3 rounded-xl bg-gradient-to-br from-orange-50 to-white border border-orange-100 p-4">
                                <div class="flex items-center justify-between mb-3">
                                    <span class="text-sm font-medium text-slate-700">Government Tax Cut</span>
                                    <span class="rounded-full bg-orange-100 px-2 py-0.5 text-xs font-semibold text-orange-700">{{ govtTaxRate }}%</span>
                                </div>
                                <p class="text-2xl font-bold text-orange-800">{{ formatCurrency(totals.govt_tax, null, false) }}</p>
                                <p class="text-xs text-slate-500 mt-1">calculated on profit after charitable fund and staff bonus</p>
                            </div> -->

                            <!-- <div class="mt-3 flex flex-wrap items-center justify-between gap-2 rounded-xl bg-slate-900 px-5 py-4">
                                <span class="text-sm font-medium text-slate-200">Profit after tax</span>
                                <span class="text-xl font-bold text-white">{{ formatCurrency(totals.profit_after_tax, null, false) }}</span>
                            </div> -->
                        </div>
                        <!-- <p v-else class="text-center text-xs text-slate-500">
                            Government tax, charitable fund and staff profit bonus are not allocated when the period is a loss or break-even.
                        </p> -->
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
