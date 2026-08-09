<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue'
import { Head, Link } from '@inertiajs/vue3'
import { type BreadcrumbItem } from '@/types'
import { computed } from 'vue'
import dayjs from 'dayjs'

const props = defineProps<{
    salesDetails: any
    journal: {
        details: Detail[]
    }
}>()

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Sales', href: '/sales' },
    { title: 'Details', href: '' },
]

const billingCycleLabel = (cycle) => {
  if (cycle === 'one_time') return 'One Time'
  if (cycle === 'yearly') return 'Yearly'
  if (cycle === 'monthly') return 'Monthly'
  return '-'
}

//Dynamic totals
const totalDebit = computed(() =>
  props.journal.details.reduce((sum, d) => sum + Number(d.debit || 0), 0)
)

const totalCredit = computed(() =>
  props.journal.details.reduce((sum, d) => sum + Number(d.credit || 0), 0)
)


//Format currency
const formatCurrency = (value: number) => {
  return new Intl.NumberFormat('en-BD', {
    style: 'currency',
    currency: 'BDT',
    minimumFractionDigits: 2
  }).format(value || 0)
}

const transactionTypeCycleLabel = (cycle) => {
  if (cycle === 'sale') return 'Sale'
  if (cycle === 'purchase') return 'Purchase'
  if (cycle === 'payment') return 'Payment'
  if (cycle === 'receipt') return 'Receipt'
  if (cycle === 'approved') return 'Approval'
  return '-'
}

</script>

