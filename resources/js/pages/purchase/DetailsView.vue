<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue'
import { Head, Link } from '@inertiajs/vue3'
import { type BreadcrumbItem } from '@/types'
import dayjs from 'dayjs'
import { computed } from 'vue'

const props = defineProps<{
    voucher: any
    journal: {
        details: Detail[]
    }
}>()

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Purchase', href: '/purchase' },
    { title: 'Details', href: '' },
]

const billingCycleLabel = (cycle) => {
  if (cycle === 'one_time') return 'One Time'
  if (cycle === 'yearly') return 'Yearly'
  if (cycle === 'monthly') return 'Monthly'
  return '-'
}

const transactionTypeLabel = (type) => {
  if (type === 'sale') return 'Sale'
  if (type === 'purchase') return 'Purchase'
  if (type === 'payment') return 'Payment'
  if (type === 'receipt') return 'Receipt'
  if (type === 'approved') return 'Approval'
  return '-'
}

//Dynamic totals
const totalDebit = computed(() =>
  props.journal.details.reduce((sum, d) => sum + Number(d.debit || 0), 0)
)

const totalCredit = computed(() =>
  props.journal.details.reduce((sum, d) => sum + Number(d.credit || 0), 0)
)

const isBalanced = computed(() => Math.abs(totalDebit.value - totalCredit.value) < 0.01)

// Items are in BDT when a dual currency amount is used
const itemCurrency = computed(() =>
  props.voucher.dual_currency_amount !== null ? 'BDT' : props.voucher.currency
)

const hasExchangeRate = computed(() =>
  props.voucher.exchange_rate !== null && props.voucher.exchange_rate !== ''
)

// Plain number: no .00 for whole numbers, decimals stay
const formatNum = (value: any) =>
  new Intl.NumberFormat('en-US', { maximumFractionDigits: 2 }).format(Number(value || 0))

const statusClass = (status: string) => ({
  'bg-amber-50 text-amber-700 border-amber-200': status === 'pending',
  'bg-green-50 text-green-700 border-green-200': status === 'paid',
  'bg-orange-50 text-orange-700 border-orange-200': status === 'partial',
})

const paymentTypeClass = (type: string) => ({
  'bg-purple-50 text-purple-700 border-purple-200': type === 'Cash',
  'bg-indigo-50 text-indigo-700 border-indigo-200': type === 'Cheque',
  'bg-emerald-50 text-emerald-700 border-emerald-200': type === 'Bank Deposit',
  'bg-cyan-50 text-cyan-700 border-cyan-200': type === 'Bank Transfer',
  'bg-blue-50 text-blue-700 border-blue-200': type === 'Card',
  'bg-pink-50 text-pink-700 border-pink-200': type === 'Mobile Banking',
  'bg-fuchsia-50 text-fuchsia-700 border-fuchsia-200': type === 'Dual Currency Card (USD)',
  'bg-gray-50 text-gray-700 border-gray-300': type === 'Other',
})

const journalTypeClass = (type: string) => ({
  'border-blue-200 bg-blue-50 text-blue-700': type === 'sale',
  'border-purple-200 bg-purple-50 text-purple-700': type === 'purchase',
  'border-green-200 bg-green-50 text-green-700': type === 'receipt',
  'border-red-200 bg-red-50 text-red-700': type === 'payment',
  'border-orange-200 bg-orange-50 text-orange-700': type === 'approved',
})
</script>

