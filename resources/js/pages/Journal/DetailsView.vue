<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue'
import { Head, Link } from '@inertiajs/vue3'
import { type BreadcrumbItem } from '@/types'
import { computed } from 'vue'
import dayjs from 'dayjs'

interface Detail {
  id: number
  debit: number | string
  credit: number | string
  remarks?: string
  account?: { name: string }
}

const props = defineProps<{
     journal: {
        details: Detail[]
    }
}>()

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Journal', href: '/journal-entries' },
    { title: 'Details', href: '' },
]

// Dynamic totals
const totalDebit = computed(() =>
  props.journal.details.reduce((sum, d) => sum + Number(d.debit || 0), 0)
)

const totalCredit = computed(() =>
  props.journal.details.reduce((sum, d) => sum + Number(d.credit || 0), 0)
)


// Format currency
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

// Print function
const printPage = () => window.print()



</script>

<template>
    <Head title="Journal Details" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <!-- FULL WIDTH WRAPPER -->
        <div class="w-full px-6 py-4 space-y-6">
            <!-- HEADER BAR -->
            <div class="flex justify-between items-center bg-blue-900 text-white rounded-xl px-6 py-4 shadow">
                <div>
                    <h1 class="text-xl font-semibold">Journal Entry Details</h1>
                    <p class="text-sm opacity-80">
                    Voucher No: {{ journal.voucher_no }}
                    </p>
                </div>
                <div class="flex gap-2">
                    <Link href="/journal-entries">
                    <button class="px-4 py-2 bg-white/10 hover:bg-white/20 rounded-lg text-sm">
                        Back
                    </button>
                    </Link>

                    <a :href="`/journal-entries/details-pdf/${journal.id}`"
                       target="_blank"
                       class="px-4 py-2 bg-orange-500 hover:bg-orange-600 rounded-lg text-sm font-medium text-white transition">
                        ⬇ PDF
                    </a>

                    <Link :href="`/journal-entries/edit/${journal.id}`">
                    <button class="px-4 py-2 bg-green-600 hover:bg-green-700 rounded-lg text-sm font-medium">
                        Edit Journal
                    </button>
                    </Link>

                    <!-- <button @click="printPage"
                    class="px-4 py-2 bg-blue-600 hover:bg-blue-700 rounded-lg text-sm font-medium">
                    Print
                    </button> -->
                </div>
            </div>
            <!-- INFO GRID -->
            <div class="grid grid-cols-1 xl:grid-cols-4 gap-6">
                <!-- LEFT: Company Info & Journal Info -->
                <div class="xl:col-span-3 space-y-6">

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">

                    <!-- Company Info -->
                    <div class="bg-white border rounded-xl p-6 shadow-sm space-y-3">
                        <p class="text-sm font-semibold text-indigo-900 border-b pb-2">
                        Company Information
                        </p>
                        <p class="text-sm font-medium text-gray-900">Web Solution It Ltd</p>
                        <p class="text-xs text-gray-900">Anarkoli Super Market (4th Floor) <br> Shop No-49, Siddeswari<br> Dhaka-1217</p>
                        <p class="text-xs text-gray-900">Phone: 01813672677, 01886942735</p>
                        <p class="text-xs text-gray-900">Email: websolutioninfo24@gmail.com</p>
                    </div>

                    <!-- Journal Info -->
                    <div class="bg-white border rounded-xl p-6 shadow-sm space-y-3">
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
                <!-- RIGHT: Total / Summary Card -->
                <div class="bg-gradient-to-br from-green-600 to-emerald-600
                            text-white rounded-xl p-6 shadow flex flex-col justify-between">
                    <div>
                    <p class="text-sm opacity-80">Total Debit</p>
                    <p class="text-2xl font-bold mt-1">{{ formatCurrency(totalDebit) }}</p>

                    <p class="text-sm opacity-80 mt-3">Total Credit</p>
                    <p class="text-2xl font-bold mt-1">{{ formatCurrency(totalCredit) }}</p>
                    </div>
                </div>
            </div>
            <!-- JOURNAL ENTRIES TABLE -->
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
                        <td class="px-4 py-3 font-medium text-black">{{ detail.account?.account_name ?? '-' }}</td>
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
