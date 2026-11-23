<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
//import { invoice } from '@/routes';
import { computed } from 'vue'
import { type BreadcrumbItem } from '@/types';
import { Head, Link} from '@inertiajs/vue3';
import { Edit} from 'lucide-vue-next'
import dayjs from "dayjs";

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Invoice Details',
        href: '/invoice',
    },
];

const props = defineProps<{
    invoice: any
}>()

const billingCycleLabel = (cycle) => {
  if (cycle === 'one_time') return 'One Time'
  if (cycle === 'yearly') return 'Yearly'
  if (cycle === 'monthly') return 'Monthly'
  return '-'
}

const billingCurrency = (cycle) => {
  if (cycle === 'BDT') return '৳'
  if (cycle === 'USD') return '$'
  return '-'
}

const totalPaid = computed(() => {
  return props.invoice?.paid_amount || 0
})

const dueAmount = computed(() => {
  return props.invoice?.due_amount || 0
})

const paymentStatus = computed(() => {
  const due = Number(dueAmount.value)

  if (props.invoice?.status === 'draft') {
    return {
      text: 'Awaiting for Approve',
      class: 'bg-indigo-100 text-indigo-800 ring-1 ring-indigo-200'
    }
  }

  if (props.invoice?.status === 'approved' && Number(props.invoice?.payments?.length || 0) === 0 && due > 0) {
    return {
      text: 'Approved — Unpaid',
      class: 'bg-indigo-100 text-indigo-800 ring-1 ring-indigo-200'
    }
  }

  if (due <= 0) {
    return {
      text: 'Fully Paid',
      class: 'bg-green-100 text-green-800 ring-1 ring-green-200'
    }
  }

  if (due > 0 && due < Number(props.invoice?.total_amount || 0)) {
    return {
      text: 'Partially Paid',
      class: 'bg-yellow-100 text-yellow-800 ring-1 ring-yellow-200'
    }
  }

  if (
    props.invoice?.due_date &&
    new Date(props.invoice.due_date) < new Date()
  ) {
    return {
      text: 'Overdue',
      class: 'bg-red-100 text-red-800 ring-1 ring-red-200'
    }
  }

  return {
    text: 'Unpaid',
    class: 'bg-gray-100 text-gray-800 ring-1 ring-gray-200'
  }
})

const subtotal = computed(() => {
  if (!props.invoice.item_details) return 0;

  return props.invoice.item_details.reduce((sum, item) => {
    return sum + (Number(item.total_price) || 0);
  }, 0);
});

const vatAmount = computed(() => {
  const vatPercent = Number(props.invoice.vat) || 0;
  return (subtotal.value * vatPercent) / 100;
});

const formatVat = (val) => {
  const num = Number(val || 0)

  return num % 1 === 0
    ? num.toString()        // 5
    : num.toFixed(2)        // 5.50
}

const showBankColumn = computed(() => {
  return props.invoice?.payments.some(pay =>
    ['Card', 'Bank Deposit', 'Bank Transfer', 'Cheque', 'Mobile Banking', 'Remittance']
      .includes(pay.payment_method)
  )
})

</script>

