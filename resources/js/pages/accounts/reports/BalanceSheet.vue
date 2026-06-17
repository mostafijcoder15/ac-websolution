<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { balance_sheet } from '@/routes';
import { type BreadcrumbItem } from '@/types';
import { ref, onMounted, onBeforeUnmount, reactive } from 'vue';
import { Head, useForm, router } from '@inertiajs/vue3';
import flatpickr from 'flatpickr';


import TabMenu from '@/pages/accounts/reports/Components/TabMenu.vue';
import BalanceSheetSection from '@/pages/accounts/reports/Partials/BalanceSheetSection.vue';

const breadcrumbs: BreadcrumbItem[] = [
  { title: 'Balance Sheet', href: balance_sheet().url },
];

const props = defineProps({
  balanceSheet: Object,
  summary: Object,
  filters: Object
});

const expandedState = reactive({})

const toggleExpand = (itemId) => {
  expandedState[itemId] = !expandedState[itemId]
}

// Form
const form = useForm({
  as_of_date: props.filters.as_of_date ?? null,
  account_type: props.filters.account_type ?? '',
  level: props.filters.level ?? '',
  show_zero_balance: props.filters.show_zero_balance ?? 1
});

// Flatpickr
const dateRef = ref<HTMLInputElement | null>(null);
let fp: flatpickr.Instance | null = null;

onMounted(() => {
  fp = flatpickr(dateRef.value!, {
    dateFormat: 'd-m-Y',
    defaultDate: form.as_of_date || null,
    maxDate: 'today',
    onChange: (_, dateStr) => { form.as_of_date = dateStr }
  });
});

onBeforeUnmount(() => {
  if (fp) fp.destroy();
});

// Apply filter
function filter() { form.get('/reports/balance-sheet'); }
function reset() { form.reset(); router.get('/reports/balance-sheet'); }


const formatCurrency = (amount) => {
  return new Intl.NumberFormat('en-US', {
    style: 'currency',
    currency: 'BDT',
    minimumFractionDigits: 2,
    maximumFractionDigits: 2
  }).format(amount)
}


</script>

