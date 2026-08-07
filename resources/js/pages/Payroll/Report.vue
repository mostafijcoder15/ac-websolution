<!-- resources/js/Pages/Payroll/Report.vue -->
<script setup lang="ts">
import { ref, computed, watch } from 'vue'
import { Head, Link, router } from '@inertiajs/vue3'
import AppLayout from '@/layouts/AppLayout.vue'
import { type BreadcrumbItem } from '@/types'

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Payroll', href: route('payroll.index') },
    { title: 'Report', href: route('payroll-report.report') },
]

const props = defineProps({
    filters:        Object,
    yearSummary:    Array,
    months:         Object,
    employeeSummary:Object,
    employeeTax:    Object,
    employeePf:     Object,
    details:        Object,
    departments:    Array,
    availableYears: Array,
})

// ─── Filter State ─────────────────────────────────────────────────
const activeTab      = ref<'monthly' | 'employee' | 'tax' | 'pf' | 'detail'>('monthly')
const filterYear     = ref(props.filters?.year ?? '')
const filterMonth    = ref(props.filters?.month ?? '')
const filterDept     = ref(props.filters?.department_id ?? '')
const filterStatus   = ref(props.filters?.payment_status ?? '')
const filterSearch   = ref(props.filters?.search ?? '')

// was: const months = [ ... ]
const monthList = [
  { value: 1, label: 'January' }, { value: 2, label: 'February' },
  { value: 3, label: 'March' }, { value: 4, label: 'April' },
  { value: 5, label: 'May' }, { value: 6, label: 'June' },
  { value: 7, label: 'July' }, { value: 8, label: 'August' },
  { value: 9, label: 'September' }, { value: 10, label: 'October' },
  { value: 11, label: 'November' }, { value: 12, label: 'December' },
]

function monthLabel(val) {
  return monthList.find(m => m.value == val)?.label ?? val
}

// ─── Detail Tab: Group by Month (newest month first) ──────────────
// short label যেমন "Jun-26" — group header এ দেখানো হবে
const monthShortList = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec']

function monthYearShortLabel(month, year) {
    const m = monthShortList[(month ?? 1) - 1] ?? month
    const y = String(year ?? '').slice(-2)
    return `${m}-${y}`
}

// details.data আগে থেকেই controller এ orderByDesc(year) → orderByDesc(month) করে সাজানো,
// তাই এখানে শুধু consecutive row গুলো month অনুযায়ী group করলেই top month প্রথমে আসবে।
const groupedDetails = computed(() => {
    const groups: Array<{ key: string; month: number; year: number; rows: any[] }> = []
    let currentKey: string | null = null

    ;(props.details.data ?? []).forEach((d: any) => {
        const month = d.payroll_month?.month
        const year  = d.payroll_month?.year
        const key   = `${year}-${month}`

        if (key !== currentKey) {
            groups.push({ key, month, year, rows: [] })
            currentKey = key
        }
        groups[groups.length - 1].rows.push(d)
    })

    return groups
})

// ─── Apply Filter ─────────────────────────────────────────────────
function applyFilter() {
    router.get(route('payroll-report.report'), {
        year:           filterYear.value   || undefined,
        month:          filterMonth.value  || undefined,
        department_id:  filterDept.value   || undefined,
        payment_status: filterStatus.value || undefined,
        search:         filterSearch.value || undefined,
    }, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
        onError: (errors) => {
            console.error('Filter request failed:', errors)
        },
    })
}

// ─── Active filters for PDF download ────────────────────────────
const activeFilters = computed(() => ({
    year:           filterYear.value   || undefined,
    month:          filterMonth.value  || undefined,
    department_id:  filterDept.value   || undefined,
    payment_status: filterStatus.value || undefined,
    search:         filterSearch.value || undefined,
}))

function resetFilter() {
    filterYear.value   = ''
    filterMonth.value  = ''
    filterDept.value   = ''
    filterStatus.value = ''
    filterSearch.value = ''
    applyFilter()
}

// Search debounce
let searchTimer: ReturnType<typeof setTimeout> | null = null
watch(filterSearch, () => {
    if (searchTimer) clearTimeout(searchTimer)
    searchTimer = setTimeout(applyFilter, 400)
})

watch(() => props.filters, (f) => {
    filterYear.value   = f?.year ?? ''
    filterMonth.value  = f?.month ?? ''
    filterDept.value   = f?.department_id ?? ''
    filterStatus.value = f?.payment_status ?? ''
    filterSearch.value = f?.search ?? ''
}, { deep: true })

