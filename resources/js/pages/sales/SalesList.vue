<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { sales } from '@/routes';
// import { reactive } from 'vue';
// import axios from 'axios';
import { type BreadcrumbItem } from '@/types';
import Swal from 'sweetalert2'
import { Head, Link, router} from '@inertiajs/vue3';
import { Edit, Trash2, Eye } from 'lucide-vue-next'
import dayjs from "dayjs";
// import { route } from 'ziggy-js';

//const page = usePage();
//const auth_user = page.props.auth.user


const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Sales Voucher List',
        href: sales().url,
    },
];

const props = defineProps<{
    salesData: Array<any>;
}>();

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
    text: 'This sales will be permanently deleted!',
    icon: 'warning',
    showCancelButton: true,
    confirmButtonColor: '#e3342f',
    cancelButtonColor: '#6c757d',
    confirmButtonText: 'Yes, delete it!'
  }).then((result) => {
    if (result.isConfirmed) {
      router.delete(`sales/delete/${id}`, {
        onSuccess: () => {
          Swal.fire('Deleted!', 'The sales has been deleted.', 'success')
        },
        onError: () => {
          Swal.fire('Error!', 'Something went wrong.', 'error')
        }
      })
    }
  })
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
    <Head title="Sales List" />

    <AppLayout :breadcrumbs="breadcrumbs">

        <div class="flex h-full flex-1 flex-col gap-4 overflow-x-auto rounded-xl p-4">
            <Link :href="`sales/create`" class="text-end">
                <button
                    class="px-5 py-2 bg-red-600 text-white font-semibold rounded-lg shadow hover:bg-blue-900">
                    Add New Sales
                </button>
            </Link>

            <!-- Table -->
            <div class="overflow-x-auto rounded-xl border border-gray-200 bg-white shadow-sm">
                <table class="min-w-full border-collapse text-left text-sm">
                    <thead class="sticky top-0 bg-blue-900 text-gray-100 text-bold">
                        <tr>
                            <th class="px-4 py-2 border">SL</th>
                            <th class="px-4 py-2 border">Invoice No</th>
                            <th class="px-4 py-2 border">Customer</th>
                            <th class="px-4 py-2 border">Date</th>
                            <th class="px-4 py-2 border text-center">Items</th>
                            <th class="px-4 py-2 border">Amount</th>
                            <th class="px-4 py-2 border">Status</th>
                            <th class="px-4 py-2 border">Payment</th>
                            <th class="px-4 py-2 border text-center">Actions</th>
                        </tr>
                    </thead>

                    <tbody>
                        <tr v-if="!props.salesData.data || props.salesData.data.length === 0">
                            <td colspan="9" class="text-center py-4 text-red-600 font-medium">
                                ⚠️ No data found
                            </td>
                        </tr>

                        <tr v-for="(sale, index) in salesData.data"
                            :key="sale.id"
                            class="hover:bg-gray-50">

                            <td class="px-4 py-2 border text-gray-900">
                                {{ ((salesData.current_page || 1) - 1) * (salesData.per_page || 40) + index + 1 }}
                            </td>

                            <td class="px-4 py-2 border font-medium text-gray-900">
                                {{ sale.invoice_no }}
                            </td>

                            <td class="px-4 py-2 border text-gray-900">
                                {{ sale.client?.name ?? 'N/A' }}
                            </td>

                            <td class="px-4 py-2 border text-gray-900">
                                {{ dayjs(sale.invoice_date).format('DD MMM YYYY') }}
                            </td>

                            <td class="px-4 py-2 border text-gray-900 text-center">
                                {{ sale.items_details_count }}
                            </td>

                            <td class="px-4 py-2 border text-gray-900">
                                <div class="font-medium">
                                    {{ sale.currency }} {{ sale.total_amount }}
                                </div>
                                <div v-if="sale.currency !== 'BDT'"
                                        class="text-xs text-gray-500">
                                    BDT {{ sale.total_amount_bdt }} <br>
                                    Rate: {{ sale.exchange_rate }}
                                </div>
                            </td>

                            <!-- Status -->
                            <td class="px-4 py-2 border text-gray-900">
                                <span
                                    class="px-2 py-1 rounded-full text-xs font-medium"
                                    :class="{
                                        'bg-yellow-100 text-yellow-700': sale.status === 'pending',
                                        'bg-green-100 text-green-700': sale.status === 'paid',
                                        'bg-blue-100 text-blue-700': sale.status === 'partial',
                                        'bg-red-100 text-red-700': sale.status === 'cancelled'
                                    }">
                                    {{ sale.status }}
                                </span>
                            </td>

                            <!-- Payment -->
                            <td class="px-4 py-2 border text-gray-900">
                                <span v-if="sale.payment_type"
                                    class="inline-flex items-center rounded-full border px-2.5 py-1 text-xs font-medium"
                                    :class="{
                                        'border-purple-200 bg-purple-50 text-purple-700': sale.payment_type === 'Cash',
                                        'border-indigo-200 bg-indigo-50 text-indigo-700': sale.payment_type === 'Cheque',
                                        'border-emerald-200 bg-emerald-50 text-emerald-700': sale.payment_type === 'Bank Deposit',
                                        'border-blue-200 bg-blue-50 text-blue-700': sale.payment_type === 'Card',
                                        'bg-pink-50 text-pink-700 border-pink-200': sale.payment_type === 'Mobile Banking',
                                        'bg-gray-50 text-gray-700 border-gray-300': sale.payment_type === 'Other'
                                    }"
                                >
                                    {{ sale.payment_type }}
                                </span>
                            </td>

                            <!-- Actions -->
                            <td class="px-4 py-2 border">
                                <div class="flex items-center gap-2">
                                    <Link :href="`sales/edit/${sale.id}`">
                                        <button class="text-blue-600 hover:text-green-800 rounded-md border border-blue-200 px-3 py-1.5 text-xs font-medium hover:bg-blue-50">
                                        <Edit class="w-5 h-5" />
                                        </button>
                                    </Link>

                                    <Link :href="`sales/show/${sale.id}`">
                                        <button class="text-green-600 hover:text-green-800 rounded-md border border-green-200 px-3 py-1.5 text-xs font-medium hover:bg-blue-50">
                                        <Eye class="w-5 h-5" />
                                        </button>
                                    </Link>
                                    <button  @click="confirmDelete(sale.id)" class="text-red-600 hover:text-red-800 rounded-md border border-blue-200 px-3 py-1.5 text-xs font-medium hover:bg-blue-50">
                                    <Trash2 class="w-5 h-5" />
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <div v-if="salesData.total > salesData.per_page"
                    class="flex justify-center mt-4 gap-1">
                <template v-for="link in salesData.links" :key="link.label">
                    <Link
                        v-if="link.url"
                        :href="link.url"
                        class="px-3 py-1 rounded border"
                        :class="{ 'bg-green-600 text-white': link.active }"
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



