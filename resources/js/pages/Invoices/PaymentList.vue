<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { index as paymentListRoute } from '@/routes';
import { ref, onMounted, onBeforeUnmount, computed } from 'vue'
import { type BreadcrumbItem } from '@/types';
import Swal from 'sweetalert2'
import { Head, Link, router, useForm} from '@inertiajs/vue3';
import { Trash2 } from 'lucide-vue-next'
import dayjs from "dayjs";
import flatpickr from 'flatpickr'


const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Receipt Report',
        href: paymentListRoute().url,
    },
];

const props = defineProps({
    payments: {
        type: Array,
        default: () => []
    },
    filters: {
        type: Object,
        default: () => ({})
    },
});

const form = useForm({
    search: props.filters?.search || '',
    from_date: props.filters?.from_date || '',
    to_date: props.filters?.to_date || '',
    method: props.filters?.method || '',
})

function filter() {
    form.get('/payment')
}

function reset() {
    form.reset()
    router.get('/payment')
}

function confirmDelete(id:any) {
  Swal.fire({
    title: 'Are you sure?',
    text: 'This payment will be permanently deleted!',
    icon: 'warning',
    showCancelButton: true,
    confirmButtonColor: '#e3342f',
    cancelButtonColor: '#6c757d',
    confirmButtonText: 'Yes, delete it!'
  }).then((result) => {
    if (result.isConfirmed) {
      router.delete(`payment/delete/${id}`, {
        onSuccess: () => {
          Swal.fire('Deleted!', 'The payment has been deleted.', 'success')
        },
        onError: (errors) => {
            let msg = 'Something went wrong.'

          //  Laravel validation error
          if (errors?.error) {
            msg = errors.error
          }

          //  API message
          if (errors?.message) {
            msg = errors.message
          }

          Swal.fire('Cannot Delete!', msg, 'error')
          //Swal.fire('Error!', 'Something went wrong.', 'error')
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

  // From Date
  fpFrom = flatpickr(fromDateRef.value!, {
    dateFormat: 'd-m-Y',
    defaultDate: form.from_date || null, //  NO auto today
    maxDate: 'today',
    onChange: (_, dateStr) => {
      form.from_date = dateStr

      if (fpTo) {
        fpTo.set('minDate', dateStr)
      }
    }
  })

  // To Date
  fpTo = flatpickr(toDateRef.value!, {
    dateFormat: 'd-m-Y',
    defaultDate: form.to_date || null, //  NO auto today
    maxDate: 'today',
    minDate: form.from_date || null,
    onChange: (_, dateStr) => {
      form.to_date = dateStr
    }
  })
})

onBeforeUnmount(() => {
  if (fpFrom) fpFrom.destroy()
  if (fpTo) fpTo.destroy()
})

const showBankColumn = computed(() => {
  return props.payments.data.some(payment =>
    ['Card', 'Bank Deposit', 'Bank Transfer', 'Cheque', 'Mobile Banking', 'Remittance']
      .includes(payment.payment_method)
  )
})


</script>

<template>
    <Head title="Receipt Report" />

    <AppLayout :breadcrumbs="breadcrumbs">

        <div class="flex h-full flex-1 flex-col gap-4 overflow-x-auto rounded-xl p-4">
            <!-- 🔍 FILTER PANEL -->>
            <div class="bg-gray-200 shadow rounded-lg mb-2">
                <div class="p-4">
                    <!-- Title -->
                    <div class="flex justify-between items-center mb-3">
                        <h6 class="text-gray-900 font-semibold flex items-center">
                            <i class="bi bi-funnel me-1 mr-1"></i> Filter
                        </h6>
                    </div>
                    <form  @submit.prevent="filter" class="space-y-6">
                        <div class="grid grid-cols-1 md:grid-cols-12 gap-3 items-end">

                            <div class="md:col-span-4">
                                <label class="block text-xs font-semibold text-gray-700 mb-1">Search Invoice</label>
                                <input v-model="form.search"
                                    type="text"
                                    placeholder="Search Invoice No / Client"
                                    class="w-full rounded-md border border-indigo-200 bg-white px-3 py-2
                                    text-sm text-gray-900 focus:border-indigo-500 focus:ring-1 focus:ring-indigo-50"
                                    />
                            </div>

                            <!-- From Date -->
                            <div class="md:col-span-2">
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
                            <div class="md:col-span-2">
                                <label class="block text-xs font-semibold text-gray-700 mb-1">To Date</label>
                                <input
                                    ref="toDateRef"
                                    type="text"
                                    class="w-full rounded-md border border-indigo-200 bg-white px-3 py-2
                                    text-sm text-gray-900 focus:border-indigo-500 focus:ring-1 focus:ring-indigo-50"
                                    placeholder="Select to date"
                                />
                            </div>
                            <!-- Account -->
                            <div class="md:col-span-2">
                                <label class="block text-xs font-semibold text-gray-700 mb-1">Method</label>
                                <select v-model="form.method" class="w-full bg-color border border-indigo-200 placeholder-gray-400 text-gray-900 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm py-2 px-3"
                                    >
                                    <option value="">All Method</option>
                                    <option value="Cheque">Cheque</option>
                                    <option value="Cash">Cash</option>
                                    <option value="Card">Card</option>
                                    <option value="Bank Deposit">Bank Deposit</option>
                                    <option value="Bank Transfer">Bank Transfer</option>
                                    <option value="Mobile Banking">Mobile Banking</option>
                                    <option value="Remittance">Remittance</option>
                                    <option value="Other">Other</option>
                                </select>
                            </div>
                            <div class="md:col-span-2 flex gap-2">
                                <button
                                    type="submit"
                                    :disabled="form.processing"
                                    class="flex items-center justify-center text-white text-md px-3 py-2 rounded rounded-lg bg-blue-900 px-4 py-2 hover:bg-blue-500"
                                >
                                    <i class="bi bi-search mr-1"></i> Generate
                                </button>
                                <button
                                    type="button"
                                    @click="reset"
                                    class="flex items-center justify-center text-md rounded-lg border border-gray-300 px-4 py-2 text-white-700 bg-red-700 hover:bg-red-400"
                                >
                                    Reset
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
            <div class="flex w-full items-center mt-4 mb-3">
                <h2 class="text-xl font-bold text-gray-800 tracking-wide">
                    🏦 Receipt Report
                </h2>
                <div class="ml-auto flex gap-2">
                    <Link
                        href="/remittance-report"
                        class="inline-flex items-center gap-1.5 rounded-lg bg-amber-600 px-4 py-2 text-sm font-semibold text-white shadow transition hover:bg-amber-700"
                    >
                        Remittance Report
                    </Link>
                </div>
                <!-- <div class="ml-auto flex gap-2">
                    <Link :href="`invoice/create`" class="text-end">
                    <button
                        class="px-5 py-2 bg-red-600 text-white font-semibold rounded-lg shadow hover:bg-blue-900">
                        Create Invoice
                    </button>
                </Link>
                </div> -->
            </div>


            <!-- Table -->
            <div class="overflow-x-auto rounded-xl border border-gray-200 bg-white shadow-sm">
                <table class="min-w-full border-collapse text-left text-sm">
                    <thead class="sticky top-0 bg-blue-900 text-gray-100 text-bold">
                        <tr>
                            <th class="px-4 py-2 border">SL</th>
                            <th class="px-4 py-2 border">Date</th>
                            <th class="px-4 py-2 border">Invoice</th>
                            <th class="px-4 py-2 border">Client</th>
                            <th class="px-4 py-2 border text-left">Amount</th>
                            <th class="px-4 py-2 border text-left">Method</th>
                            <th v-if="showBankColumn"  class="px-4 py-2 border">
                                 Details
                            </th>
                            <th class="px-4 py-2 border text-center">Actions</th>
                        </tr>
                    </thead>

                    <tbody>
                        <tr v-if="!props.payments.data || props.payments.data.length === 0">
                            <td colspan="7" class="text-center py-4 text-red-600 font-medium">
                                ⚠️ No data found
                            </td>
                        </tr>

                        <tr v-for="(payment, index) in payments.data"
                            :key="payment.id"
                            class="hover:bg-gray-50">

                            <td class="px-4 py-2 border text-gray-900">
                                {{ ((payments.current_page || 1) - 1) * (payments.per_page || 40) + index + 1 }}
                            </td>

                            <td class="px-4 py-2 border text-gray-900">
                                {{ dayjs(payment.payment_date).format('DD-MM-YYYY') }}
                            </td>

                            <td class="px-4 py-2 border font-medium text-gray-900">
                                {{ payment.invoice_no }}
                            </td>

                            <td class="px-4 py-2 border text-gray-900">
                                {{ payment.client_name }}
                            </td>

                            <td class="px-4 py-2 border text-gray-900 text-center">
                                {{ payment.amount }}
                            </td>

                            <td class="px-4 py-2 border text-green-900">
                                {{ payment.payment_method }}
                            </td>

                            <td
                                v-if="showBankColumn"
                                class="px-4 py-2 border"
                            >

                                <!-- Bank -->
                                <!-- [CHANGE-backward-compatible] Remittance shows bank block only when bank_id present -->
                                <template v-if="['Card','Bank Deposit','Bank Transfer','Cheque'].includes(payment.payment_method) || (payment.payment_method === 'Remittance' && payment.bank_id)">
                                    <div class="space-y-1">

                                        <div>
                                            <!-- <span class="text-xs text-red-500">Bank:</span> -->
                                            <span class="text-xs text-gray-500">
                                                {{ payment.bank?.bank_name ?? '-' }}
                                            </span>
                                        </div>

                                        <div>
                                            <!-- <span class="text-xs text-red-500">Branch:</span> -->
                                            <span class="text-xs text-gray-500">
                                                {{ payment.branch?.name ?? '-' }}
                                            </span>
                                        </div>

                                        <div>
                                            <!-- <span class="text-xs text-red-500">Account:</span> -->
                                            <span class="text-xs text-gray-500">
                                                {{ payment.account_no ?? '-' }}
                                            </span>
                                        </div>

                                    </div>
                                </template>

                                <!-- Mobile -->
                                <!-- [CHANGE-backward-compatible] also show mobile info for Remittance-Mobile -->
                                <template v-if="payment.payment_method === 'Mobile Banking' || (payment.payment_method === 'Remittance' && payment.mobile_bank_id)">

                                    <div class="space-y-1">

                                        <div>
                                            <!-- <span class="text-xs text-red-500">Mobile Bank: </span> -->
                                            <span class="text-xs text-gray-500">
                                                {{ payment.mobile_bank?.bank_name ?? '-' }}
                                            </span>
                                        </div>

                                        <div>
                                            <!-- <span class="text-xs ttext-red-500">Account:</span> -->
                                            <span class="text-xs text-gray-500">
                                                {{ payment.mobile_account?.bank_account_no ?? '-' }}
                                            </span>
                                        </div>

                                    </div>

                                </template>

                            </td>
                            <!-- Actions -->
                            <td class="px-4 py-2 border">
                                <div class="flex items-center gap-2">
                                    <!-- <Link :href="`payment/edit/${payment.id}`">
                                        <button class="text-blue-600 hover:text-green-800 rounded-md border border-blue-200 px-3 py-1.5 text-xs font-medium hover:bg-blue-50">
                                        <Edit class="w-5 h-5" />
                                        </button>
                                    </Link> -->

                                    <!-- <Link :href="`payment/show/${payment.id}`">
                                        <button class="text-green-600 hover:text-green-800 rounded-md border border-green-200 px-3 py-1.5 text-xs font-medium hover:bg-blue-50">
                                            <Eye class="w-5 h-5" />
                                        </button>
                                    </Link> -->
                                    <button  @click="confirmDelete(payment.id)" class="text-red-600 hover:text-red-800 rounded-md border border-blue-200 px-3 py-1.5 text-xs font-medium hover:bg-blue-50">
                                        <Trash2 class="w-5 h-5" />
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <div v-if="payments.total > payments.per_page"
                    class="flex justify-center mt-4 gap-1">
                <template v-for="link in payments.links" :key="link.label">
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



