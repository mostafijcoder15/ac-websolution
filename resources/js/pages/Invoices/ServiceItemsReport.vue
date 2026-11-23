<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue'
import { type BreadcrumbItem } from '@/types'
import { computed, onBeforeUnmount, onMounted, ref } from 'vue'
import { Head, router, useForm } from '@inertiajs/vue3'
import { FileDown } from 'lucide-vue-next'
import flatpickr from 'flatpickr'

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Invoice Wise Items Report', href: '/invoice-wise-service-report' },
]

const props = defineProps({
    invoices: { type: Object, default: () => ({ data: [] }) },
    categories: { type: Array, default: () => [] },
    services: { type: Array, default: () => [] },
    filters: { type: Object, default: () => ({}) },
})

const form = useForm({
    category_id: props.filters?.category_id || '',
    service_id: props.filters?.service_id || '',
    from_date: props.filters?.from_date || '',
    to_date: props.filters?.to_date || '',
    status: props.filters?.status || '',
    search: props.filters?.search || '',
})

const fromDateRef = ref<HTMLInputElement | null>(null)
const toDateRef = ref<HTMLInputElement | null>(null)
let fpFrom: flatpickr.Instance | null = null
let fpTo: flatpickr.Instance | null = null

onMounted(() => {
    fpFrom = flatpickr(fromDateRef.value!, {
        dateFormat: 'd-m-Y',
        defaultDate: form.from_date || null,
        maxDate: 'today',
        onChange: (_, dateStr) => {
            form.from_date = dateStr
            if (fpTo) fpTo.set('minDate', dateStr)
        },
    })

    fpTo = flatpickr(toDateRef.value!, {
        dateFormat: 'd-m-Y',
        defaultDate: form.to_date || null,
        maxDate: 'today',
        minDate: form.from_date || null,
        onChange: (_, dateStr) => {
            form.to_date = dateStr
        },
    })
})

onBeforeUnmount(() => {
    fpFrom?.destroy()
    fpTo?.destroy()
})

const filteredServices = computed(() => {
    if (!form.category_id) return props.services
    return props.services.filter((s: any) => String(s.category_id) === String(form.category_id))
})

// Label like: Domain (Service, Local) / SEO (Product, Provider)
// — item_type and service_type appended only when present
const serviceLabel = (svc: any) => {
    const tags = [svc.item_type, svc.service_type].filter(Boolean)
    return tags.length ? `${svc.name} (${tags.join(', ')})` : svc.name
}

function filter() {
    form.get('/invoice-wise-service-report', { preserveState: true, replace: true })
}

function reset() {
    form.reset()
    fpFrom?.clear()
    fpTo?.clear()
    router.get('/invoice-wise-service-report')
}

function downloadPdf() {
    const params = new URLSearchParams()
    Object.entries(form.data()).forEach(([key, value]) => {
        if (value) params.set(key, String(value))
    })
    window.open(`/invoice-wise-service-report/pdf?${params.toString()}`, '_blank')
}

