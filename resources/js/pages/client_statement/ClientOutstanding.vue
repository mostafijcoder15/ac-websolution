<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { clientOutstanding } from '@/routes';
// import { reactive } from 'vue';
// import axios from 'axios';
import { type BreadcrumbItem } from '@/types';
import type { Paginator } from '@/types/pagination';

import { Head, Link, router, usePage, useForm} from '@inertiajs/vue3';
import { Eye, FileDown } from 'lucide-vue-next'
// import { route } from 'ziggy-js';

const page = usePage();
const auth_user = page.props.auth.user


const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Client Report',
        href: clientOutstanding().url,
    },
];

interface Client {
    id: number
    name: string
    email: string
    phone: string
    client_type: string
    total_invoice: number
    total_paid: number
    total_due: number
}

interface ClientListItem {
    id: number
    name: string
}

const props = defineProps<{
    clients: Paginator<Client>       // ✅ Object with .data, .links, .total etc.
    clientList: ClientListItem[]     // ✅ plain array — just a dropdown list
    filters: {
        search?: string
        client_id?: string | number
    }
    summary: {
        total_invoice_amount: number
        total_paid_amount: number
        total_due_amount: number
    }
}>()

const form = useForm({
    search: props.filters?.search || '',
    client_id: props.filters?.client_id || '',
})

function filter() {
    form.get('/client-outstanding')
}



function reset() {
    form.search = ''
    form.client_id = ''

    router.get('/client-outstanding')
}


</script>

<template>
    <Head title="Client Report" />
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
                                <label class="block text-xs font-semibold text-gray-700 mb-1">
                                    Client
                                </label>

                                <select
                                    v-model="form.client_id"
                                    class="w-full rounded-md border border-indigo-200 bg-white px-3 py-2 text-sm text-gray-900"
                                >
                                    <option value="">All Clients</option>

                                    <option
                                        v-for="client in props.clientList"
                                        :key="client.id"
                                        :value="client.id"
                                    >
                                        {{ client.name }}
                                    </option>
                                </select>
                            </div>

                            <div class="md:col-span-6">
                                <label class="block text-xs font-semibold text-gray-700 mb-1">Search</label>
                                <input v-model="form.search"
                                    type="text"
                                    placeholder="Search by phone or email"
                                    class="w-full rounded-md border border-indigo-200 bg-white px-3 py-2
                                    text-sm text-gray-900 focus:border-indigo-500 focus:ring-1 focus:ring-indigo-50"
                                    />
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

            <div class="bg-white border border-gray-200 rounded-xl shadow-sm p-5 mb-5">

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-sm">
                    <!-- Total -->
                    <div class="bg-gray-50 rounded-lg p-4">
                        <p class="text-gray-500 mb-1">Total Invoice Amount</p>
                        <p class="text-lg font-semibold text-gray-900">
                            BDT {{ parseFloat(summary?.total_invoice_amount || 0).toFixed(2) }}
                        </p>
                    </div>

                    <!-- Paid -->
                    <div class="bg-green-50 rounded-lg p-4">
                        <p class="text-green-600 mb-1">Paid</p>
                        <p class="text-lg font-semibold text-green-700">
                            BDT {{ parseFloat(summary?.total_paid_amount || 0).toFixed(2) }}
                        </p>
                    </div>
                    <!-- Due -->
                    <div class="bg-red-50 rounded-lg p-4 border border-red-100">
                        <p class="text-red-600 mb-1">Due Amount</p>
                        <p class="text-lg font-bold text-red-600">
                            BDT {{ parseFloat(summary?.total_due_amount || 0).toFixed(2) }}
                        </p>
                    </div>
                </div>
            </div>
            <div class="flex w-full items-center mt-4 mb-3">
                <h2 class="text-xl font-bold text-gray-800 tracking-wide">
                    🏦 Client Report
                </h2>
                <div class="ml-auto">
                    <a :href="route('client-outstanding.pdf', { search: form.search, client_id: form.client_id })"
                       class="inline-flex items-center gap-1.5 px-4 py-2 bg-green-600 text-white font-semibold rounded-lg shadow hover:bg-green-700 text-sm">
                        <FileDown class="w-4 h-4" /> Download PDF
                    </a>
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
                        <th class="px-4 py-2 border">Contact</th>
                        <th class="px-4 py-2 border text-right">Total Invoice </th>
                        <th class="px-4 py-2 border text-right">Paid </th>
                        <th class="px-4 py-2 border text-right">Due </th>
                        <th class="px-4 py-2 border text-center">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        <tr v-if="!props.clients.data || props.clients.data.length === 0">
                            <td colspan="6" class="text-center py-4 text-red-600 font-medium">
                               ⚠️ No data found
                            </td>
                        </tr>
                        <!-- Row -->
                        <tr v-for="(client,index) in props.clients.data" :key="client.id"  :class="[
                                'hover:bg-gray-50',
                                client.total_due > 0 ? 'bg-red-50' : ''
                            ]"  v-else>
                            <td class="px-4 py-3 border text-gray-900">
                                {{ ((props.clients.current_page || 1) - 1) * (props.clients.per_page || 40) + index + 1 }}
                            </td>
                            <td class="px-4 py-3 border">
                                <div class="font-medium text-gray-900">{{ client.name }}</div>
                                <span
                                    class="text-gray-400 text-xs font-medium"
                                    >
                                    {{ client.client_type == 'Local' ? 'Local' : 'International' }}
                                </span>
                            </td>
                            <td class="px-4 py-2 border">
                                <div>
                                    <div class="font-medium text-gray-900">{{ client.email }}</div>
                                    <div class="text-xs text-gray-500">{{ client.phone }}</div>
                                </div>
                            </td>

                            <td class="px-4 py-2 border text-gray-900 text-right">
                                <div class="font-medium text-gray-900" v-if="client.total_invoice > 0">{{ parseFloat(client.total_invoice || 0).toFixed(2) }}</div>
                            </td>

                            <td class="px-4 py-2 border text-gray-900 text-right">
                                <div class="font-medium text-green-700" v-if="client.total_paid > 0">{{ parseFloat(client.total_paid || 0).toFixed(2) }}</div>
                            </td>
                            <td class="px-4 py-2 border text-gray-700 text-right text-bold">
                                <div class="font-medium text-red-900" v-if="client.total_due > 0">{{ parseFloat(client.total_due || 0).toFixed(2) }}</div>
                            </td>
                            <td class="px-4 py-2 border">
                                <div class="flex items-center gap-2">
                                     <Link :href="`client-statement/${client.id}`">
                                        <button class="text-green-600 hover:text-green-800 rounded-md border border-green-200 px-3 py-1.5 text-xs font-medium hover:bg-blue-50">
                                        <Eye class="w-5 h-5" />
                                        </button>
                                    </Link>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div v-if="props.clients.total > props.clients.per_page" class="mt-4 flex justify-center space-x-1">
                <template v-for="link in props.clients.links" :key="link.label">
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
