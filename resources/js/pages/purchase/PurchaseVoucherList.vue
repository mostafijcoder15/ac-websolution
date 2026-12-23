<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { create as createPurchase } from '@/routes/purchase';
import { purchase } from '@/routes';
import { type BreadcrumbItem } from '@/types';
import Swal from 'sweetalert2'
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { Edit, Trash2, Eye } from 'lucide-vue-next'
import { computed, ref, onMounted, onBeforeUnmount } from 'vue'
import dayjs from "dayjs";
import flatpickr from 'flatpickr'

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Purchase Voucher List',
        href: purchase().url,
    },
];

const props = defineProps<{
    vouchers: any;
    paymentTypes: Array<string>;
    banks: Array<any>;
    vendors: Array<any>;
    filters: Record<string, string | undefined>;
}>();

const form = useForm({
    voucher_no:   props.filters?.voucher_no   || '',
    date_from:    props.filters?.date_from    || '',
    date_to:      props.filters?.date_to      || '',
    vendor_id:    props.filters?.vendor_id    || '',
    payment_type: props.filters?.payment_type || '',
    status:       props.filters?.status       || '',
    bank_id:      props.filters?.bank_id      || '',
})

const showBankFilter = computed(() => form.payment_type === 'Dual Currency Card (USD)');

const dualCurrencyBanks = computed(() => {
    return (props.banks || []).filter((bank) => {
        const type = bank.currency_type || 'BDT';
        return type === 'Dual Currency (BDT & USD)' || type === 'USD';
    });
});

function onPaymentTypeChange() {
    if (!showBankFilter.value) {
        form.bank_id = '';
    } else if (form.bank_id && !dualCurrencyBanks.value.some((b) => String(b.id) === String(form.bank_id))) {
        form.bank_id = '';
    }
}

function filter() {
    form.get(purchase().url)
}

function resetFilter() {
    form.voucher_no = ''
    form.date_from = ''
    form.date_to = ''
    form.vendor_id = ''
    form.payment_type = ''
    form.status = ''
    form.bank_id = ''
    if (fpFrom) fpFrom.clear()
    if (fpTo) fpTo.clear()
    router.get(purchase().url)
}

function downloadPdf() {
    const params = new URLSearchParams()

    if (form.voucher_no)   params.set('voucher_no',   form.voucher_no)
    if (form.date_from)    params.set('date_from',    form.date_from)
    if (form.date_to)      params.set('date_to',      form.date_to)
    if (form.vendor_id)    params.set('vendor_id',    form.vendor_id)
    if (form.payment_type) params.set('payment_type', form.payment_type)
    if (form.status)       params.set('status',       form.status)
    if (form.bank_id)      params.set('bank_id',      form.bank_id)

    window.open(`/purchase/list-pdf?${params.toString()}`, '_blank')
}

function confirmDelete(id:any) {
  Swal.fire({
    title: 'Are you sure?',
    text: 'This purchase will be permanently deleted!',
    icon: 'warning',
    showCancelButton: true,
    confirmButtonColor: '#e3342f',
    cancelButtonColor: '#6c757d',
    confirmButtonText: 'Yes, delete it!'
  }).then((result) => {
    if (result.isConfirmed) {
      router.delete(`purchase/delete/${id}`, {
        onSuccess: () => {
          Swal.fire('Deleted!', 'The purchase has been deleted.', 'success')
        },
        onError: () => {
          Swal.fire('Error!', 'Something went wrong.', 'error')
        }
      })
    }
  })
}

// Refs for flatpickr
const fromDateRef = ref<HTMLInputElement | null>(null)
const toDateRef = ref<HTMLInputElement | null>(null)
let fpFrom: flatpickr.Instance | null = null
let fpTo: flatpickr.Instance | null = null

