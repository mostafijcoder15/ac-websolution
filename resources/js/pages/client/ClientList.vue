<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { client } from '@/routes';
// import { reactive } from 'vue';
// import axios from 'axios';
import { type BreadcrumbItem } from '@/types';
import Swal from 'sweetalert2'
import { Head, Link, router, useForm} from '@inertiajs/vue3';
import { Edit, Trash2, Eye } from 'lucide-vue-next'
import type { Paginator } from '@/types/pagination';


// const page = usePage();
// const auth_user = page.props.auth.user


const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Client List',
        href: client().url,
    },
];

interface Client {
    id: number
    name: string
    email: string
    phone: string
    address?: string
    attention?: string
    client_type: 'Local' | 'International'
}

interface Filters {
    search?: string
    client_type?: string
}

const props = defineProps<{
    clientList: Paginator<Client>
    filters: Filters
}>()


const form = useForm({
    search: props.filters?.search || '',
    client_type: props.filters?.client_type || '',
})

function filter() {
    form.get('/client-list')
}

function reset() {
    form.reset()
    router.get('/client-list')
}



function confirmDelete(id:any) {
  Swal.fire({
    title: 'Are you sure?',
    text: 'This client will be permanently deleted!',
    icon: 'warning',
    showCancelButton: true,
    confirmButtonColor: '#e3342f',
    cancelButtonColor: '#6c757d',
    confirmButtonText: 'Yes, delete it!'
  }).then((result) => {
    if (result.isConfirmed) {
      router.delete(`client/delete/${id}`, {
        onSuccess: () => {
          Swal.fire('Deleted!', 'The client has been deleted.', 'success')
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
    <Head title="Client List" />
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

                            <div class="md:col-span-6">
                                <label class="block text-xs font-semibold text-gray-700 mb-1">Search</label>
                                <input v-model="form.search"
                                    type="text"
                                    placeholder="Search by name, phone or email"
                                    class="w-full rounded-md border border-indigo-200 bg-white px-3 py-2
                                    text-sm text-gray-900 focus:border-indigo-500 focus:ring-1 focus:ring-indigo-50"
                                    />
                            </div>
                            <!-- Account -->
                            <div class="md:col-span-4">
                                <label class="block text-xs font-semibold text-gray-700 mb-1">Client Type</label>
                                <select v-model="form.client_type" class="w-full bg-color border border-indigo-200 placeholder-gray-400 text-gray-900 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm py-2 px-3"
                                    >
                                    <option value="">-- Select Type --</option>
                                    <option value="Local">Local</option>
                                    <option value="International">International</option>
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
                    🏦 Client List
                </h2>
                <div class="ml-auto flex gap-2">
                    <Link :href="`client/create`" class="text-end">
                    <button
                        class="px-5 py-2 bg-red-600 text-white font-semibold rounded-lg shadow hover:bg-blue-900">
                        Add Client
                    </button>
                </Link>
                </div>
            </div>
            <!-- <Link :href="`client/create`" class="text-end "><button class="px-5 py-2 bg-red-600 text-white font-semibold rounded-lg shadow hover:bg-blue-900">Add Client</button></Link> -->
             <div class="overflow-x-auto rounded-xl border border-gray-200 bg-white shadow-sm">
                <table class="min-w-full border-collapse text-left text-sm">
                    <thead class="sticky top-0 bg-blue-900 text-gray-100 text-bold">
                        <tr>
                        <th class="px-4 py-2 border">
                            Sl
                        </th>
                        <th class="px-4 py-2 border">Name</th>
                        <th class="px-4 py-2 border">Email</th>
                        <th class="px-4 py-2 border">Phone</th>
                        <th class="px-4 py-2 border">Client Type</th>
                        <th class="px-4 py-2 border">Address</th>
                        <th class="px-4 py-2 border text-center">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        <tr v-if="!props.clientList.data || props.clientList.data.length === 0">
                            <td colspan="6" class="text-center py-4 text-red-600 font-medium">
                               ⚠️ No data found
                            </td>
                        </tr>
                        <!-- Row -->
                        <tr v-for="(client,index) in props.clientList.data" :key="client.id" class="hover:bg-gray-50" v-else>
                            <td class="px-4 py-3 border text-gray-900">
                                {{ ((props.clientList.current_page || 1) - 1) * (props.clientList.per_page || 40) + index + 1 }}
                            </td>
                            <td class="px-4 py-3 border">
                                <div class="font-medium text-gray-900">{{ client.name }}</div>
                                <div class="font-medium text-gray-400" v-if="client.attention">ATN : {{ client.attention }}</div>
                            </td>
                            <td class="px-4 py-2 border">
                                <div>
                                    <div class="font-medium text-gray-900">{{ client.email }}</div>
                                    <!-- <div class="text-xs text-gray-500">{{ client.phone }}</div> -->
                                </div>
                            </td>
                            <td class="px-4 py-2 border">
                                <div>
                                    <!-- <div class="font-medium text-gray-900">{{ client.email }}</div> -->
                                    <div class="text-xs text-gray-500">{{ client.phone }}</div>
                                </div>
                            </td>
                            <td class="px-4 py-2 border text-gray-900">
                                <span
                                    class="inline-flex items-center rounded-full border px-2.5 py-1 text-xs font-medium"
                                    :class="client.client_type == 'Local'
                                        ? 'border-purple-200 bg-purple-50 text-purple-700'
                                        : 'border-indigo-200 bg-indigo-50 text-indigo-700'"
                                    >
                                    {{ client.client_type == 'Local' ? 'Local' : 'International' }}
                                </span>
                            </td>

                            <td class="px-4 py-2 border">
                                 <div class="text-xs text-gray-600">{{ client.address }}</div>
                            </td>
                            <td class="px-4 py-2 border">
                                <div class="flex items-center gap-2">
                                    <Link :href="`client/edit/${client.id}`">
                                        <button class="text-blue-600 hover:text-green-800 rounded-md border border-blue-200 px-3 py-1.5 text-xs font-medium hover:bg-blue-50">
                                        <Edit class="w-5 h-5" />
                                        </button>
                                    </Link>
                                    <button  @click="confirmDelete(client.id)" class="text-red-600 hover:text-red-800 rounded-md border border-blue-200 px-3 py-1.5 text-xs font-medium hover:bg-blue-50">
                                    <Trash2 class="w-5 h-5" />
                                    </button>

                                     <Link :href="`client-statement/${client.id}`">
                                        <button class="text-green-600 hover:text-green-800 rounded-md border border-green-200 px-3 py-1.5 text-xs font-medium hover:bg-blue-50">
                                        <Eye class="w-5 h-5" />
                                        </button>
                                    </Link>

                                     <!-- <Link :href="`client/show/${client.id}`">
                                        <button class="text-green-600 hover:text-green-800 rounded-md border border-green-200 px-3 py-1.5 text-xs font-medium hover:bg-blue-50">
                                        <Eye class="w-5 h-5" />
                                        </button>
                                    </Link> -->
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div v-if="props.clientList.total > props.clientList.per_page" class="mt-4 flex justify-center space-x-1">
                <template v-for="link in props.clientList.links" :key="link.label">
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
