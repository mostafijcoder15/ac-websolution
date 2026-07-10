<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { purchase } from '@/routes';
// import { reactive } from 'vue';
// import axios from 'axios';
import { type BreadcrumbItem } from '@/types';
import Swal from 'sweetalert2'
import { Head, Link, router, usePage} from '@inertiajs/vue3';
import { Edit, Trash2, Eye } from 'lucide-vue-next'
import dayjs from "dayjs";
// import { route } from 'ziggy-js';

//const page = usePage();
//const auth_user = page.props.auth.user


const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Purchase Voucher List',
        href: purchase().url,
    },
];

const props = defineProps<{
    vouchers: Array<any>;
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
    <Head title="Purchase Voucher List" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-4 overflow-x-auto rounded-xl p-4">
            <Link :href="`purchase/create`" class="text-end "><button class="px-5 py-2 bg-red-600 text-white font-semibold rounded-lg shadow hover:bg-blue-900">Add New Purchase </button></Link>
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
                            <td colspan="8" class="text-center py-4 text-red-600 font-medium">
                               ⚠️ No data found
                            </td>
                        </tr>
                        <!-- Row -->
                        <tr v-for="(voucher,index) in props.vouchers.data" :key="voucher.id" class="hover:bg-gray-50" v-else>
                            <td class="px-4 py-3 border text-gray-900">
                                {{ index + 1 }}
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
                                <div class="font-medium text-gray-900">{{ voucher.currency }} {{ Number(voucher.total_amount) }}</div>
                                <div class="font-medium text-gray-900" v-if="voucher.currency === 'USD'">
                                    {{ 'BDT' }} {{ Number(voucher.total_amount_bdt) }}<br>
                                    Exchange Rate <br>{{ Number(voucher.exchange_rate) }} TK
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
                                        'border-blue-200 bg-blue-50 text-blue-700': voucher.payment_type === 'Card',
                                        'bg-pink-50 text-pink-700 border-pink-200': voucher.payment_type === 'Mobile Banking',
                                        'bg-gray-50 text-gray-700 border-gray-300': voucher.payment_type === 'Other'
                                    }"
                                >
                                    {{ voucher.payment_type }}
                                </span>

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