<template>
  <Head title="Balance Sheet Report" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <TabMenu class="mt-2 ml-1" />

        <div class="flex flex-col gap-4 overflow-x-auto rounded-xl p-4">
            <!-- Filter Panel -->
            <div class="bg-gray-200 shadow rounded-lg mb-4 p-4">
                <h6 class="text-gray-900 font-semibold flex items-center mb-3">
                <i class="bi bi-funnel me-1 mr-1"></i> Filter
                </h6>
                <form @submit.prevent="filter" class="grid grid-cols-1 md:grid-cols-12 gap-3 items-end">
                <!-- Date -->
                <div class="md:col-span-3">
                    <label class="text-xs font-semibold text-gray-700 mb-1 block">As of Date</label>
                    <input ref="dateRef" type="text"
                    class="w-full rounded-md border border-indigo-200 bg-white px-3 py-2 text-sm text-gray-900 focus:border-indigo-500 focus:ring-1 focus:ring-indigo-50"
                    placeholder="Select date" />
                </div>

                <!-- Account Type -->
                <div class="md:col-span-3">
                    <label class="text-xs font-semibold text-gray-700 mb-1 block">Type</label>
                    <select v-model="form.account_type"
                    class="w-full bg-color border border-indigo-200 placeholder-gray-400 text-gray-900 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm py-2 px-3">
                    <option value="">All</option>
                    <option value="Asset">Asset</option>
                    <option value="Liability">Liability</option>
                    <option value="Equity">Equity</option>
                    </select>
                </div>

                <!-- Level -->
                <div class="md:col-span-2">
                    <label class="text-xs font-semibold text-gray-700 mb-1 block">Level</label>
                    <select v-model="form.level"
                    class="w-full bg-color border border-indigo-200 placeholder-gray-400 text-gray-900 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm py-2 px-3">
                    <option value="">All</option>
                    <option v-for="i in 5" :key="i" :value="i">Level {{ i }}</option>
                    </select>
                </div>

                <!-- Show Zero Balance -->
                <div class="md:col-span-2 flex items-center gap-2">
                    <input type="checkbox" v-model="form.show_zero_balance" :true-value="1" :false-value="0"/>
                    <label class="text-sm text-gray-700">Show Zero</label>
                </div>

                <!-- Buttons -->
                <div class="md:col-span-2 flex gap-2">
                    <button type="submit"
                    class="flex items-center justify-center text-white text-md rounded rounded-lg bg-blue-900 px-4 py-2 hover:bg-blue-500">
                    <i class="bi bi-search mr-1"></i> Generate
                    </button>
                    <button type="button" @click="reset"
                    class="flex items-center justify-center bg-red-700 hover:bg-red-400 text-white text-md px-4 py-2 rounded">
                    Reset
                    </button>
                </div>
                </form>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-4 gap-4 p-6 bg-gray-50 border-b">
                <div class="bg-white rounded-lg p-4 shadow-sm">
                    <div class="p-6">
                    <div class="text-sm font-medium text-gray-500">Total Assets</div>
                    <div class="text-2xl font-bold text-green-600">
                        {{ formatCurrency(summary.total_assets) }}
                    </div>
                    </div>
                </div>

                <div class="bg-white rounded-lg p-4 shadow-sm">
                    <div class="p-6">
                    <div class="text-sm font-medium text-gray-500">Total Liabilities</div>
                    <div class="text-2xl font-bold text-red-600">
                        {{ formatCurrency(summary.total_liabilities) }}
                    </div>
                    </div>
                </div>

                <div class="bg-white rounded-lg p-4 shadow-sm">
                    <div class="p-6">
                    <div class="text-sm font-medium text-gray-500">Total Equity</div>
                    <div class="text-2xl font-bold text-blue-600">
                        {{ formatCurrency(summary.total_equity) }}
                    </div>
                    </div>
                </div>

                <div class="bg-white rounded-lg p-4 shadow-sm">
                    <div class="p-6">
                    <div class="text-sm font-medium text-gray-500">Status</div>
                    <div class="text-2xl font-bold" :class="summary.is_balanced ? 'text-green-600' : 'text-red-600'">
                        {{ summary.is_balanced ? 'Balanced ✓' : 'Unbalanced ✗' }}
                    </div>
                    </div>
                </div>
            </div>
            <!-- Report Display -->
            <div class="balance-sheet-container">
                <div class="overflow-x-auto rounded-xl border border-gray-200 bg-white shadow-sm p-4">
                    <!-- Balance Sheet Summary Cards -->
                    <div class="p-6">
                        <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
                            <!-- Assets Section -->
                            <div>
                                <div class="bg-green-100 text-white px-4 py-3 rounded-t-lg">
                                <h3 class="text-lg font-bold">ASSETS</h3>
                                </div>
                                <div class="border-x border-b border-gray-200 rounded-b-lg">
                                <div class="p-3">
                                    <BalanceSheetSection
                                    :items="balanceSheet.assets"
                                    :level="0"
                                    :expanded-state="expandedState"
                                    @toggle-expand="toggleExpand"
                                    />
                                </div>
                                <div class="bg-green-50 px-4 py-3 border-t-2 border-emerald-300">
                                    <div class="flex justify-between font-bold">
                                    <span class="text-emerald-900">TOTAL ASSETS</span>
                                    <span class="text-emerald-900 text-lg">{{ formatCurrency(summary.total_assets) }}</span>
                                    </div>
                                </div>
                                </div>
                            </div>
                            <!-- Liabilities & Equity Section -->
                            <div>
                                <div class="bg-blue-200 text-white px-4 py-3 rounded-t-lg">
                                    <h3 class="text-lg font-bold">LIABILITIES & EQUITY</h3>
                                </div>
                                <div class="border-x border-b border-gray-200 rounded-b-lg">
                                    <!-- Liabilities -->
                                    <div class="border-b border-gray-200">
                                        <div class="bg-gray-50 px-4 py-2">
                                            <h4 class="font-semibold text-red-700">Liabilities</h4>
                                        </div>
                                        <div class="p-3">
                                        <BalanceSheetSection
                                            :items="balanceSheet.liabilities"
                                            :level="0"
                                            :expanded-state="expandedState"
                                            @toggle-expand="toggleExpand"
                                        />
                                        </div>
                                        <div class="bg-red-50 px-4 py-2 border-t border-red-200">
                                            <div class="flex justify-between font-semibold">
                                                <span class="text-red-700">Total Liabilities</span>
                                                <span class="text-red-700">{{ formatCurrency(summary.total_liabilities) }}</span>
                                            </div>
                                        </div>
                                    </div>
                                    <!-- Equity -->
                                    <div>
                                        <div class="bg-gray-50 px-4 py-2">
                                        <h4 class="font-semibold text-blue-700">Equity</h4>
                                        </div>
                                        <div class="p-3">
                                        <BalanceSheetSection
                                            :items="balanceSheet.equity"
                                            :level="0"
                                            :expanded-state="expandedState"
                                            @toggle-expand="toggleExpand"
                                        />
                                        </div>
                                        <div class="bg-blue-100 px-4 py-2 border-t border-blue-200">
                                        <div class="flex justify-between font-semibold">
                                            <span class="text-gray-900">Total Equity</span>
                                            <span class="text-gray-900">{{ formatCurrency(summary.total_equity) }}</span>
                                        </div>
                                        </div>
                                    </div>
                                    <!-- Total Liabilities & Equity -->
                                    <div class="bg-purple-50 px-4 py-3 border-t-2 border-purple-300">
                                        <div class="flex justify-between font-bold">
                                            <span class="text-purple-900">TOTAL LIABILITIES & EQUITY</span>
                                            <span class="text-purple-900 text-lg">{{ formatCurrency(summary.total_liabilities_equity) }}</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <!-- Balance Check Alert -->
                            <div v-if="!summary.is_balanced" class="mt-6 bg-red-50 border-l-4 border-red-500 p-4 rounded">
                                <div class="flex items-center">
                                    <div class="flex-shrink-0">
                                    <svg class="h-5 w-5 text-red-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                    </svg>
                                    </div>
                                    <div class="ml-3">
                                    <h3 class="text-sm font-medium text-red-800">Balance Sheet is Unbalanced!</h3>
                                    <div class="mt-2 text-sm text-red-700">
                                        <p>Difference: {{ formatCurrency(summary.difference) }}</p>
                                        <p class="text-xs mt-1">This indicates missing or incorrect journal entries.</p>
                                    </div>
                                    </div>
                                </div>
                            </div>
                            <div v-else class="mt-6 bg-emerald-50 border-l-4 border-emerald-500 p-4 rounded">
                                <div class="flex">
                                    <div class="flex-shrink-0">
                                    <svg class="h-5 w-5 text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                    </svg>
                                    </div>
                                    <div class="ml-3">
                                    <p class="text-sm font-medium text-emerald-800">Balance Sheet is Balanced ✓</p>
                                    <p class="text-xs text-emerald-700 mt-1">Assets = Liabilities + Equity</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <!-- End grid -->
                    </div>
                    <!-- End p-6-->
                </div>
            </div>
        </div>
    </AppLayout>