onMounted(() => {
  if (!fromDateRef.value || !toDateRef.value) return

  // From Date
  fpFrom = flatpickr(fromDateRef.value, {
    dateFormat: 'd-m-Y',
    defaultDate: form.date_from || undefined,
    onChange: (_, dateStr) => {
      form.date_from = dateStr
      if (fpTo) {
        fpTo.set('minDate', dateStr)
      }
    }
  })

  // To Date
  fpTo = flatpickr(toDateRef.value, {
    dateFormat: 'd-m-Y',
    defaultDate: form.date_to || undefined,
    minDate: form.date_from || undefined,
    onChange: (_, dateStr) => {
      form.date_to = dateStr
    }
  })
})

onBeforeUnmount(() => {
  if (fpFrom) fpFrom.destroy()
  if (fpTo) fpTo.destroy()
})
</script>

<template>
    <Head title="Purchase Voucher List" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-4 overflow-x-auto rounded-xl p-4">

            <!-- Filters -->
            <div class="bg-gray-200 shadow rounded-lg mb-2">
                <div class="p-4">
                    <div class="flex justify-between items-center mb-3">
                        <h6 class="text-gray-900 font-semibold flex items-center">
                            <i class="bi bi-funnel me-1 mr-1"></i> Filter
                        </h6>
                    </div>
                    <form @submit.prevent="filter" class="space-y-3">
                        <div class="grid grid-cols-1 md:grid-cols-4 gap-3 items-end">

                            <!-- Purchase No -->
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 mb-1">Purchase No</label>
                                <input v-model="form.voucher_no"
                                    type="text"
                                    placeholder="Search purchase no..."
                                    class="w-full rounded-md border border-indigo-200 bg-white px-3 py-2
                                    text-sm text-gray-900 focus:border-indigo-500 focus:ring-1 focus:ring-indigo-50"
                                />
                            </div>

                            <!-- From Date -->
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 mb-1">From Date</label>
                                <input
                                    ref="fromDateRef"
                                    type="text"
                                    class="w-full rounded-md border border-indigo-200 bg-white px-3 py-2
                                    text-sm text-gray-900 focus:border-indigo-500 focus:ring-1 focus:ring-indigo-50"
                                    placeholder="Select from date"
                                />
                            </div>

                            <!-- To Date -->
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 mb-1">To Date</label>
                                <input
                                    ref="toDateRef"
                                    type="text"
                                    class="w-full rounded-md border border-indigo-200 bg-white px-3 py-2
                                    text-sm text-gray-900 focus:border-indigo-500 focus:ring-1 focus:ring-indigo-50"
                                    placeholder="Select to date"
                                />
                            </div>

                            <!-- Vendor -->
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 mb-1">Vendor</label>
                                <select v-model="form.vendor_id"
                                    class="w-full bg-color border border-indigo-200 placeholder-gray-400 text-gray-900 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm py-2 px-3"
                                >
                                    <option value="">All Vendors</option>
                                    <option v-for="vendor in (vendors || [])" :key="vendor.id" :value="vendor.id">{{ vendor.name }}</option>
                                </select>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-3 gap-3 items-end">
                            <!-- Payment Type -->
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 mb-1">Payment Type</label>
                                <select v-model="form.payment_type"
                                    @change="onPaymentTypeChange"
                                    class="w-full bg-color border border-indigo-200 placeholder-gray-400 text-gray-900 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm py-2 px-3"
                                >
                                    <option value="">All Types</option>
                                    <option v-for="pt in paymentTypes" :key="pt" :value="pt">{{ pt }}</option>
                                </select>
                            </div>

                            <!-- Bank (for Dual Currency Card USD) -->
                            <div v-if="showBankFilter">
                                <label class="block text-xs font-semibold text-gray-700 mb-1">Bank</label>
                                <select v-model="form.bank_id"
                                    class="w-full bg-color border border-indigo-200 placeholder-gray-400 text-gray-900 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm py-2 px-3"
                                >
                                    <option value="">All Banks</option>
                                    <option v-for="bank in dualCurrencyBanks" :key="bank.id" :value="bank.id">{{ bank.bank_name }}</option>
                                </select>
                            </div>

                            <!-- Status -->
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 mb-1">Status</label>
                                <select v-model="form.status"
                                    class="w-full bg-color border border-indigo-200 placeholder-gray-400 text-gray-900 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm py-2 px-3"
                                >
                                    <option value="">All Status</option>
                                    <option value="pending">Pending</option>
                                    <option value="paid">Paid</option>
                                    <option value="partial">Partial</option>
                                </select>
                            </div>

                        </div>

                        <!-- Buttons -->
                        <div class="flex gap-2">
                                <button
                                    type="submit"
                                    :disabled="form.processing"
                                    class="flex items-center justify-center text-white text-md px-3 py-2 rounded rounded-lg bg-blue-900 px-4 py-2 hover:bg-blue-500"
                                >
                                    <i class="bi bi-search mr-1"></i> Generate
                                </button>
                                <button
                                    type="button"
                                    @click="resetFilter"
                                    class="flex items-center justify-center text-md rounded-lg border border-gray-300 px-4 py-2 text-white-700 bg-red-700 hover:bg-red-400"
                                >
                                    Reset
                                </button>
                        </div>
                    </form>
                </div>
            </div>

            <div class="flex justify-end gap-2">
                <button
                    type="button"
                    @click="downloadPdf"
                    class="inline-flex items-center gap-1.5 px-4 py-2 bg-green-600 text-white text-sm font-semibold rounded-lg shadow hover:bg-green-700 transition"
                >
                    ⬇ PDF
                </button>
                <Link :href="createPurchase().url">
                    <button class="px-5 py-2 bg-red-600 text-white font-semibold rounded-lg shadow hover:bg-blue-900">
                        Add New Purchase
                    </button>
                </Link>
            </div>

            <div class="overflow-x-auto rounded-xl border border-gray-200 bg-white shadow-sm">
                <table class="min-w-full border-collapse text-left text-sm">
                    <thead class="sticky top-0 bg-blue-900 text-gray-100 text-bold">
                        <tr>
                        <th class="px-4 py-2 border">
                            Sl
                        </th>
                        <th class="px-4 py-2 border">Purchase No</th>
                        <th class="px-4 py-2 border">Vendor</th>
                        <th class="px-4 py-2 border">Date</th>
                        <th class="px-4 py-2 border">Items</th>
                        <th class="px-4 py-2 border">Total Payment</th>
                        <th class="px-4 py-2 border">Status</th>
                        <th class="px-4 py-2 border">Payment Type</th>
                        <th class="px-4 py-2 border text-center">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        <tr v-if="!props.vouchers.data || props.vouchers.data.length === 0">
                            <td colspan="9" class="text-center py-4 text-red-600 font-medium">
                               ⚠️ No data found
                            </td>
                        </tr>
                        <!-- Row -->
                        <tr v-for="(voucher,index) in props.vouchers.data" :key="voucher.id" class="hover:bg-gray-50" v-else>
                            <td class="px-4 py-3 border text-gray-900">
                                {{ ((props.vouchers.current_page || 1) - 1) * (props.vouchers.per_page || 40) + index + 1 }}
                            </td>
                            <td class="px-4 py-3 border">
                                <div class="font-medium text-gray-900">{{ voucher.voucher_no }}</div>
                            </td>
                            <td class="px-4 py-2 border">
                                <div class="font-medium text-gray-900">{{ voucher.vendor?.name }}</div>
                            </td>
                            <td class="px-4 py-2 border">
                                <div class="font-medium text-gray-900">{{ dayjs(voucher.voucher_date).format("DD-MM-YYYY") }}</div>
                            </td>
                            <td class="px-4 py-2 border">
                                <div class="font-medium text-gray-900 text-center">{{ voucher.purchase_details_count }}</div>
                            </td>
                            <td class="px-4 py-2 border">
                                <div class="font-medium text-gray-900">{{ voucher.currency }} {{ voucher.dual_currency_amount !== null ? Number(voucher.dual_currency_amount) : Number(voucher.total_amount) }}</div>
                                <div class="font-medium text-gray-900" v-if="voucher.currency === 'USD'">
                                    {{ 'BDT' }} {{ Number(voucher.total_amount_bdt) }}<br>
                                    <template v-if="voucher.exchange_rate !== null && voucher.exchange_rate !== ''">
                                        Exchange Rate <br>{{ Number(voucher.exchange_rate) }} TK
                                    </template>
                                </div>
                            </td>
                            <td class="px-4 py-2 border">
                                <span
                                    class="inline-flex items-center rounded-full border px-2.5 py-1 text-xs font-medium"
                                    :class="voucher.status === 'pending'
                                        ? 'border-purple-200 bg-purple-50 text-purple-700'
                                        :voucher.status === 'paid'
                                        ? 'border-indigo-200 bg-indigo-50 text-indigo-700'
                                        : 'border-emerald-200 bg-emerald-50 text-emerald-700'
                                        "
                                    >
                                    {{
                                        voucher.status === 'pending'
                                        ? 'Pending'
                                        : voucher.status === 'paid'
                                        ? 'Paid'
                                        : 'Partial'
                                     }}
                                </span>
                            </td>

                            <td class="px-4 py-2 border">
                                <span v-if="voucher.payment_type"
                                    class="inline-flex items-center rounded-full border px-2.5 py-1 text-xs font-medium"
                                    :class="{
                                        'border-purple-200 bg-purple-50 text-purple-700': voucher.payment_type === 'Cash',
                                        'border-indigo-200 bg-indigo-50 text-indigo-700': voucher.payment_type === 'Cheque',
                                        'border-emerald-200 bg-emerald-50 text-emerald-700': voucher.payment_type === 'Bank Deposit',
                                        'border-cyan-200 bg-cyan-50 text-cyan-700': voucher.payment_type === 'Bank Transfer',
                                        'border-blue-200 bg-blue-50 text-blue-700': voucher.payment_type === 'Card',
                                        'bg-pink-50 text-pink-700 border-pink-200': voucher.payment_type === 'Mobile Banking',
                                        'bg-fuchsia-50 text-fuchsia-700 border-fuchsia-200': voucher.payment_type === 'Dual Currency Card (USD)',
                                        'bg-gray-50 text-gray-700 border-gray-300': voucher.payment_type === 'Other'
                                    }"
                                >
                                    {{ voucher.payment_type }}
                                </span>
                                <div v-if="voucher.bank?.bank_name || voucher.mobileBank?.bank_name"
                                    class="mt-1 text-xs text-gray-600"
                                >
                                    {{ voucher.bank?.bank_name || voucher.mobileBank?.bank_name }}
                                </div>
                            </td>

                            <td class="px-4 py-2 border">
                                <div class="flex items-center gap-2">
                                    <Link :href="`purchase/edit/${voucher.id}`">
                                        <button class="text-blue-600 hover:text-green-800 rounded-md border border-blue-200 px-3 py-1.5 text-xs font-medium hover:bg-blue-50">
                                        <Edit class="w-5 h-5" />
                                        </button>
                                    </Link>

                                    <Link :href="`purchase/show/${voucher.id}`">
                                        <button class="text-green-600 hover:text-green-800 rounded-md border border-green-200 px-3 py-1.5 text-xs font-medium hover:bg-blue-50">
                                        <Eye class="w-5 h-5" />
                                        </button>
                                    </Link>
                                    <button  @click="confirmDelete(voucher.id)" class="text-red-600 hover:text-red-800 rounded-md border border-blue-200 px-3 py-1.5 text-xs font-medium hover:bg-blue-50">
                                    <Trash2 class="w-5 h-5" />
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div v-if="props.vouchers.total > props.vouchers.per_page" class="mt-4 flex justify-center space-x-1">
                <template v-for="link in props.vouchers.links" :key="link.label">
                    <Link
                        v-if="link.url"
                        :href="link.url"
                        class="px-3 py-1 rounded border text-black"
                        :class="{
                            'bg-green-600 text-white': link.active,
                            'hover:bg-gray-100': !link.active
                        }"
                        preserve-state
                    >
                        <span v-html="link.label" />
                    </Link>
                    <span v-else class="px-3 py-1 text-gray-400" v-html="link.label" />
                </template>
            </div>
        </div>
    </AppLayout>
</template>
