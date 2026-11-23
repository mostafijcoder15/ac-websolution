<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { invoice } from '@/routes';
import { ref, onMounted, onBeforeUnmount } from 'vue'
import { type BreadcrumbItem } from '@/types';
import Swal from 'sweetalert2'
import { Head, Link, router, useForm} from '@inertiajs/vue3';
import { Edit, Trash2, Eye , BadgeDollarSign, FileDown, CircleCheckBig } from 'lucide-vue-next'
import dayjs from "dayjs";
import flatpickr from 'flatpickr'


const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Invoices List',
        href: invoice().url,
    },
];

const props = defineProps({
    invoices: {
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
    status: props.filters?.status || '',
    from_date: props.filters?.from_date || '',
    to_date: props.filters?.to_date || '',
})

function filter() {
    form.get('/invoice')
}

function reset() {
    form.reset()
    router.get('/invoice')
}

function downloadPdf() {
    const params = new URLSearchParams()
    if (form.search)    params.set('search',    form.search)
    if (form.from_date) params.set('from_date', form.from_date)
    if (form.to_date)   params.set('to_date',   form.to_date)
    if (form.status)    params.set('status',    form.status)

    window.open(`/invoice/list-pdf?${params.toString()}`, '_blank')
}

function confirmDelete(id:any) {
  Swal.fire({
    title: 'Are you sure?',
    text: 'This invoice will be permanently deleted!',
    icon: 'warning',
    showCancelButton: true,
    confirmButtonColor: '#e3342f',
    cancelButtonColor: '#6c757d',
    confirmButtonText: 'Yes, delete it!'
  }).then((result) => {
    if (result.isConfirmed) {
      router.delete(`invoice/delete/${id}`, {
        onSuccess: () => {
          Swal.fire('Deleted!', 'The invoice has been deleted.', 'success')
        },
        onError: (errors) => {
          //Swal.fire('Error!', 'Something went wrong.', 'error')

          let msg = 'Something went wrong.'

          // 🔥 Laravel validation error
          if (errors?.error) {
            msg = errors.error
          }

          // 🔥 API message
          if (errors?.message) {
            msg = errors.message
          }

          Swal.fire('Cannot Delete!', msg, 'error')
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
    defaultDate: form.from_date || null, // ✅ NO auto today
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
    defaultDate: form.to_date || null, // ✅ NO auto today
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


const getStatusBadgeClass = (status) => {
    const classes = {
        draft: 'bg-indigo-100 text-indigo-700',
        sent: 'bg-blue-100 text-blue-700',
        approved: 'bg-green-100 text-green-800',
        partial: 'bg-yellow-100 text-yellow-700',
        paid: 'bg-green-100 text-green-700',
        overdue: 'bg-red-100 text-red-700',
        cancelled: 'bg-red-200 text-red-800'
    }

    return classes[status?.toLowerCase()] || 'bg-gray-100 text-gray-700'
}

const statusLabel = (status) => {
  if (!status) return '-'

  const val = status.toLowerCase()

    if (val === 'draft') return 'Awaiting for Approve'
    if (val === 'sent') return 'Sent'
    if (val === 'approved') return 'Approved'
    if (val === 'partial') return 'Partial'
    if (val === 'paid') return 'Paid'
    if (val === 'overdue' || val === 'due') return 'Due'
    if (val === 'cancelled') return 'Cancelled'

    return '-'
}

const billingCurrency = (currency) => {
    switch (currency) {
        case 'BDT':
            return {
                text: 'BDT',
                class: 'bg-green-100 text-green-700'
            }

        case 'USD':
            return {
                text: 'USD',
                class: 'bg-blue-100 text-blue-700'
            }

        default:
            return {
                text: '-',
                class: 'bg-gray-100 text-gray-700'
            }
    }
}


// const confirmToggle = (member, event) => {
//     const newStatus = member.status == 1 ? 0 : 1
//     const statusText = newStatus == 1 ? 'activate' : 'deactivate'

//     // Prevent immediate checkbox change
//     event.target.checked = member.status == 1

//     Swal.fire({
//         title: `Are you sure you want to ${statusText} this member?`,
//         icon: 'warning',
//         showCancelButton: true,
//         confirmButtonText: 'Yes',
//         cancelButtonText: 'No',
//         reverseButtons: true
//     }).then((result) => {
//         if (result.isConfirmed) {
//             router.post(`/membership/toggle-status/${member.id}`, {}, {
//                 preserveScroll: true,
//                 onSuccess: () => {
//                     // Update status only after confirmation
//                     member.status = newStatus
//                     Swal.fire('Updated!', 'Member status has been updated.', 'success')
//                 }
//             })
//         }
//         // else do nothing, toggle visually stays in original state
//     })
// }

</script>

<template>
    <Head title="Invoices List" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-4 overflow-x-auto rounded-xl p-4">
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
                                <label class="block text-xs font-semibold text-gray-700 mb-1">Status</label>
                                <select v-model="form.status" class="w-full bg-color border border-indigo-200 placeholder-gray-400 text-gray-900 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm py-2 px-3"
                                    >
                                    <option value="">All Status</option>
                                    <option value="draft">Draft</option>
                                    <option value="approved">Approved</option>
                                    <option value="paid">Paid</option>
                                    <option value="partial">Partial</option>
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
                    🏦 Invoices List
                </h2>
                <div class="ml-auto flex gap-2">
                    <!-- <button
                        type="button"
                        @click="downloadPdf"
                        class="inline-flex items-center gap-1.5 px-4 py-2 bg-green-600 text-white text-sm font-semibold rounded-lg shadow hover:bg-green-700 transition"
                    >
                        <FileDown class="w-4 h-4" /> PDF
                    </button> -->
                    <Link :href="`invoice/create`" class="text-end">
                    <button
                        class="px-5 py-2 bg-red-600 text-white font-semibold rounded-lg shadow hover:bg-blue-900">
                        Create Invoice
                    </button>
                </Link>
                </div>
            </div>


            <!-- Table -->
            <div class="overflow-x-auto rounded-xl border border-gray-200 bg-white shadow-sm">
                <table class="w-full min-w-[1100px] border-collapse text-left text-sm">
                    <thead class="sticky top-0 bg-blue-900 text-gray-100 text-bold">
                        <tr>
                            <th class="w-12 px-4 py-2 border">SL</th>
                            <th class="min-w-[130px] px-4 py-2 border">Invoice</th>
                            <th class="min-w-[170px] px-4 py-2 border">Client</th>
                            <th class="min-w-[130px] px-4 py-2 border">Date</th>
                            <th class="min-w-[110px] px-4 py-2 border text-left">Total</th>
                            <th class="min-w-[110px] px-4 py-2 border text-left">Paid</th>
                            <th class="min-w-[110px] px-4 py-2 border text-left">Due</th>
                            <!-- <th class="px-4 py-2 border">Due Date</th> -->
                            <th class="min-w-[150px] px-4 py-2 border">Status</th>
                            <th class="min-w-[230px] px-4 py-2 border text-center">Actions</th>
                        </tr>
                    </thead>

                    <tbody>
                        <tr v-if="!props.invoices.data || props.invoices.data.length === 0">
                            <td colspan="9" class="text-center py-4 text-red-600 font-medium">
                                ⚠️ No data found
                            </td>
                        </tr>

                        <tr v-for="(invoice, index) in invoices.data"
                            :key="invoice.id"
                            class="hover:bg-gray-50">

                            <td class="px-4 py-2 border text-gray-900">
                                {{ ((invoices.current_page || 1) - 1) * (invoices.per_page || 40) + index + 1 }}
                            </td>

                            <td class="px-4 py-2 border font-medium whitespace-nowrap text-gray-900">
                                {{ invoice.invoice_no }}
                            </td>

                            <td class="px-4 py-2 border text-gray-900">
                                {{ invoice.client_name }}
                            </td>

                            <td class="px-4 py-2 border whitespace-nowrap text-gray-900">
                                {{ dayjs(invoice.invoice_date).format('MMMM D, YYYY') }}
                            </td>

                            <td class="px-4 py-2 border text-gray-900 text-center whitespace-nowrap">
                                <span
                                    :class="[
                                        'px-2 py-1 rounded-full text-xs font-semibold',
                                        billingCurrency(invoice.currency).class
                                    ]"
                                >
                                    {{ billingCurrency(invoice.currency).text }}
                                </span>
                                {{ invoice.total_amount }}
                            </td>

                            <td class="px-4 py-2 border text-green-900 whitespace-nowrap">

                                <span
                                    :class="[
                                        'px-2 py-1 rounded-full text-xs font-semibold',
                                        billingCurrency(invoice.currency).class
                                    ]"
                                >
                                    {{ billingCurrency(invoice.currency).text }}
                                </span>
                                {{ invoice.paid_amount }}

                            </td>
                            <td class="px-4 py-2 border text-red-900 whitespace-nowrap">

                                <span
                                    :class="[
                                        'px-2 py-1 rounded-full text-xs font-semibold',
                                        billingCurrency(invoice.currency).class
                                    ]"
                                >
                                    {{ billingCurrency(invoice.currency).text }}
                                </span>
                                {{ invoice.due_amount }}

                            </td>

                            <!-- <td class="px-4 py-2 border text-red-900">
                                {{ dayjs(invoice.due_date).format('DD-MM-YYYY') }}
                            </td> -->

                            <!-- Status -->
                            <td class="px-4 py-2 border text-gray-900 whitespace-nowrap">
                                <span
                                    class="px-3 py-1 text-xs rounded-full font-medium"
                                    :class="getStatusBadgeClass(invoice.status)"
                                >
                                    {{ statusLabel(invoice.status) }}
                                </span>
                            </td>

                            <!-- Actions -->
                            <td class="px-3 py-2 border">
                                <div class="flex items-center justify-start gap-1.5 whitespace-nowrap">

                                    <!-- Approve: shown only for unapproved invoices (Payment hidden until approved) -->
                                    <Link v-if="!invoice.is_approved"
                                        :href="`/invoice/approve/${invoice.id}`"
                                        title="Approve Invoice"
                                        class="inline-flex h-7 items-center gap-1 rounded-md border border-indigo-200 bg-indigo-50 px-2.5 text-xs font-semibold text-indigo-600 transition-colors hover:bg-indigo-600 hover:text-white"
                                    >
                                        <CircleCheckBig class="h-3.5 w-3.5" /> Approve
                                    </Link>

                                    <!-- Payment: shown only after approval -->
                                    <template v-if="invoice.is_approved">
                                        <Link
                                            :href="`/payment/create/${invoice.id}`"
                                            title="Receive Payment"
                                            class="inline-flex h-7 w-7 items-center justify-center rounded-md border border-green-200 text-green-600 transition-colors hover:bg-green-600 hover:text-white"
                                        >
                                            <BadgeDollarSign class="h-3.5 w-3.5" />
                                        </Link>
                                    </template>

                                    <Link :href="`invoice/edit/${invoice.id}`" title="Edit Invoice">
                                        <button class="inline-flex h-7 w-7 items-center justify-center rounded-md border border-blue-200 text-blue-600 transition-colors hover:bg-blue-600 hover:text-white">
                                            <Edit class="h-3.5 w-3.5" />
                                        </button>
                                    </Link>

                                    <Link :href="`invoice/show/${invoice.id}`" title="View Invoice">
                                        <button class="inline-flex h-7 w-7 items-center justify-center rounded-md border border-slate-200 text-slate-600 transition-colors hover:bg-slate-600 hover:text-white">
                                            <Eye class="h-3.5 w-3.5" />
                                        </button>
                                    </Link>

                                    <button
                                        v-if="!invoice.is_approved"
                                        @click="confirmDelete(invoice.id)"
                                        title="Delete Invoice"
                                        class="inline-flex h-7 w-7 items-center justify-center rounded-md border border-red-200 text-red-600 transition-colors hover:bg-red-600 hover:text-white"
                                    >
                                        <Trash2 class="h-3.5 w-3.5" />
                                    </button>

                                    <a
                                        :href="`/invoice/pdf/${invoice.id}`"
                                        target="_blank"
                                        title="Download PDF"
                                    >
                                        <button class="inline-flex h-7 w-7 items-center justify-center rounded-md border border-gray-200 text-gray-600 transition-colors hover:bg-gray-600 hover:text-white">
                                            <FileDown class="h-3.5 w-3.5" />
                                        </button>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <div v-if="invoices.total > invoices.per_page"
                    class="flex justify-center mt-4 gap-1">
                <template v-for="link in invoices.links" :key="link.label">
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



