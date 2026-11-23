<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue'
import { type BreadcrumbItem } from '@/types'
import { computed, onBeforeUnmount, onMounted, ref } from 'vue'
import { Head, router, useForm } from '@inertiajs/vue3'
import { FileDown } from 'lucide-vue-next'
import flatpickr from 'flatpickr'

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Items Report', href: '/service-report' },
]

const props = defineProps({
    groups: { type: Array, default: () => [] },
    grandTotal: { type: [Number, String], default: 0 },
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

function filter() {
    form.get('/service-report', { preserveState: true, replace: true })
}

function reset() {
    form.reset()
    fpFrom?.clear()
    fpTo?.clear()
    router.get('/service-report')
}

function downloadPdf() {
    const params = new URLSearchParams()
    Object.entries(form.data()).forEach(([key, value]) => {
        if (value) params.set(key, String(value))
    })
    window.open(`/service-report/pdf?${params.toString()}`, '_blank')
}

const fmtAmount = (val: number | string) =>
    new Intl.NumberFormat('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }).format(Number(val || 0))
</script>

<template>
    <Head title="Service Report" />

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

                            <div class="md:col-span-3">
                                <label class="block text-xs font-semibold text-gray-700 mb-1">Service / Item</label>
                                <select
                                    v-model="form.service_id"
                                    class="w-full bg-white border border-indigo-200 text-gray-900 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm py-2 px-3 text-sm"
                                >
                                    <option value="">All Items</option>
                                    <option v-for="svc in filteredServices" :key="svc.id" :value="svc.id">
                                        {{ svc.name }}{{ svc.service_type ? ` (${svc.service_type})` : '' }}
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

                            <div class="md:col-span-2">
                                <label class="block text-xs font-semibold text-gray-700 mb-1">Status</label>
                                <select
                                    v-model="form.status"
                                    class="w-full bg-white border border-indigo-200 text-gray-900 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm py-2 px-3 text-sm"
                                >
                                    <option value="">All (excl. Cancelled)</option>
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
                    Items Report
                </h2>
                <div class="ml-auto flex gap-2">
                    <button
                        type="button"
                        @click="downloadPdf"
                        class="inline-flex items-center gap-1.5 px-4 py-2 bg-green-600 text-white text-sm font-semibold rounded-lg shadow hover:bg-green-700 transition"
                    >
                        <FileDown class="w-4 h-4" /> Download PDF
                    </button>
                </div>
            </div>

            <!-- Category grouped table -->
            <div class="overflow-x-auto rounded-xl border border-gray-200 bg-white shadow-sm">
                <table class="min-w-full border-collapse text-left text-sm">
                    <thead class="sticky top-0 bg-blue-900 text-gray-100">
                        <tr>
                            <th class="px-4 py-2 border w-1/2">Category / Item</th>
                            <th class="px-4 py-2 border text-right">Total Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                        <template v-if="!groups.length">
                            <tr>
                                <td colspan="2" class="text-center py-8 text-red-600 font-medium">
                                    ⚠️ No data found
                                </td>
                            </tr>
                        </template>

                        <template v-for="group in groups" :key="group.category">
                            <tr class="bg-blue-50">
                                <td class="px-4 py-2 border font-bold text-blue-900" colspan="2">
                                    {{ group.category }}
                                </td>
                            </tr>
                            <tr
                                v-for="item in group.items"
                                :key="item.service_id"
                                class="hover:bg-gray-50"
                            >
                                <td class="px-4 py-2 border text-gray-800 pl-10">
                                    {{ item.item }}{{ item.service_type ? ` (${item.service_type})` : '' }}
                                </td>
                                <td class="px-4 py-2 border text-right font-semibold text-green-700">
                                    {{ fmtAmount(item.total_amount) }}
                                </td>
                            </tr>
                            <tr class="bg-gray-50">
                                <td class="px-4 py-2 border text-right font-semibold text-gray-700">
                                    {{ group.category }} Total
                                </td>
                                <td class="px-4 py-2 border text-right font-bold text-gray-900">
                                    {{ fmtAmount(group.category_total) }}
                                </td>
                            </tr>
                        </template>
                    </tbody>
                    <tfoot v-if="groups.length">
                        <tr class="bg-blue-900 text-white font-bold">
                            <td class="px-4 py-2 border text-right">Grand Total</td>
                            <td class="px-4 py-2 border text-right">{{ fmtAmount(grandTotal) }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </AppLayout>
</template>