<template>
    <Head title="Purchase Details" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="w-full px-6 py-6 space-y-6">

            <!-- HEADER BAR -->
            <div class="flex flex-wrap justify-between items-center gap-4 bg-blue-900 text-white rounded-xl px-6 py-4 shadow">
                <div>
                    <h1 class="text-xl font-semibold">Purchase Voucher Details</h1>
                    <p class="text-sm text-blue-200 mt-1">
                        Voucher No: {{ voucher.voucher_no }}
                        <span class="mx-2">|</span>
                        Date: {{ dayjs(voucher.voucher_date).format('DD MMM YYYY') }}
                    </p>
                </div>

                <div class="flex items-center gap-2">
                    <span
                        class="inline-flex rounded-full border px-3 py-1 text-xs font-medium bg-white"
                        :class="statusClass(voucher.status)"
                    >
                        {{ (voucher.status || '').toUpperCase() }}
                    </span>

                    <Link href="/purchase">
                        <button class="px-4 py-2 bg-white/10 hover:bg-white/20 rounded-lg text-sm">
                            Back
                        </button>
                    </Link>

                    <a :href="`/purchase/details-pdf/${voucher.id}`"
                       target="_blank"
                       class="px-4 py-2 bg-orange-500 hover:bg-orange-600 rounded-lg text-sm font-medium text-white transition">
                        Download PDF
                    </a>

                    <Link :href="`/purchase/edit/${voucher.id}`">
                        <button class="px-4 py-2 bg-green-600 hover:bg-green-700 rounded-lg text-sm font-medium text-white">
                            Edit Purchase
                        </button>
                    </Link>
                </div>
            </div>

            <!-- INFO CARDS + JOURNAL INFO -->
            <div class="grid grid-cols-1 xl:grid-cols-4 gap-6">

                <div class="xl:col-span-3 grid grid-cols-1 md:grid-cols-3 gap-6">

                    <!-- VENDOR INFO -->
                    <div class="bg-white border rounded-xl p-6 shadow-sm space-y-3">
                        <p class="text-sm font-semibold text-indigo-900 border-b pb-2">
                            Vendor Information
                        </p>

                        <div>
                            <p class="text-xs text-gray-500">Vendor Name</p>
                            <p class="text-sm font-medium text-gray-900">{{ voucher.vendor?.name ?? '-' }}</p>
                        </div>

                        <div>
                            <p class="text-xs text-gray-500">Phone</p>
                            <p class="text-sm text-gray-800">{{ voucher.vendor?.phone ?? '-' }}</p>
                        </div>

                        <div>
                            <p class="text-xs text-gray-500">Email</p>
                            <p class="text-sm text-gray-800 break-all">{{ voucher.vendor?.email ?? '-' }}</p>
                        </div>

                        <div>
                            <p class="text-xs text-gray-500">Address</p>
                            <p class="text-sm text-gray-800">{{ voucher.vendor?.address ?? '-' }}</p>
                        </div>

                        <div>
                            <p class="text-xs text-gray-500">Country</p>
                            <p class="text-sm text-gray-800">{{ voucher.vendor?.country?.name ?? '-' }}</p>
                        </div>
                    </div>

                    <!-- PAYMENT INFO -->
                    <div class="bg-white border rounded-xl p-6 shadow-sm space-y-4">
                        <p class="text-sm font-semibold text-indigo-900 border-b pb-2">
                            Payment Information
                        </p>

                        <div>
                            <p class="text-xs text-gray-500">Payment Type</p>
                            <span v-if="voucher.payment_type"
                                class="inline-flex mt-1 rounded-full border px-3 py-1 text-xs font-medium"
                                :class="paymentTypeClass(voucher.payment_type)">
                                {{ voucher.payment_type }}
                            </span>
                        </div>

                        <div
                            v-if="['Card','Bank Deposit','Bank Transfer','Cheque','Dual Currency Card (USD)'].includes(voucher.payment_type)"
                            class="space-y-3"
                        >
                            <div>
                                <p class="text-xs text-gray-500">Bank Name</p>
                                <p class="text-sm font-medium text-gray-900">{{ voucher.bank?.bank_name ?? '-' }}</p>
                            </div>

                            <div>
                                <p class="text-xs text-gray-500">Branch Name</p>
                                <p class="text-sm font-medium text-gray-900">
                                    {{ voucher.branch?.name ?? '-' }} ({{ voucher.branch?.account_holder_type ?? '-' }})
                                </p>
                            </div>

                            <div>
                                <p class="text-xs text-gray-500">Account No</p>
                                <p class="text-sm font-medium text-gray-900">
                                    {{ voucher.branch?.account_type ?? '-' }}-{{ voucher.account_no ?? '-' }}
                                </p>
                            </div>
                        </div>

                        <div v-if="voucher.payment_type === 'Mobile Banking'" class="space-y-3">
                            <div>
                                <p class="text-xs text-gray-500">Mobile Banking Name</p>
                                <p class="text-sm font-medium text-gray-900">{{ voucher.mobile_bank?.bank_name ?? '-' }}</p>
                            </div>

                            <div>
                                <p class="text-xs text-gray-500">Mobile Account No</p>
                                <p class="text-sm font-medium text-gray-900">{{ voucher.mobile_account?.bank_account_no ?? '-' }}</p>
                            </div>

                            <div>
                                <p class="text-xs text-gray-500">Account Type</p>
                                <p class="text-sm font-medium text-gray-900">
                                    {{
                                        voucher.mobile_account?.account_type === 'MA'
                                            ? 'Merchant'
                                            : voucher.mobile_account?.account_type === 'PA'
                                                ? 'Personal'
                                                : '-'
                                    }}
                                </p>
                            </div>
                        </div>
                    </div>

                    <!-- VOUCHER INFO -->
                    <div class="bg-white border rounded-xl p-6 shadow-sm space-y-4">
                        <p class="text-sm font-semibold text-indigo-900 border-b pb-2">
                            Voucher Information
                        </p>

                        <div>
                            <p class="text-xs text-gray-500">Voucher Date</p>
                            <p class="text-sm font-medium text-gray-900">
                                {{ dayjs(voucher.voucher_date).format('DD MMM YYYY') }}
                            </p>
                        </div>

                        <div>
                            <p class="text-xs text-gray-500">Purchase Items</p>
                            <span
                                class="inline-flex mt-1 rounded-full border px-3 py-1 text-xs font-medium"
                                :class="{
                                    'bg-purple-50 text-purple-700 border-purple-200': voucher.item_type === 'Service',
                                    'bg-indigo-50 text-indigo-700 border-indigo-200': voucher.item_type === 'Product',
                                }"
                            >
                                {{ voucher.item_type }}
                            </span>
                        </div>

                        <div>
                            <p class="text-xs text-gray-500">Currency</p>
                            <p class="text-sm font-medium text-gray-900">{{ voucher.currency ?? '-' }}</p>
                        </div>

                        <div v-if="voucher.dual_currency_amount !== null">
                            <p class="text-xs text-gray-500">Dual Currency Amount</p>
                            <p class="text-sm font-medium text-gray-900">{{ formatNum(voucher.dual_currency_amount) }} USD</p>
                        </div>

                        <div v-if="hasExchangeRate">
                            <p class="text-xs text-gray-500">Exchange Rate</p>
                            <p class="text-sm font-medium text-gray-900">{{ formatNum(voucher.exchange_rate) }} TK</p>
                        </div>

                        <div>
                            <p class="text-xs text-gray-500">Status</p>
                            <span
                                class="inline-flex mt-1 rounded-full border px-3 py-1 text-xs font-medium"
                                :class="statusClass(voucher.status)"
                            >
                                {{ (voucher.status || '').toUpperCase() }}
                            </span>
                        </div>

                        <div v-if="voucher.remarks">
                            <p class="text-xs text-gray-500">Remarks</p>
                            <p class="text-sm text-gray-800">{{ voucher.remarks }}</p>
                        </div>
                    </div>
                </div>

                <!-- JOURNAL INFO -->
                <div class="bg-white border rounded-xl p-6 shadow-sm space-y-4 h-fit">
                    <p class="text-sm font-semibold text-indigo-900 border-b pb-2">
                        Journal Information
                    </p>

                    <div>
                        <p class="text-xs text-gray-500">Voucher No</p>
                        <p class="text-sm font-medium text-gray-900">{{ journal.voucher_no ?? '-' }}</p>
                    </div>

                    <div>
                        <p class="text-xs text-gray-500">Date</p>
                        <p class="text-sm font-medium text-gray-900">{{ dayjs(journal.transaction_date).format('DD MMM YYYY') }}</p>
                    </div>

                    <div>
                        <p class="text-xs text-gray-500">Type</p>
                        <span
                            class="inline-flex mt-1 rounded-full border px-3 py-1 text-xs font-medium"
                            :class="journalTypeClass(journal.transaction_type)"
                        >
                            {{ transactionTypeLabel(journal.transaction_type) }}
                        </span>
                    </div>

                    <div>
                        <p class="text-xs text-gray-500">Description</p>
                        <p class="text-sm text-gray-800">{{ journal.description ?? '-' }}</p>
                    </div>

                    <div class="border-t pt-3 space-y-2">
                        <div class="flex justify-between text-sm">
                            <span class="text-gray-500">Total Debit</span>
                            <span class="font-medium text-gray-900">BDT {{ formatNum(totalDebit) }}</span>
                        </div>
                        <div class="flex justify-between text-sm">
                            <span class="text-gray-500">Total Credit</span>
                            <span class="font-medium text-gray-900">BDT {{ formatNum(totalCredit) }}</span>
                        </div>
                        <span
                            class="inline-flex rounded-full border px-3 py-1 text-xs font-medium"
                            :class="isBalanced
                                ? 'bg-green-50 text-green-700 border-green-200'
                                : 'bg-red-50 text-red-700 border-red-200'"
                        >
                            {{ isBalanced ? 'Balanced' : 'Not Balanced' }}
                        </span>
                    </div>
                </div>
            </div>

            <!-- ITEMS TABLE -->
            <div>
                <h2 class="text-base font-semibold text-gray-800 border-l-4 border-blue-900 pl-3 mb-3">
                    Item / Service Details
                </h2>

                <div class="bg-white border rounded-xl shadow-sm overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead class="bg-blue-900 text-white">
                            <tr>
                                <th class="px-4 py-3 text-left w-16">SL</th>
                                <th class="px-4 py-3 text-left">Item Description</th>
                                <th class="px-4 py-3 text-right">Qty</th>
                                <th class="px-4 py-3 text-right">Unit Price ({{ itemCurrency }})</th>
                                <th class="px-4 py-3 text-right">Amount ({{ itemCurrency }})</th>
                            </tr>
                        </thead>

                        <tbody class="divide-y">
                            <tr
                                v-for="(item, index) in voucher.purchase_details"
                                :key="item.id"
                                class="hover:bg-gray-50"
                            >
                                <td class="px-4 py-3 text-gray-900">{{ index + 1 }}</td>
                                <td class="px-4 py-3 font-medium text-gray-900">
                                    {{ item.service?.name ?? '-' }} - {{ item.service?.service_type ?? '-' }} ({{ billingCycleLabel(item.service?.billing_cycle) }})
                                </td>
                                <td class="px-4 py-3 text-right text-gray-900">{{ formatNum(item.quantity) }}</td>
                                <td class="px-4 py-3 text-right text-gray-900">{{ formatNum(item.unit_price) }}</td>
                                <td class="px-4 py-3 text-right font-semibold text-gray-900">{{ formatNum(item.total_price) }}</td>
                            </tr>
                            <tr v-if="!voucher.purchase_details?.length">
                                <td colspan="5" class="px-4 py-6 text-center text-gray-500">No items found</td>
                            </tr>
                        </tbody>

                        <tfoot class="bg-gray-50">
                            <tr>
                                <td colspan="4" class="px-4 py-3 text-right font-semibold text-gray-800">Subtotal</td>
                                <td class="px-4 py-3 text-right font-bold text-gray-900">
                                    {{ itemCurrency }} {{ formatNum(voucher.total_amount) }}
                                </td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>

            <!-- JOURNAL ENTRIES TABLE -->
            <div>
                <h2 class="text-base font-semibold text-gray-800 border-l-4 border-blue-900 pl-3 mb-3">
                    Accounting Details
                </h2>

                <div class="bg-white border rounded-xl shadow-sm overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead class="bg-blue-900 text-white">
                            <tr>
                                <th class="px-4 py-3 text-left w-16">#</th>
                                <th class="px-4 py-3 text-left">Account</th>
                                <th class="px-4 py-3 text-right">Debit (BDT)</th>
                                <th class="px-4 py-3 text-right">Credit (BDT)</th>
                                <th class="px-4 py-3 text-left">Remarks</th>
                            </tr>
                        </thead>

                        <tbody class="divide-y">
                            <tr v-for="(detail, index) in journal.details" :key="detail.id" class="hover:bg-gray-50">
                                <td class="px-4 py-3 text-gray-900">{{ index + 1 }}</td>
                                <td class="px-4 py-3 font-medium text-gray-900">
                                    {{ detail.account?.account_name ?? '-' }} ({{ detail.account?.account_type ?? '-' }})
                                </td>
                                <td class="px-4 py-3 text-right text-gray-900">{{ formatNum(detail.debit) }}</td>
                                <td class="px-4 py-3 text-right text-gray-900">{{ formatNum(detail.credit) }}</td>
                                <td class="px-4 py-3 text-gray-800">{{ detail.remarks ?? '-' }}</td>
                            </tr>
                            <tr v-if="!journal.details?.length">
                                <td colspan="5" class="px-4 py-6 text-center text-gray-500">No journal entries</td>
                            </tr>
                        </tbody>

                        <tfoot class="bg-gray-50 font-semibold">
                            <tr>
                                <td colspan="2" class="px-4 py-3 text-right text-gray-800">Total</td>
                                <td class="px-4 py-3 text-right text-gray-900">{{ formatNum(totalDebit) }}</td>
                                <td class="px-4 py-3 text-right text-gray-900">{{ formatNum(totalCredit) }}</td>
                                <td class="px-4 py-3"></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>

            <!-- SUMMARY -->
            <div class="flex justify-end">
                <div class="w-full sm:w-96 bg-white border rounded-xl shadow-sm p-6 space-y-3">
                    <p class="text-sm font-semibold text-indigo-900 border-b pb-2">Voucher Summary</p>

                    <div class="flex justify-between text-sm">
                        <span class="text-gray-500">Subtotal</span>
                        <span class="font-medium text-gray-900">{{ itemCurrency }} {{ formatNum(voucher.total_amount) }}</span>
                    </div>

                    <div v-if="voucher.dual_currency_amount !== null" class="flex justify-between text-sm">
                        <span class="text-gray-500">Dual Currency Amount</span>
                        <span class="font-medium text-gray-900">USD {{ formatNum(voucher.dual_currency_amount) }}</span>
                    </div>

                    <div v-if="hasExchangeRate" class="flex justify-between text-sm">
                        <span class="text-gray-500">Exchange Rate</span>
                        <span class="font-medium text-gray-900">{{ formatNum(voucher.exchange_rate) }} TK</span>
                    </div>

                    <div class="flex justify-between items-center border-t pt-3">
                        <span class="font-semibold text-gray-800">Total (BDT)</span>
                        <span class="text-lg font-bold text-gray-900">BDT {{ formatNum(voucher.total_amount_bdt) }}</span>
                    </div>
                </div>
            </div>

        </div>
    </AppLayout>
</template>