const fmtAmount = (val: number | string) =>
    new Intl.NumberFormat('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }).format(Number(val || 0))

const fmtQty = (val: number | string) => {
    const n = Number(val || 0)
    return Number.isInteger(n) ? String(n) : n.toFixed(2)
}

const formatDate = (date: string) => {
    if (!date) return '—'
    const d = new Date(date)
    if (Number.isNaN(d.getTime())) return date
    const dd = String(d.getDate()).padStart(2, '0')
    const mm = String(d.getMonth() + 1).padStart(2, '0')
    const yyyy = d.getFullYear()
    return `${dd}-${mm}-${yyyy}`
}
</script>

<template>
    <Head title="Invoice Wise Service Item Report" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-4 overflow-x-auto rounded-xl p-4">
            <!-- Filter -->
            <div class="bg-gray-200 shadow rounded-lg mb-2">
                <div class="p-4">
                    <div class="flex justify-between items-center mb-3">
                        <h6 class="text-gray-900 font-semibold flex items-center">
                            <i class="bi bi-funnel me-1 mr-1"></i> Filter
                        </h6>
                    </div>

                    <form @submit.prevent="filter" class="space-y-6">
                        <div class="grid grid-cols-1 md:grid-cols-12 gap-3 items-end">
                            <div class="md:col-span-3">
                                <label class="block text-xs font-semibold text-gray-700 mb-1">Search Invoice / Client</label>
                                <input
                                    v-model="form.search"
                                    type="text"
                                    placeholder="Invoice No / Client"
                                    class="w-full rounded-md border border-indigo-200 bg-white px-3 py-2 text-sm text-gray-900 focus:border-indigo-500 focus:ring-1 focus:ring-indigo-50"
                                />
                            </div>

                            <div class="md:col-span-2">
                                <label class="block text-xs font-semibold text-gray-700 mb-1">Category</label>
                                <select
                                    v-model="form.category_id"
                                    class="w-full bg-white border border-indigo-200 text-gray-900 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm py-2 px-3 text-sm"
                                    @change="form.service_id = ''"
                                >
                                    <option value="">All Categories</option>
                                    <option v-for="cat in categories" :key="cat.id" :value="cat.id">{{ cat.name }}</option>
                                </select>
                            </div>

                            <div class="md:col-span-2">
                                <label class="block text-xs font-semibold text-gray-700 mb-1">Service / Item</label>
                                <select
                                    v-model="form.service_id"
                                    class="w-full bg-white border border-indigo-200 text-gray-900 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm py-2 px-3 text-sm"
                                >
                                    <option value="">All Services</option>
                                    <option v-for="svc in filteredServices" :key="svc.id" :value="svc.id">
                                        {{ serviceLabel(svc) }}
                                    </option>
                                </select>
                            </div>

                            <div class="md:col-span-2">
                                <label class="block text-xs font-semibold text-gray-700 mb-1">From Date</label>
                                <input
                                    ref="fromDateRef"
                                    type="text"
                                    placeholder="Select from date"
                                    class="w-full rounded-md border border-indigo-200 bg-white px-3 py-2 text-sm text-gray-900 focus:border-indigo-500 focus:ring-1 focus:ring-indigo-50"
                                />
                            </div>

                            <div class="md:col-span-2">
                                <label class="block text-xs font-semibold text-gray-700 mb-1">To Date</label>
                                <input
                                    ref="toDateRef"
                                    type="text"
                                    placeholder="Select to date"
                                    class="w-full rounded-md border border-indigo-200 bg-white px-3 py-2 text-sm text-gray-900 focus:border-indigo-500 focus:ring-1 focus:ring-indigo-50"
                                />
                            </div>

                            <div class="md:col-span-1">
                                <label class="block text-xs font-semibold text-gray-700 mb-1">Status</label>
                                <select
                                    v-model="form.status"
                                    class="w-full bg-white border border-indigo-200 text-gray-900 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm py-2 px-3 text-sm"
                                >
                                    <option value="">All</option>
                                    <option value="draft">Draft</option>
                                    <option value="sent">Sent</option>
                                    <option value="paid">Paid</option>
                                    <option value="partial">Partial</option>
                                    <option value="overdue">Overdue</option>
                                    <option value="cancelled">Cancelled</option>
                                </select>
                            </div>
                        </div>

                        <div class="flex gap-2">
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
                    </form>
                </div>
            </div>

            <!-- Title + PDF -->
            <div class="flex w-full items-center mt-2 mb-1">
                <h2 class="text-xl font-bold text-gray-800 tracking-wide">
                    Invoice Wise Items Report
                </h2>
                <div class="ml-auto flex gap-2">
                    <button
                        type="button"
                        @click="downloadPdf"
                        class="inline-flex items-center gap-1.5 px-4 py-2 bg-green-600 text-white text-sm font-semibold rounded-lg shadow hover:bg-green-700 transition"
                    >
                        <FileDown class="w-4 h-4" /> PDF
                    </button>
                </div>
            </div>

            <!-- Invoice-wise groups -->
            <div v-if="!invoices.data || invoices.data.length === 0" class="rounded-xl border border-gray-200 bg-white shadow-sm p-8 text-center text-red-600 font-medium">
                ⚠️ No data found
            </div>

            <div v-for="invoice in invoices.data" :key="invoice.id" class="overflow-x-auto rounded-xl border border-gray-200 bg-white shadow-sm">
                <div class="bg-blue-900 text-white px-4 py-2.5 flex flex-wrap items-center justify-between gap-2">
                    <div class="font-semibold text-sm">
                        {{ invoice.invoice_no }}
                        <span class="font-normal text-blue-100">({{ invoice.client_name }})</span>
                    </div>
                    <div class="text-xs text-blue-100">
                        {{ formatDate(invoice.invoice_date) }}
                        · {{ invoice.currency }}
                        · {{ invoice.status ? invoice.status.charAt(0).toUpperCase() + invoice.status.slice(1) : '—' }}
                    </div>
                </div>
                <div
                    v-if="invoice.description"
                    class="border-b border-gray-200 bg-gray-50 px-4 py-2 text-sm text-gray-700"
                >
                    <span class="font-semibold text-gray-800">Description:</span>
                    {{ invoice.description }}
                </div>

                <table class="min-w-full border-collapse text-left text-sm">
                    <thead class="bg-gray-100 text-gray-700 text-xs uppercase">
                        <tr>
                            <th class="px-4 py-2 border">Category</th>
                            <th class="px-4 py-2 border">Items</th>
                            <th class="px-4 py-2 border text-center">Qty</th>
                            <th class="px-4 py-2 border">Remarks</th>
                            <th class="px-4 py-2 border text-right">Total Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="item in invoice.items" :key="item.id" class="hover:bg-gray-50">
                            <td class="px-4 py-2 border text-gray-800">{{ item.category }}</td>
                            <td class="px-4 py-2 border text-gray-800">{{ item.item }}</td>
                            <td class="px-4 py-2 border text-center text-gray-800">{{ fmtQty(item.quantity) }}</td>
                            <td class="px-4 py-2 border text-gray-600">{{ item.remarks || '—' }}</td>
                            <td class="px-4 py-2 border text-right font-semibold text-green-700">{{ fmtAmount(item.total_amount) }}</td>
                        </tr>
                        <tr v-if="!invoice.items?.length">
                            <td colspan="5" class="px-4 py-4 text-center text-gray-400 border">No items</td>
                        </tr>
                    </tbody>
                    <tfoot v-if="invoice.items?.length">
                        <tr class="bg-gray-50">
                            <td colspan="4" class="px-4 py-2 border text-right text-gray-700 font-semibold">Sub Total</td>
                            <td class="px-4 py-2 border text-right text-gray-900">{{ invoice.currency }} {{ fmtAmount(invoice.sub_total) }}</td>
                        </tr>
                        <tr v-if="Number(invoice.vat) > 0" class="bg-gray-50">
                            <td colspan="4" class="px-4 py-2 border text-right text-gray-700 font-semibold">VAT</td>
                            <td class="px-4 py-2 border text-right text-gray-900">{{ invoice.currency }} {{ fmtAmount(invoice.vat) }}</td>
                        </tr>
                        <tr v-if="Number(invoice.discount) > 0" class="bg-gray-50">
                            <td colspan="4" class="px-4 py-2 border text-right text-gray-700 font-semibold">Discount</td>
                            <td class="px-4 py-2 border text-right text-gray-900">{{ invoice.currency }} {{ fmtAmount(invoice.discount) }}</td>
                        </tr>
                        <tr class="bg-blue-50 font-semibold">
                            <td colspan="4" class="px-4 py-2 border text-right text-gray-800">Grand Total</td>
                            <td class="px-4 py-2 border text-right text-green-800">{{ invoice.currency }} {{ fmtAmount(invoice.grand_total) }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>

            <!-- Pagination -->
            <div v-if="invoices.last_page > 1" class="mt-2 flex justify-center gap-1 flex-wrap">
                <template v-for="link in invoices.links" :key="link.label">
                    <button
                        v-if="link.url"
                        type="button"
                        class="px-3 py-1 rounded border text-sm"
                        :class="link.active
                            ? 'bg-blue-900 text-white border-blue-900'
                            : 'text-gray-600 border-gray-200 hover:bg-gray-50'"
                        @click="router.get(link.url, {}, { preserveState: true, preserveScroll: true })"
                        v-html="link.label"
                    />
                    <span v-else class="px-3 py-1 text-gray-400 text-sm" v-html="link.label" />
                </template>
            </div>
        </div>
    </AppLayout>
</template>
