<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue'
import { Head, Link, router, useForm } from '@inertiajs/vue3'
import { ref, computed, onMounted, onBeforeUnmount } from 'vue'
import flatpickr from 'flatpickr'
import Swal from 'sweetalert2'
import dayjs from 'dayjs'
import { Edit, Trash2, Eye } from 'lucide-vue-next'
import { type BreadcrumbItem } from '@/types'
import type { Paginator } from '@/types/pagination'
import Treeselect from '@zanmato/vue3-treeselect'

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Contra Vouchers', href: '/contra' },
]

interface Account {
    id: number
    account_code: string
    account_name: string
    parent_id?: number | null
}

interface ContraVoucher {
    id: number
    voucher_no: string
    voucher_date: string
    amount: number | string
    description?: string | null
    from_account?: Account
    to_account?: Account
}

interface Filters {
    voucher_no?: string | null
    from_account_id?: string | number | null
    to_account_id?: string | number | null
    from_date?: string | null
    to_date?: string | null
}

const props = defineProps<{
    vouchers: Paginator<ContraVoucher>
    accounts: Account[]
    filters: Filters
}>()

const form = useForm({
    voucher_no: props.filters?.voucher_no ?? '',
    from_account_id: props.filters?.from_account_id ? Number(props.filters.from_account_id) : null,
    to_account_id: props.filters?.to_account_id ? Number(props.filters.to_account_id) : null,
    from_date: props.filters?.from_date ?? '',
    to_date: props.filters?.to_date ?? '',
})

function buildTree(list: Account[]) {
    const map: Record<number, { id: number; label: string; parent_id: number | null; children: any[] }> = {}
    const roots: any[] = []

    list.forEach(item => {
        map[item.id] = {
            id: Number(item.id),
            label: `${item.account_code} — ${item.account_name}`,
            parent_id: item.parent_id ? Number(item.parent_id) : null,
            children: [],
        }
    })

    list.forEach(item => {
        const id = Number(item.id)
        const parentId = item.parent_id ? Number(item.parent_id) : null

        if (parentId && map[parentId]) {
            map[parentId].children.push(map[id])
        } else {
            roots.push(map[id])
        }
    })

    function clean(nodes: any[]) {
        nodes.forEach(node => {
            if (node.children.length === 0) {
                delete node.children
            } else {
                clean(node.children)
            }
        })
    }

    clean(roots)
    return roots
}

const treeOptions = computed(() => buildTree(props.accounts ?? []))

const fromDateRef = ref<HTMLInputElement | null>(null)
const toDateRef = ref<HTMLInputElement | null>(null)
let fpFrom: flatpickr.Instance | null = null
let fpTo: flatpickr.Instance | null = null

function filter() {
    form.get(route('contra'))
}

function reset() {
    form.reset()
    router.get(route('contra'))
}

function downloadPdf() {
    const params = new URLSearchParams()
    if (form.voucher_no)        params.set('voucher_no', String(form.voucher_no))
    if (form.from_account_id)   params.set('from_account_id', String(form.from_account_id))
    if (form.to_account_id)     params.set('to_account_id', String(form.to_account_id))
    if (form.from_date)         params.set('from_date', form.from_date)
    if (form.to_date)           params.set('to_date', form.to_date)

    window.open(`/contra/pdf?${params.toString()}`, '_blank')
}

function confirmDelete(id: number) {
    Swal.fire({
        title: 'Are you sure?',
        text: 'This contra voucher will be permanently deleted!',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#e3342f',
        cancelButtonColor: '#6c757d',
        confirmButtonText: 'Yes, delete it!',
    }).then((result) => {
        if (result.isConfirmed) {
            router.delete(`/contra/delete/${id}`, {
                onSuccess: () => Swal.fire('Deleted!', 'The contra voucher has been deleted.', 'success'),
                onError: () => Swal.fire('Error!', 'Something went wrong.', 'error'),
            })
        }
    })
}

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
    if (fpFrom) fpFrom.destroy()
    if (fpTo) fpTo.destroy()
})
</script>

