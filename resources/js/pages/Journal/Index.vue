<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { journal_entries } from '@/routes';
import { ref, onMounted, onBeforeUnmount} from 'vue';
import flatpickr from 'flatpickr'
import { type BreadcrumbItem } from '@/types';
import Swal from 'sweetalert2'
import { Head, Link, router, useForm} from '@inertiajs/vue3';
import { Edit, Trash2, Eye } from 'lucide-vue-next'
import dayjs from "dayjs";

import type { Paginator } from '@/types/pagination';


//const page = usePage();
//const auth_user = page.props.auth.user


const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Journal Entries List',
        href: journal_entries().url,
    },
];

interface Journal {
    id: number
    voucher_no: string
    description?: string | null
    transaction_type: string
    transaction_date: string
    total_debit: number | string
    total_credit: number | string
}

interface Filters {
    voucher_no?: string | null
    transaction_type?: string | null
    from_date?: string | null
    to_date?: string | null
}


const props = defineProps<{
    journals: Paginator<Journal>,
    filters:  Filters
}>()

const form = useForm({
    voucher_no: props.filters?.voucher_no ?? '',
    transaction_type: props.filters?.transaction_type ?? '',
    from_date: props.filters?.from_date ?? '',
    to_date: props.filters?.to_date ?? '',
})

// Refs for flatpickr
const fromDateRef = ref<HTMLInputElement | null>(null)
const toDateRef = ref<HTMLInputElement | null>(null)
let fpFrom: flatpickr.Instance | null = null
let fpTo: flatpickr.Instance | null = null

function filter() {
    form.get(route('journal_entries'))
}

function reset() {
    form.reset()
    router.get(route('journal_entries'))
}

function downloadPdf() {
    const params = new URLSearchParams()
    if (form.voucher_no)       params.set('voucher_no',       form.voucher_no)
    if (form.transaction_type) params.set('transaction_type', form.transaction_type)
    if (form.from_date)        params.set('from_date',        form.from_date)
    if (form.to_date)          params.set('to_date',          form.to_date)

    window.open(`/journal-entries/pdf?${params.toString()}`, '_blank')
}

function confirmDelete(id:any) {
  Swal.fire({
    title: 'Are you sure?',
    text: 'This journal will be permanently deleted!',
    icon: 'warning',
    showCancelButton: true,
    confirmButtonColor: '#e3342f',
    cancelButtonColor: '#6c757d',
    confirmButtonText: 'Yes, delete it!'
  }).then((result) => {
    if (result.isConfirmed) {
      router.delete(`journal-entries/delete/${id}`, {
        onSuccess: () => {
          Swal.fire('Deleted!', 'The journal has been deleted.', 'success')
        },
        onError: () => {
          Swal.fire('Error!', 'Something went wrong.', 'error')
        }
      })
    }
  })
}

const transactionTypeCycleLabel = (cycle) => {
  if (cycle === 'sale') return 'Sale'
  if (cycle === 'purchase') return 'Purchase'
  if (cycle === 'payment') return 'Payment'
  if (cycle === 'receipt') return 'Receipt'
  if (cycle === 'approved') return 'Approval'
  if (cycle === 'contra') return 'Contra'
  return '-'
}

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


</script>