</template>

<style scoped>
/* Force darker text colors for better contrast on white background */
.balance-sheet-container :deep(.text-green-700) {
    color: #065f46 !important; /* emerald-900 */
}

.balance-sheet-container :deep(.text-red-700) {
    color: #991b1b !important; /* red-900 */
}

.balance-sheet-container :deep(.text-red-600) {
    color: #dc2626 !important; /* red-600 (keep bright) */
}

.balance-sheet-container :deep(.text-blue-600) {
    color: #1d4ed8 !important; /* blue-700 */
}

.balance-sheet-container :deep(.text-green-600) {
    color: #059669 !important; /* emerald-600 */
}

.balance-sheet-container :deep(.text-gray-500) {
    color: #4b5563 !important; /* gray-600 for better contrast */
}

.balance-sheet-container :deep(.font-bold) {
    color: #111827 !important; /* gray-900 */
    font-weight: 700;
}

.balance-sheet-container :deep(.border-t-2) {
    border-color: #9ca3af !important; /* gray-400 */
}

/* Improve hover states */
.balance-sheet-container :deep(.hover\:bg-gray-50:hover) {
    background-color: #f3f4f6 !important;
}

/* Account name text */
.balance-sheet-container :deep(.text-sm) {
    color: #1f2937 !important; /* gray-800 */
}

/* Alert box improvements */
.balance-sheet-container :deep(.bg-red-50) {
    background-color: #eecaca !important; /* red-100 */
}

.balance-sheet-container :deep(.text-red-700) {
    color: #991b1b !important; /* red-800 */
}

/* Make the expand/collapse icons more visible */
.balance-sheet-container :deep(svg) {
    color: #6b7280 !important;
}

.balance-sheet-container :deep(svg:hover) {
    color: #374151 !important;
}

/* Support both light and dark modes */
@media (prefers-color-scheme: white) {
    .balance-sheet-container {
        background-color: #1f2937;
        color: #f9fafb;
    }

    /* Adjust text colors for dark mode */
    .balance-sheet-container :deep(.text-green-700) {
        color: #34d399 !important;
    }

    .balance-sheet-container :deep(.text-red-700) {
        color: #f87171 !important;
    }

    .balance-sheet-container :deep(.text-blue-600) {
        color: #60a5fa !important;
    }
}
</style>