<template>
    <Head title="Contra Vouchers" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-4 overflow-x-auto rounded-xl p-4">
            <!-- Filters -->
            <div class="bg-gray-200 shadow rounded-lg mb-2">
                <div class="p-4">
                    <h6 class="text-gray-900 font-semibold mb-3">Filter</h6>
                    <form @submit.prevent="filter">
                        <div class="grid grid-cols-1 md:grid-cols-12 gap-3 items-end">
                            <div class="md:col-span-2">
                                <label class="block text-xs font-semibold text-gray-700 mb-1">Voucher No</label>
                                <input
                                    v-model="form.voucher_no"
                                    type="text"
                                    placeholder="Search voucher no"
                                    class="w-full rounded-md border border-indigo-200 bg-white px-3 py-2 text-sm text-gray-900"
                                />
                            </div>

                            <div class="md:col-span-2">
                                <label class="block text-xs font-semibold text-gray-700 mb-1">From Account</label>
                                <Treeselect
                                    v-model="form.from_account_id"
                                    :options="treeOptions"
                                    :multiple="false"
                                    :disable-branch-nodes="true"
                                    :searchable="true"
                                    :clearable="true"
                                    :append-to-body="true"
                                    :max-height="300"
                                    :z-index="9999"
                                    placeholder="All"
                                    class="text-gray-900 journal-treeselect"
                                />
                            </div>

                            <div class="md:col-span-2">
                                <label class="block text-xs font-semibold text-gray-700 mb-1">To Account</label>
                                <Treeselect
                                    v-model="form.to_account_id"
                                    :options="treeOptions"
                                    :multiple="false"
                                    :disable-branch-nodes="true"
                                    :searchable="true"
                                    :clearable="true"
                                    :append-to-body="true"
                                    :max-height="300"
                                    :z-index="9999"
                                    placeholder="All"
                                    class="text-gray-900 journal-treeselect"
                                />
                            </div>

                            <div class="md:col-span-2">
                                <label class="block text-xs font-semibold text-gray-700 mb-1">From Date</label>
                                <input ref="fromDateRef" type="text" placeholder="DD-MM-YYYY"
                                    class="w-full rounded-md border border-indigo-200 bg-white px-3 py-2 text-sm text-gray-900" />
                            </div>

                            <div class="md:col-span-2">
                                <label class="block text-xs font-semibold text-gray-700 mb-1">To Date</label>
                                <input ref="toDateRef" type="text" placeholder="DD-MM-YYYY"
                                    class="w-full rounded-md border border-indigo-200 bg-white px-3 py-2 text-sm text-gray-900" />
                            </div>

                            <div class="md:col-span-2 flex gap-2">
                                <button type="submit" class="bg-blue-900 text-white px-4 py-2 rounded-lg hover:bg-blue-700">
                                    Search
                                </button>
                                <button type="button" @click="reset" class="bg-red-700 text-white px-4 py-2 rounded-lg hover:bg-red-500">
                                    Reset
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Header -->
            <div class="flex w-full items-center mt-4 mb-3">
                <h2 class="text-xl font-bold text-gray-800 tracking-wide">Contra Voucher List</h2>
                <div class="ml-auto flex gap-2">
                    <button
                        type="button"
                        @click="downloadPdf"
                        class="inline-flex items-center gap-1.5 px-4 py-2 bg-green-600 hover:bg-green-700 text-white text-sm font-semibold rounded-lg shadow transition"
                    >
                        PDF
                    </button>
                    <Link href="/contra/create">
                        <button class="px-5 py-2 bg-red-600 text-white font-semibold rounded-lg shadow hover:bg-blue-900">
                            Add New
                        </button>
                    </Link>
                </div>
            </div>

            <!-- Table -->
            <div class="overflow-x-auto rounded-xl border border-gray-200 bg-white shadow-sm">
                <table class="min-w-full border-collapse text-left text-sm">
                    <thead class="sticky top-0 bg-blue-900 text-gray-100">
                        <tr>
                            <th class="px-4 py-2 border">Sl</th>
                            <th class="px-4 py-2 border">Voucher No</th>
                            <th class="px-4 py-2 border">Date</th>
                            <th class="px-4 py-2 border">From Account</th>
                            <th class="px-4 py-2 border">To Account</th>
                            <th class="px-4 py-2 border">Amount</th>
                            <th class="px-4 py-2 border">Description</th>
                            <th class="px-4 py-2 border text-center">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        <tr v-if="!vouchers.data || vouchers.data.length === 0">
                            <td colspan="8" class="text-center py-4 text-red-600 font-medium">No data found</td>
                        </tr>
                        <tr v-for="(voucher, index) in vouchers.data" :key="voucher.id" class="hover:bg-gray-50" v-else>
                            <td class="px-4 py-3 border text-gray-900">
                                {{ ((vouchers.current_page || 1) - 1) * (vouchers.per_page || 40) + index + 1 }}
                            </td>
                            <td class="px-4 py-3 border font-medium text-gray-900">{{ voucher.voucher_no }}</td>
                            <td class="px-4 py-3 border text-gray-900">{{ dayjs(voucher.voucher_date).format('DD-MM-YYYY') }}</td>
                            <td class="px-4 py-3 border text-gray-700">{{ voucher.from_account?.account_name ?? '—' }}</td>
                            <td class="px-4 py-3 border text-gray-700">{{ voucher.to_account?.account_name ?? '—' }}</td>
                            <td class="px-4 py-3 border font-medium text-gray-900">{{ Number(voucher.amount).toFixed(2) }}</td>
                            <td class="px-4 py-3 border text-gray-700">{{ voucher.description || '—' }}</td>
                            <td class="px-4 py-2 border">
                                <div class="flex items-center gap-2">
                                    <Link :href="`/contra/edit/${voucher.id}`">
                                        <button class="text-blue-600 rounded-md border border-blue-200 px-3 py-1.5 hover:bg-blue-50">
                                            <Edit class="w-5 h-5" />
                                        </button>
                                    </Link>
                                    <Link :href="`/contra/show/${voucher.id}`">
                                        <button class="text-green-600 rounded-md border border-green-200 px-3 py-1.5 hover:bg-green-50">
                                            <Eye class="w-5 h-5" />
                                        </button>
                                    </Link>
                                    <button @click="confirmDelete(voucher.id)" class="text-red-600 rounded-md border border-red-200 px-3 py-1.5 hover:bg-red-50">
                                        <Trash2 class="w-5 h-5" />
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <div v-if="vouchers.total > vouchers.per_page" class="mt-4 flex justify-center space-x-1">
                <template v-for="link in vouchers.links" :key="link.label">
                    <Link
                        v-if="link.url"
                        :href="link.url"
                        class="px-3 py-1 rounded border text-black"
                        :class="{ 'bg-green-600 text-white': link.active, 'hover:bg-gray-100': !link.active }"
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