<template>
    <Head title="Journal Entries List" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-4 overflow-x-auto rounded-xl p-4">
            <div class="bg-gray-200 shadow rounded-lg mb-2">
                <div class="p-4">

                    <div class="flex justify-between items-center mb-3">
                        <h6 class="text-gray-900 font-semibold flex items-center">
                            <i class="bi bi-funnel mr-1"></i> Filter
                        </h6>
                    </div>

                    <form @submit.prevent="filter">
                        <div class="grid grid-cols-1 md:grid-cols-12 gap-3 items-end">

                            <!-- Journal No -->
                            <div class="md:col-span-4">
                                <label class="block text-xs font-semibold text-gray-700 mb-1">
                                    Journal No
                                </label>

                                <input
                                    v-model="form.voucher_no"
                                    type="text"
                                    placeholder="Search Journal No"
                                    class="w-full rounded-md border border-indigo-200 bg-white px-3 py-2
                                text-sm text-gray-900 focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500"
                                />
                            </div>

                            <!-- From Date -->
                            <div class="md:col-span-2">
                                <label class="block text-xs font-semibold text-gray-700 mb-1">
                                    From Date
                                </label>

                                <input
                                    ref="fromDateRef"
                                    type="text"
                                    class="w-full rounded-md border border-indigo-200 bg-white px-3 py-2
                                        text-sm text-gray-900"
                                    placeholder="DD-MM-YYYY"
                                />
                            </div>

                            <!-- To Date -->
                            <div class="md:col-span-2">
                                <label class="block text-xs font-semibold text-gray-700 mb-1">
                                    To Date
                                </label>

                                <input
                                    ref="toDateRef"
                                    type="text"
                                    class="w-full rounded-md border border-indigo-200 bg-white px-3 py-2
                                    text-sm text-gray-900 focus:border-indigo-500 focus:ring-1 focus:ring-indigo-50"
                                    placeholder="DD-MM-YYYY"
                                />
                            </div>

                            <!-- Transaction Type -->
                            <div class="md:col-span-2">
                                <label class="block text-xs font-semibold text-gray-700 mb-1">
                                    Transaction Type
                                </label>

                                <select
                                    v-model="form.transaction_type"
                                    class="w-full bg-color border border-indigo-200 placeholder-gray-400 text-gray-900 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm py-2 px-3"
                                >
                                    <option value="">All</option>
                                    <option value="sale">Sale</option>
                                    <option value="purchase">Purchase</option>
                                    <option value="receipt">Receipt</option>
                                    <option value="payment">Payment</option>
                                    <option value="contra">Contra</option>
                                </select>
                            </div>

                            <!-- Buttons -->
                            <div class="md:col-span-2 flex gap-2">

                                <button
                                    type="submit"
                                    class="bg-blue-900 text-white px-4 py-2 rounded-lg hover:bg-blue-700"
                                >
                                    Search
                                </button>

                                <button
                                    type="button"
                                    @click="reset"
                                    class="bg-red-700 text-white px-4 py-2 rounded-lg hover:bg-red-500"
                                >
                                    Reset
                                </button>

                            </div>

                        </div>
                    </form>

                </div>
            </div>


             <div class="flex w-full items-center mt-4 mb-3">
                <!-- Left Header -->
                <h2 class="text-xl font-bold text-gray-800 tracking-wide">
                    🏦 Journal List
                </h2>
                <!-- Right Side Buttons -->
                <div class="ml-auto flex gap-2">
                    <button
                        type="button"
                        @click="downloadPdf"
                        class="inline-flex items-center gap-1.5 px-4 py-2 bg-green-600 hover:bg-green-700 text-white text-sm font-semibold rounded-lg shadow transition"
                    >
                        ⬇ PDF
                    </button>
                    <Link :href="`journal-entries/create`" class="text-end "><button class="px-5 py-2 bg-red-600 text-white font-semibold rounded-lg shadow hover:bg-blue-900">Add New </button></Link>
                </div>
            </div>
             <div class="overflow-x-auto rounded-xl border border-gray-200 bg-white shadow-sm">
                <table class="min-w-full border-collapse text-left text-sm">
                    <thead class="sticky top-0 bg-blue-900 text-gray-100 text-bold">
                        <tr>
                            <th class="px-4 py-2 border">
                                Sl
                            </th>
                            <th class="px-4 py-2 border">Journal No</th>
                            <th class="px-4 py-2 border">Description</th>
                            <th class="px-4 py-2 border">Transaction Type</th>
                            <th class="px-4 py-2 border">Transaction Date</th>
                            <th class="px-4 py-2 border">Total Debit</th>
                            <th class="px-4 py-2 border">Total Credit</th>
                            <th class="px-4 py-2 border text-center">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        <tr v-if="!props.journals.data || props.journals.data.length === 0">
                            <td colspan="9" class="text-center py-4 text-red-600 font-medium">
                               ⚠️ No data found
                            </td>
                        </tr>
                        <!-- Row -->
                        <tr v-for="(journal,index) in props.journals.data" :key="journal.id" class="hover:bg-gray-50" v-else>
                            <td class="px-4 py-3 border text-gray-900">
                                {{ ((props.journals.current_page || 1) - 1) * (props.journals.per_page || 40) + index + 1 }}
                            </td>
                            <td class="px-4 py-3 border">
                                <div class="font-medium text-gray-900">{{ journal.voucher_no }}</div>
                            </td>
                            <td class="px-4 py-3 border">
                                <div class="text-gray-700">{{ journal.description || '—' }}</div>
                            </td>
                            <td class="px-4 py-2 border">
                                 <span
                                    class="inline-flex items-center rounded-full border px-2.5 py-1 text-xs font-medium"
                                    :class="{
                                        'border-blue-200 bg-blue-50 text-blue-700': journal.transaction_type === 'sale',
                                        'border-purple-200 bg-purple-50 text-purple-700': journal.transaction_type === 'purchase',
                                        'border-green-200 bg-green-50 text-green-700': journal.transaction_type === 'receipt',
                                        'border-red-200 bg-red-50 text-red-700': journal.transaction_type === 'payment',
                                        'border-orange-200 bg-orange-50 text-orange-700': journal.transaction_type === 'approved',
                                        'border-teal-200 bg-teal-50 text-teal-700': journal.transaction_type === 'contra'
                                    }"> {{ transactionTypeCycleLabel(journal.transaction_type) }}

                                </span>
                            </td>
                            <td class="px-4 py-2 border">
                                <div class="font-medium text-gray-900">{{ dayjs(journal.transaction_date).format("DD-MM-YYYY") }}</div>
                            </td>

                            <td class="px-4 py-2 border">
                                <div class="font-medium text-gray-900">{{ Number(journal.total_debit ?? 0).toFixed(2) }}</div>
                            </td>
                            <td class="px-4 py-2 border">
                               <div class="font-medium text-gray-900">{{ Number(journal.total_credit ?? 0).toFixed(2) }}</div>
                            </td>
                            <td class="px-4 py-2 border">
                                <div class="flex items-center gap-2">
                                    <Link :href="`journal-entries/edit/${journal.id}`">
                                        <button class="text-blue-600 hover:text-green-800 rounded-md border border-blue-200 px-3 py-1.5 text-xs font-medium hover:bg-blue-50">
                                        <Edit class="w-5 h-5" />
                                        </button>
                                    </Link>

                                    <Link :href="`journal-entries/show/${journal.id}`">
                                        <button class="text-green-600 hover:text-green-800 rounded-md border border-green-200 px-3 py-1.5 text-xs font-medium hover:bg-blue-50">
                                        <Eye class="w-5 h-5" />
                                        </button>
                                    </Link>
                                    <button  @click="confirmDelete(journal.id)" class="text-red-600 hover:text-red-800 rounded-md border border-blue-200 px-3 py-1.5 text-xs font-medium hover:bg-blue-50">
                                    <Trash2 class="w-5 h-5" />
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div v-if="props.journals.total > props.journals.per_page" class="mt-4 flex justify-center space-x-1">
                <template v-for="link in props.journals.links" :key="link.label">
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
                    <span
                        v-else
                        class="px-3 py-1 text-gray-400"
                        v-html="link.label"
                    />

                </template>
            </div>
        </div>
    </AppLayout>
</template>