<template>
    <Head title="Sales Item Details" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <!-- FULL WIDTH WRAPPER -->
        <div class="w-full px-6 py-4 space-y-6">

            <!-- HEADER BAR -->
            <div class="flex justify-between items-center bg-blue-900 text-white rounded-xl px-6 py-4 shadow">
                <div>
                    <h1 class="text-xl font-semibold">Sales Voucher Details</h1>
                    <p class="text-sm opacity-80">
                        Sales No: {{ salesDetails.invoice_no }}
                    </p>
                </div>

                <div class="flex gap-2">
                    <Link href="/sales">
                        <button class="px-4 py-2 bg-white/10 hover:bg-white/20 rounded-lg text-sm">
                            Back
                        </button>
                    </Link>

                    <Link :href="`/sales/edit/${salesDetails.id}`">
                        <button class="px-4 py-2 bg-green-600 hover:bg-green-700 rounded-lg text-sm font-medium">
                            Edit Sales
                        </button>
                    </Link>
                </div>
            </div>

            <!-- SUMMARY GRID -->
            <div class="grid grid-cols-1 xl:grid-cols-4 gap-6">

                <!-- ================= LEFT SIDE (3 COLUMNS) ================= -->
                <div class="xl:col-span-3 space-y-6">

                    <!-- ===== INFO CARDS ROW ===== -->
                    <div class="grid grid-cols-1 md:grid-cols-4 gap-6">

                        <!-- ================= VENDOR INFO ================= -->
                        <div class="bg-white border rounded-xl p-6 shadow-sm space-y-3">
                            <p class="text-sm font-semibold text-indigo-900 border-b pb-2">
                                Vendor Information
                            </p>

                            <div>
                                <p class="text-xs text-gray-500">Vendor Name</p>
                                <p class="text-sm font-medium text-gray-900">
                                    {{ salesDetails.vendor?.name }}
                                </p>
                            </div>

                            <div>
                                <p class="text-xs text-gray-500">Phone</p>
                                <p class="text-sm text-gray-800">
                                    {{ salesDetails.vendor?.phone ?? '-' }}
                                </p>
                            </div>

                            <div>
                                <p class="text-xs text-gray-500">Email</p>
                                <p class="text-sm text-gray-800 break-all">
                                    {{ salesDetails.vendor?.email ?? '-' }}
                                </p>
                            </div>

                            <div>
                                <p class="text-xs text-gray-500">Address</p>
                                <p class="text-sm text-gray-800">
                                    {{ salesDetails.vendor?.address ?? '-' }}
                                </p>
                            </div>

                            <div>
                                <p class="text-xs text-gray-500">Country</p>
                                <p class="text-sm text-gray-800">
                                    {{ salesDetails.vendor?.country?.name ?? '-' }}
                                </p>
                            </div>
                        </div>

                        <!-- ================= CLIENT INFO ================= -->
                        <div class="bg-white border rounded-xl p-6 shadow-sm space-y-3">
                            <p class="text-sm font-semibold text-indigo-900 border-b pb-2">
                                Client Information
                            </p>

                            <div>
                                <p class="text-xs text-gray-500">Client Name</p>
                                <p class="text-sm font-medium text-gray-900">
                                    {{ salesDetails.client?.name }}
                                </p>
                            </div>

                            <div>
                                <p class="text-xs text-gray-500">Phone</p>
                                <p class="text-sm text-gray-800">
                                    {{ salesDetails.client?.phone ?? '-' }}
                                </p>
                            </div>

                            <div>
                                <p class="text-xs text-gray-500">Email</p>
                                <p class="text-sm text-gray-800 break-all">
                                    {{ salesDetails.client?.email ?? '-' }}
                                </p>
                            </div>

                            <div>
                                <p class="text-xs text-gray-500">Address</p>
                                <p class="text-sm text-gray-800">
                                    {{ salesDetails.client?.address ?? '-' }}
                                </p>
                            </div>

                            <div>
                                <p class="text-xs text-gray-500">Client Type</p>
                                <p class="text-sm text-gray-800">
                                    {{ salesDetails.client?.client_type ?? '-' }}
                                </p>
                            </div>
                        </div>

                        <!-- ================= PAYMENT + BANK INFO ================= -->
                        <div class="bg-white border rounded-xl p-6 shadow-sm space-y-3">
                            <p class="text-sm font-semibold text-indigo-900 border-b pb-2">
                                Payment Information
                            </p>

                            <!-- Payment Type -->
                            <div>
                                <p class="text-xs text-gray-500">Payment Type</p>
                                <span
                                    class="inline-flex mt-1 rounded-full border px-3 py-1 text-xs font-medium"
                                    :class="{
                                        'bg-purple-50 text-purple-700 border-purple-200': salesDetails.payment_type === 'Cash',
                                        'bg-indigo-50 text-indigo-700 border-indigo-200': salesDetails.payment_type === 'Cheque',
                                        'bg-emerald-50 text-emerald-700 border-emerald-200': salesDetails.payment_type === 'Bank Deposit',
                                        'bg-sky-50 text-sky-700 border-sky-200': salesDetails.payment_type === 'Bank Transfer',
                                        'bg-blue-50 text-blue-700 border-blue-200': salesDetails.payment_type === 'Card',
                                        'bg-pink-50 text-pink-700 border-pink-200': salesDetails.payment_type === 'Mobile Banking',
                                        'bg-gray-50 text-gray-700 border-gray-300': salesDetails.payment_type === 'Other'
                                    }"
                                >
                                    {{ salesDetails.payment_type }}
                                </span>
                            </div>

                            <!-- Bank Info -->
                            <div
                                v-if="['Card','Bank Deposit','Cheque'].includes(salesDetails.payment_type)"
                                class="space-y-3"
                            >
                                <div>
                                    <p class="text-xs text-gray-500">Bank Name</p>
                                    <p class="text-sm font-medium text-gray-900">
                                        {{ salesDetails.bank?.bank_name ?? '-' }}
                                    </p>
                                </div>

                                <div>
                                    <p class="text-xs text-gray-500">Branch Name</p>
                                    <p class="text-sm font-medium text-gray-900">
                                        {{ salesDetails.branch?.name ?? '-' }} ({{ salesDetails.branch?.account_holder_type ?? '-' }})
                                    </p>
                                </div>

                                <div>
                                    <p class="text-xs text-gray-500">Account No</p>
                                    <p class="text-sm font-medium text-gray-900">
                                        {{ salesDetails.branch?.account_type ?? '-' }}-{{ salesDetails.account_no ?? '-' }}
                                    </p>
                                </div>
                            </div>

                            <!-- Mobile Bank Info -->
                            <div
                                v-if="salesDetails.payment_type ==='Mobile Banking'"
                                class="space-y-3"
                            >
                                <div>
                                    <p class="text-xs text-gray-500">Mobile Banking Name</p>
                                    <p class="text-sm font-medium text-gray-900">
                                        {{ salesDetails.mobile_bank?.bank_name ?? '-' }}
                                    </p>
                                </div>

                                <div>
                                    <p class="text-xs text-gray-500">Mobile Account No</p>
                                    <p class="text-sm font-medium text-gray-900">
                                        {{ salesDetails.mobile_account?.bank_account_no ?? '-' }}
                                    </p>
                                </div>

                                <div>
                                    <p class="text-xs text-gray-500">Account Type</p>
                                    <p class="text-sm font-medium text-gray-900">
                                    {{
                                            salesDetails.mobile_account?.account_type === 'MA'
                                                ? 'Merchant'
                                                : salesDetails.mobile_account?.account_type === 'PA'
                                                    ? 'Personal'
                                                    : '-'
                                        }}

                                    </p>
                                </div>
                            </div>
                        </div>

                        <!-- ================= salesDetails INFO ================= -->
                        <div class="bg-white border rounded-xl p-6 shadow-sm space-y-3">
                            <p class="text-sm font-semibold text-indigo-900 border-b pb-2">
                                Sales Information
                            </p>

                            <div>
                                <p class="text-xs text-gray-500">Sales Date</p>
                                <p class="text-sm font-medium text-gray-900">
                                    {{ dayjs(salesDetails.invoice_date).format('DD MMM YYYY') }}
                                </p>
                            </div>
                            <div>
                                <p class="text-xs text-gray-500">Sales Items</p>

                                <span
                                    class="inline-flex mt-1 rounded-full border px-3 py-1 text-xs font-medium"
                                    :class="{
                                        'bg-purple-50 text-purple-700 border-purple-200': salesDetails.item_type === 'Service',
                                        'bg-indigo-50 text-indigo-700 border-indigo-200': salesDetails.item_type === 'Product',
                                    }"
                                >
                                    {{ salesDetails.item_type }}
                                </span>

                            </div>

                            <div>
                                <p class="text-xs text-gray-500">Status</p>
                                <span
                                    class="inline-flex mt-1 rounded-full border px-3 py-1 text-xs font-medium"
                                    :class="{
                                        'bg-purple-50 text-purple-700 border-purple-200': salesDetails.status === 'pending',
                                        'bg-indigo-50 text-indigo-700 border-indigo-200': salesDetails.status === 'paid',
                                        'bg-emerald-50 text-emerald-700 border-emerald-200': salesDetails.status === 'partial'
                                    }"
                                >
                                    {{ salesDetails.status.toUpperCase() }}
                                </span>
                            </div>
                        </div>
                    </div>

                </div>

                <!-- ================= RIGHT SIDE TOTAL CARD ================= -->
                <div class=" bg-white border rounded-xl p-6 shadow-sm
                            text-white rounded-xl p-6 shadow flex flex-col justify-between">

                    <div>
                        <p class="text-sm font-semibold text-indigo-900 border-b pb-2">
                            Journal Information
                            </p>
                            <p class="text-gray-900"><span class="font-semibold">Voucher No:</span> {{ journal.voucher_no }}</p>
                            <p class="text-gray-900"><span class="font-semibold">Date:</span> {{ dayjs(journal.transaction_date).format('DD MMM YYYY') }}</p>
                            <p class="text-gray-900"><span class="font-semibold">Type:</span>
                                <span class="inline-flex mt-1 rounded-full border px-3 py-1 text-xs font-medium ml-1" :class="{
                                            'border-blue-200 bg-blue-50 text-blue-700': journal.transaction_type === 'sale',
                                            'border-purple-200 bg-purple-50 text-purple-700': journal.transaction_type === 'purchase',
                                            'border-green-200 bg-green-50 text-green-700': journal.transaction_type === 'receipt',
                                            'border-red-200 bg-red-50 text-red-700': journal.transaction_type === 'payment',
                                            'border-orange-200 bg-orange-50 text-orange-700': journal.transaction_type === 'approved'
                                        }"> {{ transactionTypeCycleLabel(journal.transaction_type) }}</span>
                            </p>
                            <p class="text-gray-900"><span class="font-semibold">Description:</span> {{ journal.description ?? '-' }}</p>
                    </div>
                </div>

            </div>

            <!-- ITEMS TABLE -->
             <div class="mt-6">
                <h2 class="text-xl font-bold text-gray-800 tracking-wide">
                    📦 Item / Service Details
                </h2>
            </div>
            <div class="bg-white border rounded-xl shadow-sm overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="bg-blue-900 text-white">
                        <tr>
                            <th class="px-4 py-3 text-left">SL</th>
                            <th class="px-4 py-3 text-left">Item Description</th>
                            <th class="px-4 py-3 text-right">Qty</th>
                            <th class="px-4 py-3 text-right">Unit Price</th>
                            <th class="px-4 py-3 text-right">Amount</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y">
                        <tr
                            v-for="(item, index) in salesDetails.items_details"
                            :key="item.id"
                            class="hover:bg-gray-50"
                        >
                            <td class="px-4 py-3 text-black">{{ index + 1 }}</td>
                            <td class="px-4 py-3 font-medium text-black">
                                {{ item.service?.name ?? '-' }} - {{ item.service?.service_type ?? '-' }} ( {{ billingCycleLabel(item.service?.billing_cycle) }} )

                            </td>
                            <td class="px-4 py-3 text-right text-black">
                                {{ item.quantity }}
                            </td>
                            <td class="px-4 py-3 text-right text-black">
                                {{ item.unit_price }}
                            </td>
                            <td class="px-4 py-3 text-right font-semibold text-black">
                                {{ Number(item.total_price) }}
                            </td>
                        </tr>
                    </tbody>

                    <tfoot class="bg-gray-100">
                        <tr>
                            <td colspan="4" class="px-4 py-1 text-right font-semibold text-gray-800">
                                Sub Total
                            </td>
                            <td class="px-4 py-1 text-right font-bold text-lg text-gray-900">
                                {{ salesDetails.currency }} {{ Number(salesDetails.sub_total) }}
                            </td>
                        </tr>
                        <tr>
                            <td colspan="4" class="px-4 py-1 text-right font-semibold text-gray-800">
                                Vat (%)
                            </td>
                            <td class="px-4 py-1 text-right font-bold text-lg text-gray-900">
                                 {{ Number(salesDetails.vat) }}
                            </td>
                        </tr>
                        <tr>
                            <td colspan="4" class="px-4 py-1 text-right font-semibold text-gray-800">
                                Discount
                            </td>
                            <td class="px-4 py-1 text-right font-bold text-lg text-gray-900">
                                 {{ Number(salesDetails.discount) }}
                            </td>
                        </tr>
                        <!-- Divider -->
                        <tr>
                            <td colspan="5" class="px-4 py-1">
                                <div class="border-t border-dashed border-slate-300"></div>
                            </td>
                        </tr>
                        <tr>
                            <td colspan="4" class="px-4 py-1 text-right font-semibold text-gray-800">
                                Grand Total
                            </td>
                            <td class="px-4 py-1 text-right font-bold text-lg text-gray-900">

                                {{ salesDetails.currency }} {{ Number(salesDetails.total_amount) }}

                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>

            <!-- JOURNAL ENTRIES TABLE -->
            <div class="mt-6">
                <h2 class="text-xl font-bold text-gray-800 tracking-wide">
                    🏦 Accounting Details
                </h2>
            </div>
            <div class="bg-white border rounded-xl shadow-sm overflow-x-auto">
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

                    <tbody class="divide-y">
                    <tr v-for="(detail, index) in journal.details" :key="detail.id" class="hover:bg-gray-50">
                        <td class="px-4 py-3 text-black">{{ index + 1 }}</td>
                        <td class="px-4 py-3 font-medium text-black">{{ detail.account?.account_name ?? '-' }} ({{ detail.account?.account_type ?? '-' }})</td>
                        <td class="px-4 py-3 text-right text-black">{{ Number(detail.debit).toFixed(2) }}</td>
                        <td class="px-4 py-3 text-right text-black">{{ Number(detail.credit).toFixed(2) }}</td>
                        <td class="px-4 py-3 text-black">{{ detail.remarks ?? '-' }}</td>
                    </tr>
                    </tbody>

                    <tfoot class="bg-gray-100 font-semibold">
                    <tr>
                        <td colspan="2" class="px-4 py-4 text-right text-black">Total</td>
                        <td class="px-4 py-4 text-right text-black">{{ formatCurrency(totalDebit) }}</td>
                        <td class="px-4 py-4 text-right text-black">{{ formatCurrency(totalCredit) }}</td>
                        <td class="px-4 py-4"></td>
                    </tr>
                    </tfoot>
                </table>
            </div>

        </div>
    </AppLayout>
</template>
