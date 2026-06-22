<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { journal_entries } from '@/routes';
// import { reactive } from 'vue';
// import axios from 'axios';
import { type BreadcrumbItem } from '@/types';
import Swal from 'sweetalert2'
import { Head, Link, router} from '@inertiajs/vue3';
import { Edit, Trash2, Eye } from 'lucide-vue-next'
import dayjs from "dayjs";

import type { Paginator } from '@/types/pagination';
// import { route } from 'ziggy-js';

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
    transaction_type: string
    transaction_date: string
    total_debit: number | string
    total_credit: number | string
}


const props = defineProps<{
    journals: Paginator<Journal>
}>()

// const filters = reactive({
//   name: props.filters?.name || "",

// });



// function search() {
//   router.get(client(), filters, { preserveState: true, replace: true });
// }

// reset all filters and dropdowns
// function resetFilters() {
//     filters.name = '';
//     router.get(client(), {}, { preserveState: true, replace: true });
// }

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
  return '-'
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
    <Head title="Journal Entries List" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-4 overflow-x-auto rounded-xl p-4">
            <Link :href="`journal-entries/create`" class="text-end "><button class="px-5 py-2 bg-red-600 text-white font-semibold rounded-lg shadow hover:bg-blue-900">Add New </button></Link>
             <div class="overflow-x-auto rounded-xl border border-gray-200 bg-white shadow-sm">
                <table class="min-w-full border-collapse text-left text-sm">
                    <thead class="sticky top-0 bg-blue-900 text-gray-100 text-bold">
                        <tr>
                            <th class="px-4 py-2 border">
                                Sl
                            </th>
                            <th class="px-4 py-2 border">Journal No</th>
                            <th class="px-4 py-2 border">Transaction Type</th>
                            <th class="px-4 py-2 border">Transaction Date</th>
                            <th class="px-4 py-2 border">Total Debit</th>
                            <th class="px-4 py-2 border">Total Credit</th>
                            <th class="px-4 py-2 border text-center">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        <tr v-if="!props.journals.data || props.journals.data.length === 0">
                            <td colspan="8" class="text-center py-4 text-red-600 font-medium">
                               ⚠️ No data found
                            </td>
                        </tr>
                        <!-- Row -->
                        <tr v-for="(journal,index) in props.journals.data" :key="journal.id" class="hover:bg-gray-50" v-else>
                            <td class="px-4 py-3 border text-gray-900">
                                {{ index + 1 }}
                            </td>
                            <td class="px-4 py-3 border">
                                <div class="font-medium text-gray-900">{{ journal.voucher_no }}</div>
                            </td>
                            <td class="px-4 py-2 border">
                                 <span
                                    class="inline-flex items-center rounded-full border px-2.5 py-1 text-xs font-medium"
                                    :class="{
                                        'border-blue-200 bg-blue-50 text-blue-700': journal.transaction_type === 'sale',
                                        'border-purple-200 bg-purple-50 text-purple-700': journal.transaction_type === 'purchase',
                                        'border-green-200 bg-green-50 text-green-700': journal.transaction_type === 'receipt',
                                        'border-red-200 bg-red-50 text-red-700': journal.transaction_type === 'payment'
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
                    class="px-3 py-1 rounded border"
                    :class="{'bg-green-600 text-white': link.active}"
                    v-html="link.label"
                    preserve-state
                    />
                    <span v-else class="px-3 py-1 text-gray-400" v-html="link.label" />
                </template>
            </div>
        </div>
    </AppLayout>
</template>
