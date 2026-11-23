<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue'
import { Head, Link } from '@inertiajs/vue3'
import { type BreadcrumbItem } from '@/types'
import dayjs from 'dayjs'

const props = defineProps<{
    voucher: {
        id: number
        voucher_no: string
        voucher_date: string
        amount: number | string
        description?: string | null
        from_account?: { account_code: string; account_name: string }
        to_account?: { account_code: string; account_name: string }
    }
}>()

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Contra Vouchers', href: '/contra' },
    { title: 'Details', href: '' },
]

const formatCurrency = (value: number) =>
    new Intl.NumberFormat('en-BD', { style: 'currency', currency: 'BDT', minimumFractionDigits: 2 }).format(value || 0)
</script>

<template>
    <Head title="Contra Voucher Details" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="w-full px-6 py-4 space-y-6">
            <div class="flex justify-between items-center bg-blue-900 text-white rounded-xl px-6 py-4 shadow">
                <div>
                    <h1 class="text-xl font-semibold">Contra Voucher Details</h1>
                    <p class="text-sm opacity-80">Voucher No: {{ voucher.voucher_no }}</p>
                </div>
                <div class="flex gap-2">
                    <Link href="/contra">
                        <button class="px-4 py-2 bg-white/10 hover:bg-white/20 rounded-lg text-sm">Back</button>
                    </Link>
                    <a
                        :href="`/contra/details-pdf/${voucher.id}`"
                        target="_blank"
                        class="px-4 py-2 bg-orange-500 hover:bg-orange-600 rounded-lg text-sm font-medium text-white"
                    >
                        PDF
                    </a>
                    <Link :href="`/contra/edit/${voucher.id}`">
                        <button class="px-4 py-2 bg-green-600 hover:bg-green-700 rounded-lg text-sm font-medium">Edit</button>
                    </Link>
                </div>
            </div>

            <div class="grid grid-cols-1 xl:grid-cols-4 gap-6">
                <div class="xl:col-span-3 space-y-6">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div class="bg-white border rounded-xl p-6 shadow-sm space-y-3">
                            <p class="text-sm font-semibold text-indigo-900 border-b pb-2">Transfer Information</p>
                            <p class="text-gray-900"><span class="font-semibold">Voucher No:</span> {{ voucher.voucher_no }}</p>
                            <p class="text-gray-900"><span class="font-semibold">Date:</span> {{ dayjs(voucher.voucher_date).format('DD MMM YYYY') }}</p>
                            <p class="text-gray-900"><span class="font-semibold">Description:</span> {{ voucher.description ?? '—' }}</p>
                        </div>

                        <div class="bg-white border rounded-xl p-6 shadow-sm space-y-3">
                            <p class="text-sm font-semibold text-indigo-900 border-b pb-2">Account Transfer</p>
                            <p class="text-gray-900">
                                <span class="font-semibold">From (Credit):</span>
                                {{ voucher.from_account?.account_code }} — {{ voucher.from_account?.account_name }}
                            </p>
                            <p class="text-gray-900">
                                <span class="font-semibold">To (Debit):</span>
                                {{ voucher.to_account?.account_code }} — {{ voucher.to_account?.account_name }}
                            </p>
                        </div>
                    </div>
                </div>

                <div class="bg-gradient-to-br from-green-600 to-emerald-600 text-white rounded-xl p-6 shadow flex flex-col justify-between">
                    <div>
                        <p class="text-sm opacity-80">Transfer Amount</p>
                        <p class="text-2xl font-bold mt-1">{{ formatCurrency(Number(voucher.amount)) }}</p>
                    </div>
                </div>
            </div>

            <div class="bg-white border rounded-xl shadow-sm overflow-x-auto">
                <div class="px-6 py-4 border-b">
                    <h3 class="font-semibold text-indigo-900">
                        Contra Voucher Accounting Entries (Debit / Credit)
                    </h3>
                </div>
                <table class="min-w-full text-sm">
                    <thead class="bg-blue-900 text-white">
                        <tr>
                            <th class="px-4 py-3 text-left">#</th>
                            <th class="px-4 py-3 text-left">Account</th>
                            <th class="px-4 py-3 text-right">Debit (Dr)</th>
                            <th class="px-4 py-3 text-right">Credit (Cr)</th>
                            <th class="px-4 py-3 text-left">Remarks</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        <tr class="hover:bg-gray-50">
                            <td class="px-4 py-3 text-black">1</td>
                            <td class="px-4 py-3 font-medium text-black">
                                {{ voucher.to_account ? `${voucher.to_account.account_code} — ${voucher.to_account.account_name}` : '—' }}
                            </td>
                            <td class="px-4 py-3 text-right font-semibold text-green-700">{{ Number(voucher.amount).toFixed(2) }}</td>
                            <td class="px-4 py-3 text-right text-gray-400">—</td>
                            <td class="px-4 py-3 text-gray-600">Transfer received (Debit)</td>
                        </tr>
                        <tr class="hover:bg-gray-50">
                            <td class="px-4 py-3 text-black">2</td>
                            <td class="px-4 py-3 font-medium text-black">
                                {{ voucher.from_account ? `${voucher.from_account.account_code} — ${voucher.from_account.account_name}` : '—' }}
                            </td>
                            <td class="px-4 py-3 text-right text-gray-400">—</td>
                            <td class="px-4 py-3 text-right font-semibold text-red-700">{{ Number(voucher.amount).toFixed(2) }}</td>
                            <td class="px-4 py-3 text-gray-600">Transfer paid (Credit)</td>
                        </tr>
                    </tbody>
                    <tfoot class="bg-gray-100 font-semibold">
                        <tr>
                            <td colspan="2" class="px-4 py-4 text-right text-black">Total</td>
                            <td class="px-4 py-4 text-right text-black">{{ formatCurrency(Number(voucher.amount)) }}</td>
                            <td class="px-4 py-4 text-right text-black">{{ formatCurrency(Number(voucher.amount)) }}</td>
                            <td class="px-4 py-4 text-green-700 text-sm">Balanced ✓</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </AppLayout>
</template>