<template>
    <Head title="Invoice Details" />

    <AppLayout :breadcrumbs="breadcrumbs">

        <div class="flex h-full flex-1 flex-col gap-6 overflow-x-auto rounded-xl bg-gray-50/60 p-6">

            <!-- Back to list -->
            <div class="flex w-full items-center">
                <div class="ml-auto flex gap-2">
                    <Link href="/invoice">
                        <button class="h-10 rounded-lg bg-red-600 px-5 py-2 font-semibold text-white shadow hover:bg-blue-900">
                            Back
                        </button>
                    </Link>
                </div>
            </div>

            <!-- Header -->
            <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
                <div class="flex flex-col justify-between gap-6 sm:flex-row sm:items-start">
                    <div class="flex flex-col items-start gap-4">
                        <!-- Logo -->
                        <img
                            src="/img/logo.png"
                            alt="Company Logo"
                            class="h-16 w-50 object-contain"
                        />

                        <!-- Company Info -->
                        <div>
                            <h1
                                class="text-[16px] text-[#4a627a] font-semibold mb-2 tracking-wide"
                            >
                                Your Trusted IT Partner
                            </h1>

                            <p class="text-sm text-gray-600 leading-relaxed">
                                Shop #49, Anarkoli Super Market (4th Floor),
                                Siddeswari, Dhaka-1217
                            </p>

                            <p class="text-sm text-gray-600">
                                +880 1813672677
                            </p>

                            <p class="text-sm text-gray-600">
                                websolutioninfo24@gmail.com
                            </p>
                        </div>

                    </div>

                    <div class="text-right">
                        <h2 class="text-4xl font-extrabold tracking-tight text-blue-900">
                            INVOICE
                        </h2>

                        <p class="mt-3 inline-block rounded-md bg-blue-50 px-3 py-1 text-lg font-semibold text-blue-900">
                            #{{ invoice.invoice_no }}
                        </p>
                    </div>
                </div>
            </div>

            <!-- Bill To + Invoice Details -->
            <div class="grid md:grid-cols-2 gap-4">
                <!-- Bill To Card -->
                <div class="bg-white border border-gray-200 rounded-xl p-5 shadow-sm">
                    <div class="flex items-center mb-4">
                        <div class="w-1 h-5 bg-[#0b3d91] rounded mr-2"></div>
                        <h3 class="text-base font-semibold text-[#0b3d91] uppercase tracking-wide">
                            Bill To
                        </h3>
                    </div>

                    <div class="space-y-1.5 text-sm leading-6">
                        <p class="font-semibold text-gray-900">
                            {{ invoice.client?.name }}
                        </p>

                        <p class="text-gray-600">
                            {{ invoice.client?.address }}
                        </p>

                        <p class="text-gray-600">
                            <span class="font-medium text-gray-700">Email:</span>
                            {{ invoice.client?.email }}
                        </p>

                        <p class="text-gray-600">
                            <span class="font-medium text-gray-700">Phone:</span>
                            {{ invoice.client?.phone }}
                        </p>
                    </div>
                </div>

                <!-- Invoice Details Card -->
                <div class="bg-white border border-gray-200 rounded-xl p-5 shadow-sm">
                    <div class="flex items-center mb-4">
                        <div class="w-1 h-5 bg-[#0b3d91] rounded mr-2"></div>
                        <h3 class="text-base font-semibold text-[#0b3d91] uppercase tracking-wide">
                            Invoice Details
                        </h3>
                    </div>

                    <div class="space-y-2.5 text-sm">

                        <div class="flex justify-between border-b border-gray-100 pb-2">
                            <span class="text-gray-500">Invoice Date</span>
                            <span class="font-medium text-gray-800">
                                {{ dayjs(invoice.invoice_date).format('DD MMM YYYY') }}
                            </span>
                        </div>

                        <div v-if="invoice.due_date" class="flex justify-between border-b border-gray-100 pb-2">
                            <span class="text-gray-500">Due Date</span>
                            <span class="font-medium text-gray-800">
                                {{ dayjs(invoice.due_date).format('DD MMM YYYY') }}
                            </span>
                        </div>

                        <div class="flex justify-between items-center border-b border-gray-100 pb-2">
                            <span class="text-gray-500">Status</span>

                            <span
                                class="px-2.5 py-1 rounded-full text-[11px] font-semibold"
                                :class="paymentStatus.class"
                            >
                                {{ paymentStatus.text }}
                            </span>
                        </div>

                        <div class="flex justify-between items-start gap-4">
                            <span class="text-gray-500 shrink-0">Notes</span>

                            <span class="font-medium text-gray-800 text-right">
                                {{ invoice.notes || '-' }}
                            </span>
                        </div>

                    </div>
                </div>

            </div>

            <!-- Summary -->
             <div class="grid md:grid-cols-3 gap-4">

                <div class="bg-blue-50 rounded-xl p-4 text-center border border-blue-100 shadow-sm">
                    <p class="text-blue-600 text-xs font-semibold uppercase tracking-wider">
                        Total Amount
                    </p>

                    <p class="text-2xl font-bold text-blue-800 mt-1.5">
                        {{ billingCurrency(invoice?.currency) }}
                        {{ parseFloat(invoice?.total_amount || 0).toFixed(2) }}
                    </p>
                </div>

                <div class="bg-green-50 rounded-xl p-4 text-center border border-green-100 shadow-sm">
                    <p class="text-green-600 text-xs font-semibold uppercase tracking-wider">
                        Total Paid
                    </p>

                    <p class="text-2xl font-bold text-green-800 mt-1.5">
                        {{ billingCurrency(invoice?.currency) }}
                        {{ parseFloat(totalPaid).toFixed(2) }}
                    </p>
                </div>

                <div class="bg-red-50 rounded-xl p-4 text-center border border-red-100 shadow-sm">
                    <p class="text-red-600 text-xs font-semibold uppercase tracking-wider">
                        Due Amount
                    </p>

                    <p class="text-2xl font-bold text-red-800 mt-1.5">
                        {{ billingCurrency(invoice?.currency) }}
                        {{ parseFloat(dueAmount).toFixed(2) }}
                    </p>
                </div>
            </div>

            <!----End header-->

            <div class="flex w-full items-center mt-2 mb-1">
                <h2 class="text-lg font-bold text-gray-800 tracking-wide">
                    📦 Item / Service Details
                </h2>
                <div class="ml-auto flex gap-2">
                    <Link v-if="invoice.status !== 'draft'" :href="`/payment/create/${invoice.id}`" class="text-end">
                    <button
                        class="px-5 py-2 bg-red-600 text-white font-semibold rounded-lg shadow hover:bg-blue-900 transition-colors">
                        Add Receive Payment
                    </button>
                </Link>
                <span v-else class="text-sm font-medium text-gray-500">Awaiting approval — payment disabled</span>
                </div>
            </div>

            <!-- ITEMS TABLE (unchanged) -->

            <div class="bg-white border rounded-xl shadow-sm overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="bg-blue-900 text-white">
                        <tr>
                            <th class="px-4 py-3 border text-left">SL</th>
                            <th class="px-4 py-3 border text-left">Item Description</th>
                            <th class="px-4 py-3 border text-center">Qty</th>
                            <th class="px-4 py-3 border text-right">Unit Price</th>
                            <th class="px-4 py-3 border text-right">Amount</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y">
                        <tr
                            v-for="(item, index) in (invoice.item_details || [])"
                            :key="item.id"
                            class="hover:bg-gray-50"
                        >
                            <td class="px-4 py-3 border text-black">{{ Number(index) + 1 }}</td>
                            <td class="px-4 py-3 border font-medium text-black">
                                {{ item.service?.name ?? '-' }} - {{ item.service?.service_type ?? '-' }} ( {{ billingCycleLabel(item.service?.billing_cycle) }} )
                            </td>
                            <td class="px-4 py-3 border text-center text-black">
                                {{ item.quantity }}
                            </td>
                            <td class="px-4 py-3 border text-right text-black">
                                {{ item.unit_price }}
                            </td>
                            <td class="px-4 py-3 border text-right font-semibold text-black">
                                {{ item.total_price }}
                            </td>
                        </tr>
                    </tbody>

                    <tfoot class="bg-gray-100">
                        <tr class="border" v-if="invoice.vat > 0">
                            <td colspan="4" class="px-4 py-4 text-right font-semibold text-gray-800">
                                VAT
                            </td>
                            <td class="px-4 py-4 text-right font-bold text-lg text-gray-900">
                                <span class="font-normal text-gray-500 text-xs">
                                    ({{ formatVat(invoice.vat) }} %)
                                </span>
                                {{ vatAmount.toFixed(2) }}
                            </td>
                        </tr>

                        <tr class="border" v-if="invoice.discount > 0">
                            <td colspan="4" class="px-4 py-4 text-right font-semibold text-gray-800">
                                Discount
                            </td>
                            <td class="px-4 py-4 text-right font-bold text-lg text-gray-900">
                                {{ invoice.discount }}
                            </td>
                        </tr>
                        <tr class="border">
                            <td colspan="4" class="px-4 py-4 text-right font-semibold text-gray-800">
                                Grand Total
                            </td>
                            <td class="px-4 py-4 text-right font-bold text-lg text-gray-900">
                                {{ billingCurrency(invoice?.currency) }} {{ Number(invoice.total_amount || 0).toFixed(2) }}
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>

            <!-- Payment History (unchanged) -->

            <div class="mt-2 mb-1">
                <h2 class="text-lg font-bold text-gray-800 tracking-wide">
                    📦 Receipt Payment History
                </h2>
            </div>
            <div class="overflow-x-auto rounded-xl border border-gray-200 bg-white shadow-sm">
                <table class="min-w-full border-collapse text-left text-sm">
                    <thead class="sticky top-0 bg-blue-900 text-gray-100 font-bold">
                        <tr>
                            <th class="px-4 py-2 border">Date</th>
                            <th class="px-4 py-2 border text-left">Amount</th>
                            <th class="px-4 py-2 border text-center">Method</th>
                            <th v-if="showBankColumn"  class="px-4 py-2 border">
                                Receipt Details
                            </th>
                            <th class="px-4 py-2 border text-left">Remarks</th>
                            <th class="px-4 py-2 border text-center">Action</th>
                        </tr>
                    </thead>

                    <tbody>
                        <tr v-if="!invoice.payments || invoice.payments.length === 0">
                            <td :colspan="showBankColumn ? 6 : 5" class="text-center py-4 text-red-600 font-medium">
                                ⚠️ No Receipt Payment Yet
                            </td>
                        </tr>
                        <tr v-for="pay in invoice.payments" :key="pay.id" class="hover:bg-gray-50">

                            <td class="px-4 py-2 border text-gray-900">

                                {{ dayjs(pay.payment_date).format('DD-MM-YYYY') }}
                            </td>
                            <td class="px-4 py-2 border text-gray-900 text-right">
                            {{ pay.amount }}
                            </td>
                            <td class="px-4 py-2 border text-gray-900 text-center">
                                <span class="inline-flex mt-1 rounded-full border px-3 py-1 text-xs font-medium" :class="{
                                    'bg-purple-50 text-purple-700 border-purple-200': pay.payment_method === 'Cash',
                                    'bg-indigo-50 text-indigo-700 border-indigo-200': pay.payment_method === 'Cheque',
                                    'bg-emerald-50 text-emerald-700 border-emerald-200': pay.payment_method === 'Bank Deposit',
                                    'border-cyan-200 bg-cyan-50 text-cyan-700': pay.payment_method === 'Bank Transfer',
                                    'bg-blue-50 text-blue-700 border-blue-200': pay.payment_method === 'Card',
                                    'bg-pink-50 text-pink-700 border-pink-200': pay.payment_method === 'Mobile Banking',
                                    'bg-amber-50 text-amber-700 border-amber-200': pay.payment_method === 'Remittance',
                                    'bg-gray-50 text-gray-700 border-gray-300': pay.payment_method === 'Other'
                                }">
                                    {{ pay.payment_method }}
                                </span>
                            </td>

                            <td
                                v-if="showBankColumn"
                                class="px-4 py-2 border"
                            >

                                <!-- Bank -->
                                <!-- [CHANGE-backward-compatible] Remittance shows bank block only when bank_id present (old rows unchanged); new Remittance-Mobile shows mobile block below -->
                                <template v-if="['Card','Bank Deposit','Bank Transfer','Cheque'].includes(pay.payment_method) || (pay.payment_method === 'Remittance' && pay.bank_id)">
                                    <div class="space-y-1">

                                        <div>
                                            <!-- <span class="text-xs text-red-500">Bank:</span> -->
                                            <span class="text-xs text-gray-500">
                                                {{ pay.bank?.bank_name ?? '-' }}
                                            </span>
                                        </div>

                                        <div>
                                            <!-- <span class="text-xs text-red-500">Branch:</span> -->
                                            <span class="text-xs text-gray-500">
                                                {{ pay.branch?.name ?? '-' }}
                                            </span>
                                        </div>

                                        <div>
                                            <!-- <span class="text-xs text-red-500">Account:</span> -->
                                            <span class="text-xs text-gray-500">
                                                {{ pay.account_no ?? '-' }}
                                            </span>
                                        </div>

                                    </div>
                                </template>

                                <!-- Mobile -->
                                <!-- [CHANGE-backward-compatible] also show mobile info for Remittance-Mobile (inferred via mobile_bank_id) -->
                                <template v-if="pay.payment_method === 'Mobile Banking' || (pay.payment_method === 'Remittance' && pay.mobile_bank_id)">

                                    <div class="space-y-1">

                                        <div>
                                            <!-- <span class="text-xs text-red-500">Mobile Bank: </span> -->
                                            <span class="text-xs text-gray-500">
                                                {{ pay.mobile_bank?.bank_name ?? '-' }}
                                            </span>
                                        </div>

                                        <div>
                                            <!-- <span class="text-xs ttext-red-500">Account:</span> -->
                                            <span class="text-xs text-gray-500">
                                                {{ pay.mobile_account?.bank_account_no ?? '-' }}
                                            </span>
                                        </div>

                                    </div>

                                </template>

                            </td>
                            <td class="px-4 py-2 border text-gray-900">{{ pay.notes }}</td>
                            <td class="px-4 py-2 border text-center">
                                <Link :href="`/payment/edit/${pay.id}`">
                                    <button class="text-blue-600 hover:text-green-800 rounded-md border border-blue-200 px-3 py-1.5 text-xs font-medium hover:bg-blue-50">
                                        <Edit class="w-5 h-5" />
                                    </button>
                                </Link>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

        </div>
    </AppLayout>
</template>