// ─── Summary Totals ───────────────────────────────────────────────
const grandTotal = computed(() => ({
    gross:      props.yearSummary.reduce((s, y) => s + parseFloat(y.total_gross || 0), 0),
    net:        props.yearSummary.reduce((s, y) => s + parseFloat(y.total_net   || 0), 0),
    pf:         props.yearSummary.reduce((s, y) => s + parseFloat(y.total_pf    || 0), 0),
    // ✅ yearSummary query তে total_income_tax না থাকলে এটা সবসময় 0 দেখাবে —
    // controller এর yearSummary aggregate query তে SUM(income_tax) as total_income_tax যোগ করতে হবে
    incomeTax:  props.yearSummary.reduce((s, y) => s + parseFloat(y.total_income_tax || 0), 0),
}))

// ─── Helpers ──────────────────────────────────────────────────────
function formatAmount(val) {
    return Number(val || 0).toLocaleString('en-BD', { minimumFractionDigits: 2 })
}

function statusClass(status) {
    return {
        'draft':      'bg-gray-100 text-gray-600',
        'approved':   'bg-blue-100 text-blue-700',
        'disbursed':  'bg-green-100 text-green-700',
        'processing': 'bg-yellow-100 text-yellow-700',
    }[status] ?? 'bg-gray-100 text-gray-500'
}

function payStatusClass(status) {
    return {
        'paid':    'bg-green-100 text-green-700',
        'unpaid':  'bg-red-100 text-red-600',
        'partial': 'bg-yellow-100 text-yellow-700',
        'hold':    'bg-orange-100 text-orange-600',
    }[status] ?? 'bg-gray-100 text-gray-500'
}
</script>

<template>
    <Head title="Payroll Report"/>
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-4 overflow-x-auto rounded-xl p-4">
            <!-- Header -->
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-2xl font-bold text-gray-800">Payroll Report</h1>
                    <p class="text-sm text-gray-500">Salary disbursement & summary</p>
                </div>
                <Link :href="route('payroll.index')"
                      class="px-4 py-2 bg-red-600 text-white text-sm rounded-lg hover:bg-blue-900 transition">
                    ← Back
                </Link>
            </div>

            <!-- ── Summary Cards ───────────────────────────────── -->
            <div class="grid grid-cols-1 sm:grid-cols-4 gap-4">
                <div class="bg-white rounded-xl border shadow-sm p-4">
                    <p class="text-xs text-gray-500 mb-1">Total Gross Paid</p>
                    <p class="text-2xl font-bold text-gray-800">৳ {{ formatAmount(grandTotal.gross) }}</p>
                </div>
                <div class="bg-white rounded-xl border shadow-sm p-4">
                    <p class="text-xs text-gray-500 mb-1">Total Net Paid</p>
                    <p class="text-2xl font-bold text-green-700">৳ {{ formatAmount(grandTotal.net) }}</p>
                </div>
                <div class="bg-white rounded-xl border shadow-sm p-4">
                    <p class="text-xs text-gray-500 mb-1">Total PF Collected</p>
                    <p class="text-2xl font-bold text-indigo-700">৳ {{ formatAmount(grandTotal.pf) }}</p>
                </div>
                <!-- ✅ নতুন Summary Card -->
                <div class="bg-white rounded-xl border shadow-sm p-4">
                    <p class="text-xs text-gray-500 mb-1">Total Income Tax</p>
                    <p class="text-2xl font-bold text-orange-600">৳ {{ formatAmount(grandTotal.incomeTax) }}</p>
                </div>
            </div>

            <!-- ── Filters ─────────────────────────────────────── -->
            <div class="bg-gray-200 shadow rounded-lg mb-2">
                <div class="p-4">
                    <div class="flex justify-between items-center mb-3">
                        <h6 class="text-gray-900 font-semibold flex items-center">
                            <i class="bi bi-funnel mr-1"></i> Filter
                        </h6>
                    </div>
                    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">

                        <!-- Year -->
                        <select v-model="filterYear" @change="applyFilter"
                                class="w-full bg-color border border-indigo-200 placeholder-gray-400 text-gray-900 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm py-2 px-3">
                            <option value="">All Years</option>
                            <option v-for="y in availableYears" :key="y" :value="y">{{ y }}</option>
                        </select>

                        <!-- Month -->
                        <select v-model="filterMonth" @change="applyFilter"
                        class="w-full bg-color border border-indigo-200 placeholder-gray-400 text-gray-900 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm py-2 px-3">
                            <option value="">All Months</option>
                            <option v-for="m in monthList" :key="m.value" :value="m.value">{{ m.label }}</option>
                        </select>

                        <!-- Department -->
                        <select v-model="filterDept" @change="applyFilter"
                                class="w-full bg-color border border-indigo-200 placeholder-gray-400 text-gray-900 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm py-2 px-3">
                            <option value="">All Departments</option>
                            <option v-for="d in departments" :key="d.id" :value="d.id">{{ d.name }}</option>
                        </select>

                        <!-- Payment Status -->
                        <select v-model="filterStatus" @change="applyFilter"
                                class="w-full bg-color border border-indigo-200 placeholder-gray-400 text-gray-900 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm py-2 px-3">
                            <option value="">All Status</option>
                            <option value="paid">Paid</option>
                            <option value="unpaid">Unpaid</option>
                            <option value="partial">Partial</option>
                            <option value="hold">Hold</option>
                        </select>

                        <!-- Search -->
                        <input v-model="filterSearch"
                            type="text" placeholder="Search employee..."
                            class="w-full rounded-md border border-indigo-200 bg-white px-3 py-2
                                text-sm text-gray-900 focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500"/>

                        <!-- Reset -->
                        <button @click="resetFilter"
                                class="bg-red-700 text-white px-4 py-2 rounded-lg hover:bg-red-500">
                            ✕ Reset
                        </button>

                    </div>
                </div>
            </div>

            <!-- ── Tabs ────────────────────────────────────────── -->
            <div class="flex gap-1 bg-gray-100 rounded-lg p-1 w-fit">
                <button @click="activeTab = 'monthly'"
                        class="px-4 py-1.5 text-sm rounded-md transition font-medium"
                        :class="activeTab === 'monthly'
                            ? 'bg-white text-blue-900 shadow'
                            : 'text-gray-500 hover:text-gray-700'">
                    Monthly Summary
                </button>
                <button @click="activeTab = 'employee'"
                        class="px-4 py-1.5 text-sm rounded-md transition font-medium"
                        :class="activeTab === 'employee'
                        ? 'bg-white text-blue-900 shadow'
                        : 'text-gray-500 hover:text-gray-700'">
                    Employee Wise Total
                </button>
                <button @click="activeTab = 'tax'"
                        class="px-4 py-1.5 text-sm rounded-md transition font-medium"
                        :class="activeTab === 'tax'
                            ? 'bg-white text-blue-900 shadow'
                            : 'text-gray-500 hover:text-gray-700'">
                    Employee wise Tax Report
                </button>
                <button @click="activeTab = 'pf'"
                        class="px-4 py-1.5 text-sm rounded-md transition font-medium"
                        :class="activeTab === 'pf'
                            ? 'bg-white text-blue-900 shadow'
                            : 'text-gray-500 hover:text-gray-700'">
                    Employee wise PF Report
                </button>
                <button @click="activeTab = 'detail'"
                        class="px-4 py-1.5 text-sm rounded-md transition font-medium"
                        :class="activeTab === 'detail'
                            ? 'bg-white text-blue-900 shadow'
                            : 'text-gray-500 hover:text-gray-700'">
                    Employee Detail
                </button>
            </div>

            <!-- ── Monthly Summary Tab ─────────────────────────── -->
            <div v-if="activeTab === 'monthly'" class="bg-white rounded-xl border shadow-sm overflow-hidden">
                <!-- ✅ horizontal scroll wrapper — কলাম বেড়ে গেলে টেবিল ভাঙবে না -->
                <div class="overflow-x-auto">
                <table class="w-full text-sm min-w-[1050px]">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500">Month</th>
                            <th class="px-4 py-3 text-center text-xs font-semibold text-gray-500">Employees</th>
                            <th class="px-4 py-3 text-right text-xs font-semibold text-gray-500">Gross</th>
                            <th class="px-4 py-3 text-right text-xs font-semibold text-red-500">Deduction</th>
                            <th class="px-4 py-3 text-right text-xs font-semibold text-indigo-500">PF (Emp)</th>
                            <!-- ✅ নতুন কলাম -->
                            <th class="px-4 py-3 text-right text-xs font-semibold text-orange-600">Income Tax</th>
                            <th class="px-4 py-3 text-right text-xs font-semibold text-green-600">Net Pay</th>
                            <th class="px-4 py-3 text-center text-xs font-semibold text-gray-500">Paid</th>
                            <th class="px-4 py-3 text-center text-xs font-semibold text-gray-500">Unpaid</th>
                            <th class="px-4 py-3 text-center text-xs font-semibold text-gray-500">Status</th>
                            <th class="px-4 py-3 text-center text-xs font-semibold text-gray-500">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="pm in months.data" :key="pm.id"
                            class="border-t hover:bg-gray-50 transition">
                            <td class="px-4 py-3 font-medium text-gray-800">
                                {{ monthLabel(pm.month) }} {{ pm.year }}
                            </td>
                            <td class="px-4 py-3 text-center text-gray-600">
                                {{ pm.payroll_details_count }}
                            </td>
                            <td class="px-4 py-3 text-right text-gray-700">
                                ৳ {{ formatAmount(pm.total_gross) }}
                            </td>
                            <td class="px-4 py-3 text-right text-red-500">
                                ৳ {{ formatAmount(pm.total_deduction) }}
                            </td>
                            <td class="px-4 py-3 text-right text-indigo-600">
                                ৳ {{ formatAmount(pm.total_pf_employee) }}
                            </td>
                            <!-- ✅ Income Tax cell — controller থেকে pm.total_income_tax আসতে হবে -->
                            <td class="px-4 py-3 text-right text-orange-600">
                                ৳ {{ formatAmount(pm.total_income_tax) }}
                            </td>
                            <td class="px-4 py-3 text-right font-semibold text-green-700">
                                ৳ {{ formatAmount(pm.total_net) }}
                            </td>
                            <td class="px-4 py-3 text-center">
                                <span class="text-green-600 font-medium">{{ pm.paid_count }}</span>
                            </td>
                            <td class="px-4 py-3 text-center">
                                <span class="text-red-500 font-medium">{{ pm.unpaid_count }}</span>
                            </td>
                            <td class="px-4 py-3 text-center">
                                <span class="text-xs px-2.5 py-1 rounded-full font-medium capitalize"
                                      :class="statusClass(pm.status)">
                                    {{ pm.status }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-center">
                                <Link :href="route('payroll.show', pm.id)"
                                      class="text-xs px-3 py-1 bg-indigo-50 text-indigo-600
                                             rounded hover:bg-indigo-100">
                                    View
                                </Link>
                            </td>
                        </tr>
                        <tr v-if="months.data?.length === 0">
                            <td colspan="11" class="px-4 py-8 text-center text-gray-400">
                                No payroll records found
                            </td>
                        </tr>
                    </tbody>

                    <!-- Footer Total -->
                    <tfoot v-if="months.data?.length > 0" class="bg-indigo-50 border-t-2 border-indigo-200">
                        <tr>
                            <td class="px-4 py-3 font-semibold text-gray-700" colspan="2">
                                Page Total
                            </td>
                            <td class="px-4 py-3 text-right font-semibold text-gray-700">
                                ৳ {{ formatAmount(months.data.reduce((s, m) => s + parseFloat(m.total_gross || 0), 0)) }}
                            </td>
                            <td class="px-4 py-3 text-right font-semibold text-red-600">
                                ৳ {{ formatAmount(months.data.reduce((s, m) => s + parseFloat(m.total_deduction || 0), 0)) }}
                            </td>
                            <td class="px-4 py-3 text-right font-semibold text-indigo-600">
                                ৳ {{ formatAmount(months.data.reduce((s, m) => s + parseFloat(m.total_pf_employee || 0), 0)) }}
                            </td>
                            <!-- ✅ Income Tax footer total -->
                            <td class="px-4 py-3 text-right font-semibold text-orange-600">
                                ৳ {{ formatAmount(months.data.reduce((s, m) => s + parseFloat(m.total_income_tax || 0), 0)) }}
                            </td>
                            <td class="px-4 py-3 text-right font-semibold text-green-700">
                                ৳ {{ formatAmount(months.data.reduce((s, m) => s + parseFloat(m.total_net || 0), 0)) }}
                            </td>
                            <td colspan="4"></td>
                        </tr>
                    </tfoot>
                </table>
                </div>

                <!-- Pagination -->
                <div v-if="months.last_page > 1" class="flex justify-center gap-1 p-4 border-t">
                    <Link v-for="link in months.links" :key="link.label"
                          :href="link.url ?? '#'"
                          class="px-3 py-1 text-sm rounded border transition"
                          :class="link.active
                              ? 'bg-blue-900 text-white border-blue-900'
                              : 'text-gray-600 border-gray-200 hover:bg-gray-50'"
                          v-html="link.label"/>
                </div>
            </div>

            <!-- ── Employee Wise Total Tab ─────────────────────── -->
            <div v-if="activeTab === 'employee'" class="bg-white rounded-xl border shadow-sm overflow-hidden">
                <!-- ✅ horizontal scroll wrapper -->
                <div class="overflow-x-auto">
                <table class="w-full text-sm min-w-[1000px]">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500">Employee</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500">Department</th>
                            <th class="px-4 py-3 text-center text-xs font-semibold text-gray-500">Months Paid</th>
                            <th class="px-4 py-3 text-right text-xs font-semibold text-gray-500">Total Gross</th>
                            <th class="px-4 py-3 text-right text-xs font-semibold text-red-500">Total Deduction</th>
                            <th class="px-4 py-3 text-right text-xs font-semibold text-indigo-500">Total PF (Emp+Com)</th>
                            <!-- ✅ নতুন কলাম -->
                            <th class="px-4 py-3 text-right text-xs font-semibold text-orange-600">Total Income Tax</th>
                            <th class="px-4 py-3 text-right text-xs font-semibold text-green-600">Total Net Pay</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="e in employeeSummary.data" :key="e.employee_id" class="border-t hover:bg-gray-50 transition">
                            <td class="px-4 py-3">
                                <p class="font-medium text-gray-800">{{ e.employee_name }}</p>
                                <p class="text-xs text-gray-400 font-mono">{{ e.employee_code }}</p>
                            </td>
                            <td class="px-4 py-3 text-gray-500 text-xs">{{ e.department_name ?? '—' }}</td>
                            <td class="px-4 py-3 text-center text-gray-600">{{ e.months_count }}</td>
                            <td class="px-4 py-3 text-right text-gray-700">৳ {{ formatAmount(e.total_gross) }}</td>
                            <td class="px-4 py-3 text-right text-red-500">৳ {{ formatAmount(e.total_deduction) }}</td>
                            <td class="px-4 py-3 text-right text-indigo-600">৳ {{ formatAmount(parseFloat(e.total_pf_employee || 0) + parseFloat(e.total_pf_employer || 0)) }}</td>
                            <!-- ✅ Income Tax cell — controller থেকে e.total_income_tax আসতে হবে -->
                            <td class="px-4 py-3 text-right text-orange-600">৳ {{ formatAmount(e.total_income_tax) }}</td>
                            <td class="px-4 py-3 text-right font-semibold text-green-700">৳ {{ formatAmount(e.total_net) }}</td>
                        </tr>
                        <tr v-if="employeeSummary.data?.length === 0">
                            <td colspan="8" class="px-4 py-8 text-center text-gray-400">No records found</td>
                        </tr>
                    </tbody>
                </table>
                </div>

                <div v-if="employeeSummary.last_page > 1" class="flex justify-center gap-1 p-4 border-t">
                    <Link v-for="link in employeeSummary.links" :key="link.label"
                        :href="link.url ?? '#'"
                        class="px-3 py-1 text-sm rounded border transition"
                        :class="link.active ? 'bg-blue-900 text-white border-blue-900' : 'text-gray-600 border-gray-200 hover:bg-gray-50'"
                        v-html="link.label"/>
                </div>
            </div>

            <!-- ── Employee wise Tax Report Tab ────────────────── -->
            <div v-if="activeTab === 'tax'" class="bg-white rounded-xl border shadow-sm overflow-hidden">
                <!-- Filter hint + PDF -->
                <div class="px-4 py-2 bg-orange-50 border-b border-orange-100 text-xs text-orange-700 flex items-center justify-between">
                    <span>
                        Filtered by: <span class="font-semibold">Name</span> (Search box)
                        <template v-if="filterYear"> & <span class="font-semibold">Year {{ filterYear }}</span></template>
                        <template v-else> & <span class="font-semibold">All Years</span></template>
                    </span>
                    <a :href="route('payroll-report.tax-pdf', activeFilters)"
                       class="px-3 py-1 bg-orange-600 text-white rounded hover:bg-orange-700 font-semibold text-xs">
                        ⬇ Download PDF
                    </a>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm min-w-[900px]">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500">Employee</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500">Department</th>
                                <th class="px-4 py-3 text-center text-xs font-semibold text-gray-500">Months</th>
                                <th class="px-4 py-3 text-right text-xs font-semibold text-gray-500">Total Gross</th>
                                <th class="px-4 py-3 text-right text-xs font-semibold text-orange-600">Total Income Tax</th>
                                <th class="px-4 py-3 text-right text-xs font-semibold text-green-600">Paid Tax</th>
                                <th class="px-4 py-3 text-right text-xs font-semibold text-red-500">Unpaid Tax</th>
                                <th class="px-4 py-3 text-center text-xs font-semibold text-gray-500">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="t in employeeTax?.data ?? []" :key="t.employee_id" class="border-t hover:bg-gray-50 transition">
                                <td class="px-4 py-3">
                                    <p class="font-medium text-gray-800">{{ t.employee_name }}</p>
                                    <p class="text-xs text-gray-400 font-mono">{{ t.employee_code }}</p>
                                </td>
                                <td class="px-4 py-3 text-gray-500 text-xs">{{ t.department_name ?? '—' }}</td>
                                <td class="px-4 py-3 text-center text-gray-600">{{ t.months_count }}</td>
                                <td class="px-4 py-3 text-right text-gray-700">৳ {{ formatAmount(t.total_gross) }}</td>
                                <td class="px-4 py-3 text-right font-semibold text-orange-600">৳ {{ formatAmount(t.total_income_tax) }}</td>
                                <td class="px-4 py-3 text-right text-green-600">৳ {{ formatAmount(t.paid_tax) }}</td>
                                <td class="px-4 py-3 text-right text-red-500">৳ {{ formatAmount(t.unpaid_tax) }}</td>
                                <td class="px-4 py-3 text-center">
                                    <a :href="route('payroll-report.employee-tax-pdf', { employeeId: t.employee_id, ...activeFilters })"
                                       class="inline-flex items-center px-3 py-1 bg-orange-600 text-white rounded hover:bg-orange-700 font-semibold text-xs whitespace-nowrap">
                                        ⬇ PDF
                                    </a>
                                </td>
                            </tr>
                            <tr v-if="!employeeTax?.data?.length">
                                <td colspan="8" class="px-4 py-8 text-center text-gray-400">No records found</td>
                            </tr>
                        </tbody>
                        <tfoot v-if="employeeTax?.data?.length" class="bg-orange-50 border-t-2 border-orange-200">
                            <tr>
                                <td colspan="3" class="px-4 py-3 font-semibold text-gray-700">Page Total</td>
                                <td class="px-4 py-3 text-right font-semibold text-gray-700">
                                    ৳ {{ formatAmount(employeeTax.data.reduce((s, t) => s + parseFloat(t.total_gross || 0), 0)) }}
                                </td>
                                <td class="px-4 py-3 text-right font-semibold text-orange-600">
                                    ৳ {{ formatAmount(employeeTax.data.reduce((s, t) => s + parseFloat(t.total_income_tax || 0), 0)) }}
                                </td>
                                <td class="px-4 py-3 text-right font-semibold text-green-600">
                                    ৳ {{ formatAmount(employeeTax.data.reduce((s, t) => s + parseFloat(t.paid_tax || 0), 0)) }}
                                </td>
                                <td class="px-4 py-3 text-right font-semibold text-red-500">
                                    ৳ {{ formatAmount(employeeTax.data.reduce((s, t) => s + parseFloat(t.unpaid_tax || 0), 0)) }}
                                </td>
                                <td></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                <!-- Pagination -->
                <div v-if="employeeTax?.last_page > 1" class="flex justify-center gap-1 p-4 border-t">
                    <Link v-for="link in employeeTax.links" :key="link.label"
                          :href="link.url ?? '#'"
                          class="px-3 py-1 text-sm rounded border transition"
                          :class="link.active
                              ? 'bg-blue-900 text-white border-blue-900'
                              : 'text-gray-600 border-gray-200 hover:bg-gray-50'"
                          v-html="link.label"/>
                </div>
            </div>

            <!-- ── Employee wise PF Report Tab ─────────────────── -->
            <div v-if="activeTab === 'pf'" class="bg-white rounded-xl border shadow-sm overflow-hidden">
                <div class="px-4 py-2 bg-indigo-50 border-b border-indigo-100 text-xs text-indigo-700 flex items-center justify-between">
                    <span>
                        Filtered by: <span class="font-semibold">Name</span> (Search box)
                        <template v-if="filterYear"> & <span class="font-semibold">Year {{ filterYear }}</span></template>
                        <template v-else> & <span class="font-semibold">All Years</span></template>
                    </span>
                    <a :href="route('payroll-report.pf-pdf', activeFilters)"
                       class="px-3 py-1 bg-indigo-600 text-white rounded hover:bg-indigo-700 font-semibold text-xs">
                        ⬇ Download PDF
                    </a>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm min-w-[950px]">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500">Employee</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500">Department</th>
                                <th class="px-4 py-3 text-center text-xs font-semibold text-gray-500">Months</th>
                                <th class="px-4 py-3 text-right text-xs font-semibold text-gray-500">Total Gross</th>
                                <th class="px-4 py-3 text-right text-xs font-semibold text-indigo-600">PF (Employee)</th>
                                <th class="px-4 py-3 text-right text-xs font-semibold text-indigo-600">PF (Company)</th>
                                <th class="px-4 py-3 text-right text-xs font-semibold text-indigo-700">Total PF</th>
                                <th class="px-4 py-3 text-right text-xs font-semibold text-green-600">Paid</th>
                                <th class="px-4 py-3 text-right text-xs font-semibold text-red-500">Unpaid</th>
                                <th class="px-4 py-3 text-center text-xs font-semibold text-gray-500">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="p in employeePf?.data ?? []" :key="p.employee_id" class="border-t hover:bg-gray-50 transition">
                                <td class="px-4 py-3">
                                    <p class="font-medium text-gray-800">{{ p.employee_name }}</p>
                                    <p class="text-xs text-gray-400 font-mono">{{ p.employee_code }}</p>
                                </td>
                                <td class="px-4 py-3 text-gray-500 text-xs">{{ p.department_name ?? '—' }}</td>
                                <td class="px-4 py-3 text-center text-gray-600">{{ p.months_count }}</td>
                                <td class="px-4 py-3 text-right text-gray-700">৳ {{ formatAmount(p.total_gross) }}</td>
                                <td class="px-4 py-3 text-right text-indigo-600">৳ {{ formatAmount(p.total_pf_employee) }}</td>
                                <td class="px-4 py-3 text-right text-indigo-600">৳ {{ formatAmount(p.total_pf_employer) }}</td>
                                <td class="px-4 py-3 text-right font-semibold text-indigo-700">৳ {{ formatAmount(p.total_pf) }}</td>
                                <td class="px-4 py-3 text-right text-green-600">৳ {{ formatAmount(p.paid_pf) }}</td>
                                <td class="px-4 py-3 text-right text-red-500">৳ {{ formatAmount(p.unpaid_pf) }}</td>
                                <td class="px-4 py-3 text-center">
                                    <a :href="route('payroll-report.employee-pf-pdf', { employeeId: p.employee_id, ...activeFilters })"
                                       class="inline-flex items-center px-3 py-1 bg-indigo-600 text-white rounded hover:bg-indigo-700 font-semibold text-xs whitespace-nowrap">
                                        ⬇ PDF
                                    </a>
                                </td>
                            </tr>
                            <tr v-if="!employeePf?.data?.length">
                                <td colspan="10" class="px-4 py-8 text-center text-gray-400">No records found</td>
                            </tr>
                        </tbody>
                        <tfoot v-if="employeePf?.data?.length" class="bg-indigo-50 border-t-2 border-indigo-200">
                            <tr>
                                <td colspan="3" class="px-4 py-3 font-semibold text-gray-700">Page Total</td>
                                <td class="px-4 py-3 text-right font-semibold text-gray-700">
                                    ৳ {{ formatAmount(employeePf.data.reduce((s, p) => s + parseFloat(p.total_gross || 0), 0)) }}
                                </td>
                                <td class="px-4 py-3 text-right font-semibold text-indigo-600">
                                    ৳ {{ formatAmount(employeePf.data.reduce((s, p) => s + parseFloat(p.total_pf_employee || 0), 0)) }}
                                </td>
                                <td class="px-4 py-3 text-right font-semibold text-indigo-600">
                                    ৳ {{ formatAmount(employeePf.data.reduce((s, p) => s + parseFloat(p.total_pf_employer || 0), 0)) }}
                                </td>
                                <td class="px-4 py-3 text-right font-semibold text-indigo-700">
                                    ৳ {{ formatAmount(employeePf.data.reduce((s, p) => s + parseFloat(p.total_pf || 0), 0)) }}
                                </td>
                                <td class="px-4 py-3 text-right font-semibold text-green-600">
                                    ৳ {{ formatAmount(employeePf.data.reduce((s, p) => s + parseFloat(p.paid_pf || 0), 0)) }}
                                </td>
                                <td class="px-4 py-3 text-right font-semibold text-red-500">
                                    ৳ {{ formatAmount(employeePf.data.reduce((s, p) => s + parseFloat(p.unpaid_pf || 0), 0)) }}
                                </td>
                                <td></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
                <div v-if="employeePf?.last_page > 1" class="flex justify-center gap-1 p-4 border-t">
                    <Link v-for="link in employeePf.links" :key="link.label"
                          :href="link.url ?? '#'"
                          class="px-3 py-1 text-sm rounded border transition"
                          :class="link.active
                              ? 'bg-blue-900 text-white border-blue-900'
                              : 'text-gray-600 border-gray-200 hover:bg-gray-50'"
                          v-html="link.label"/>
                </div>
            </div>

            <!-- ── Employee Detail Tab (Month-wise Grouped) ────── -->
            <div v-if="activeTab === 'detail'" class="bg-white rounded-xl border shadow-sm overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-sm min-w-[950px]">
                        <thead class="bg-gray-50">
                            <tr>
                                <!-- ✅ আলাদা Month কলাম আর নেই — মাস এখন group header হিসেবে দেখানো হয় -->
                                <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500">Employee</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500">Department</th>
                                <th class="px-4 py-3 text-right text-xs font-semibold text-gray-500">Gross</th>
                                <th class="px-4 py-3 text-right text-xs font-semibold text-indigo-500">PF</th>
                                <th class="px-4 py-3 text-right text-xs font-semibold text-orange-600">Income Tax</th>
                                <th class="px-4 py-3 text-right text-xs font-semibold text-red-500">Deduction</th>
                                <th class="px-4 py-3 text-right text-xs font-semibold text-green-600">Net Pay</th>
                                <th class="px-4 py-3 text-center text-xs font-semibold text-gray-500">Pay Status</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500">Pay Date</th>
                            </tr>
                        </thead>

                        <!-- ✅ প্রতিটা মাসের জন্য আলাদা tbody — উপরে group header, নিচে সেই মাসের employee গুলো -->
                        <tbody v-for="group in groupedDetails" :key="group.key">
                            <tr class="bg-blue-50 border-t border-blue-100">
                                <td colspan="9" class="px-4 py-2 text-sm font-bold text-blue-900">
                                    {{ monthYearShortLabel(group.month, group.year) }}
                                    <span class="text-xs font-normal text-blue-500 ml-1">
                                        ({{ monthLabel(group.month) }} {{ group.year }} — {{ group.rows.length }} employees)
                                    </span>
                                </td>
                            </tr>

                            <tr v-for="d in group.rows" :key="d.id"
                                class="border-t hover:bg-gray-50 transition">
                                <td class="px-4 py-3">
                                    <p class="font-medium text-gray-800">{{ d.employee?.name }}</p>
                                    <p class="text-xs text-gray-400 font-mono">{{ d.employee?.employee_id }}</p>
                                </td>
                                <td class="px-4 py-3 text-gray-500 text-xs">
                                    {{ d.employee?.department?.name ?? '—' }}
                                </td>
                                <td class="px-4 py-3 text-right text-gray-700">
                                    ৳ {{ formatAmount(d.gross_salary) }}
                                </td>
                                <td class="px-4 py-3 text-right text-indigo-600">
                                    ৳ {{ formatAmount(d.provident_fund_employee) }}
                                </td>
                                <td class="px-4 py-3 text-right text-orange-600">
                                    ৳ {{ formatAmount(d.income_tax) }}
                                </td>
                                <td class="px-4 py-3 text-right text-red-500">
                                    ৳ {{ formatAmount(d.total_deduction) }}
                                </td>
                                <td class="px-4 py-3 text-right font-semibold text-green-700">
                                    ৳ {{ formatAmount(d.net_salary) }}
                                </td>
                                <td class="px-4 py-3 text-center">
                                    <span class="text-xs px-2.5 py-1 rounded-full font-medium capitalize"
                                          :class="payStatusClass(d.payment_status)">
                                        {{ d.payment_status }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-gray-500 text-xs">
                                    {{ d.payment_date ?? '—' }}
                                </td>
                            </tr>
                        </tbody>

                        <tbody v-if="details.data?.length === 0">
                            <tr>
                                <td colspan="9" class="px-4 py-8 text-center text-gray-400">
                                    No records found
                                </td>
                            </tr>
                        </tbody>

                        <!-- Footer: এই পেজে থাকা সব মাসের সম্মিলিত টোটাল -->
                        <tfoot v-if="details.data?.length > 0" class="bg-indigo-50 border-t-2 border-indigo-200">
                            <tr>
                                <td colspan="2" class="px-4 py-3 font-semibold text-gray-700">Page Total</td>
                                <td class="px-4 py-3 text-right font-semibold text-gray-700">
                                    ৳ {{ formatAmount(details.data.reduce((s, d) => s + parseFloat(d.gross_salary || 0), 0)) }}
                                </td>
                                <td class="px-4 py-3 text-right font-semibold text-indigo-600">
                                    ৳ {{ formatAmount(details.data.reduce((s, d) => s + parseFloat(d.provident_fund_employee || 0), 0)) }}
                                </td>
                                <td class="px-4 py-3 text-right font-semibold text-orange-600">
                                    ৳ {{ formatAmount(details.data.reduce((s, d) => s + parseFloat(d.income_tax || 0), 0)) }}
                                </td>
                                <td class="px-4 py-3 text-right font-semibold text-red-600">
                                    ৳ {{ formatAmount(details.data.reduce((s, d) => s + parseFloat(d.total_deduction || 0), 0)) }}
                                </td>
                                <td class="px-4 py-3 text-right font-semibold text-green-700">
                                    ৳ {{ formatAmount(details.data.reduce((s, d) => s + parseFloat(d.net_salary || 0), 0)) }}
                                </td>
                                <td colspan="2"></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                <!-- Pagination -->
                <div v-if="details.last_page > 1" class="flex justify-center gap-1 p-4 border-t">
                    <Link v-for="link in details.links" :key="link.label"
                          :href="link.url ?? '#'"
                          class="px-3 py-1 text-sm rounded border transition"
                          :class="link.active
                              ? 'bg-blue-900 text-white border-blue-900'
                              : 'text-gray-600 border-gray-200 hover:bg-gray-50'"
                          v-html="link.label"/>
                </div>
            </div>

        </div>
    </AppLayout>
</template>
