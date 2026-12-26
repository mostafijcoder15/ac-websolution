<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { Edit, Trash2, FileDown, Eye } from 'lucide-vue-next';
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import Swal from 'sweetalert2';
import flatpickr from 'flatpickr';
import type { Paginator } from '@/types/pagination';

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Freelancer Payment Report',
        href: route('freelancer.payment-report'),
    },
];

interface FreelancerPayment {
    id: number;
    voucher_no: string;
    transaction_date: string;
    description: string | null;
    total_debit: number | string;
    freelancer?: { id: number; name: string } | null;
}

const props = defineProps<{
    journals: Paginator<FreelancerPayment>;
    freelancers: Array<{ id: number; name: string }>;
    filters: {
        search?: string;
        freelancer_id?: string | number;
        from_date?: string;
        to_date?: string;
    };
}>();

const form = useForm({
    search: props.filters?.search ?? '',
    freelancer_id: props.filters?.freelancer_id ? String(props.filters.freelancer_id) : '',
    from_date: props.filters?.from_date ?? '',
    to_date: props.filters?.to_date ?? '',
});

function applyFilters() {
    form.get(route('freelancer.payment-report'), { preserveState: true, preserveScroll: true, replace: true });
}

const fromDateRef = ref<HTMLInputElement | null>(null);
const toDateRef = ref<HTMLInputElement | null>(null);
let fpFrom: any = null;
let fpTo: any = null;

onMounted(() => {
    if (fromDateRef.value) {
        fpFrom = flatpickr(fromDateRef.value, {
            dateFormat: 'd-m-Y',
            defaultDate: form.from_date || undefined,
            maxDate: 'today',
            onChange: (_, dateStr) => (form.from_date = dateStr),
        });
    }

    if (toDateRef.value) {
        fpTo = flatpickr(toDateRef.value, {
            dateFormat: 'd-m-Y',
            defaultDate: form.to_date || undefined,
            maxDate: 'today',
            onChange: (_, dateStr) => (form.to_date = dateStr),
        });
    }
});

onBeforeUnmount(() => {
    if (fpFrom) fpFrom.destroy();
    if (fpTo) fpTo.destroy();
});

function resetFilters() {
    form.reset();
    if (fpFrom) fpFrom.clear();
    if (fpTo) fpTo.clear();
    router.get(route('freelancer.payment-report'));
}

const pdfUrl = computed(() => {
    const params = new URLSearchParams();
    Object.entries(props.filters ?? {}).forEach(([key, value]) => {
        if (value !== undefined && value !== null && value !== '') {
            params.append(key, String(value));
        }
    });
    const query = params.toString();
    return route('freelancer.payment-report.pdf') + (query ? '?' + query : '');
});

function formatDate(date: string | null) {
    if (!date) return '—';
    const d = new Date(date);
    if (isNaN(d.getTime())) return date;
    const day = String(d.getDate()).padStart(2, '0');
    const month = String(d.getMonth() + 1).padStart(2, '0');
    return `${day}-${month}-${d.getFullYear()}`;
}

function amount(value: number | string) {
    return Number(value || 0).toFixed(2);
}

function confirmDelete(id: number) {
    Swal.fire({
        title: 'Are you sure?',
        text: 'This payment and its journal entry will be deleted!',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#e3342f',
        cancelButtonColor: '#6c757d',
        confirmButtonText: 'Yes, delete it!',
    }).then((result) => {
        if (result.isConfirmed) {
            router.delete(route('freelancer.payment.delete', id), {
                preserveScroll: true,
                onSuccess: () => {
                    Swal.fire('Deleted!', 'The freelancer payment has been deleted.', 'success');
                },
                onError: () => {
                    Swal.fire('Error!', 'Something went wrong.', 'error');
                },
            });
        }
    });
}
</script>

<template>
    <Head title="Freelancer Payment Report" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-4 overflow-x-auto rounded-xl p-4">
            <!-- Filter -->
            <div class="mb-2 rounded-lg bg-gray-200 shadow">
                <div class="p-4">
                    <div class="mb-3 flex items-center justify-between">
                        <h6 class="flex items-center font-semibold text-gray-900">
                            <i class="bi bi-funnel me-1 mr-1"></i> Filter
                        </h6>
                    </div>

                    <form @submit.prevent="applyFilters" class="space-y-6">
                        <div class="grid grid-cols-1 items-end gap-3 md:grid-cols-12">
                            <div class="md:col-span-3">
                                <label class="mb-1 block text-xs font-semibold text-gray-700">
                                    Search
                                </label>
                                <input
                                    v-model="form.search"
                                    type="text"
                                    placeholder="Journal no, freelancer or description"
                                    class="w-full rounded-md border border-indigo-200 bg-white px-3 py-2 text-sm text-gray-900 focus:border-indigo-500 focus:ring-1 focus:ring-indigo-50"
                                />
                            </div>

                            <div class="md:col-span-3">
                                <label class="mb-1 block text-xs font-semibold text-gray-700">
                                    Freelancer
                                </label>
                                <select
                                    v-model="form.freelancer_id"
                                    class="w-full rounded-md border border-indigo-200 bg-white px-3 py-2 text-sm text-gray-900 focus:border-indigo-500 focus:ring-indigo-500"
                                >
                                    <option value="">All Freelancers</option>
                                    <option
                                        v-for="freelancer in props.freelancers"
                                        :key="freelancer.id"
                                        :value="freelancer.id"
                                    >
                                        {{ freelancer.name }}
                                    </option>
                                </select>
                            </div>

                            <div class="md:col-span-2">
                                <label class="mb-1 block text-xs font-semibold text-gray-700">
                                    From Date
                                </label>
                                <input
                                    ref="fromDateRef"
                                    v-model="form.from_date"
                                    type="text"
                                    placeholder="dd-mm-yyyy"
                                    class="w-full rounded-md border border-indigo-200 bg-white px-3 py-2 text-sm text-gray-900 focus:border-indigo-500 focus:ring-1 focus:ring-indigo-50"
                                />
                            </div>

                            <div class="md:col-span-2">
                                <label class="mb-1 block text-xs font-semibold text-gray-700">
                                    To Date
                                </label>
                                <input
                                    ref="toDateRef"
                                    v-model="form.to_date"
                                    type="text"
                                    placeholder="dd-mm-yyyy"
                                    class="w-full rounded-md border border-indigo-200 bg-white px-3 py-2 text-sm text-gray-900 focus:border-indigo-500 focus:ring-1 focus:ring-indigo-50"
                                />
                            </div>

                            <div class="flex gap-2 md:col-span-2">
                                <button
                                    type="submit"
                                    :disabled="form.processing"
                                    class="flex items-center justify-center rounded-lg bg-blue-900 px-4 py-2 text-white hover:bg-blue-500"
                                >
                                    <i class="bi bi-search mr-1"></i> Generate
                                </button>
                                <button
                                    type="button"
                                    @click="resetFilters"
                                    class="flex items-center justify-center rounded-lg border border-gray-300 bg-red-700 px-4 py-2 text-white hover:bg-red-400"
                                >
                                    Reset
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Title + PDF -->
            <div class="mb-1 mt-2 flex w-full items-center">
                <h2 class="text-xl font-bold tracking-wide text-gray-800">Freelancer Payment Report</h2>
                <div class="ml-auto flex gap-2">
                    <a
                        :href="pdfUrl"
                        target="_blank"
                        class="inline-flex items-center gap-2 rounded-md bg-red-700 px-4 py-2 font-semibold text-white hover:bg-blue-900"
                    >
                        <FileDown class="h-4 w-4" />
                        Download PDF
                    </a>
                </div>
            </div>

            <div class="overflow-x-auto rounded-xl border border-gray-200 bg-white shadow-sm">
                <table class="min-w-full border-collapse text-left text-sm">
                    <thead class="sticky top-0 bg-blue-900 text-gray-100">
                        <tr>
                            <th class="w-10 border px-4 py-2">Sl</th>
                            <th class="border px-4 py-2">Journal No</th>
                            <th class="border px-4 py-2">Date</th>
                            <th class="border px-4 py-2">Freelancer</th>
                            <th class="border px-4 py-2">Description</th>
                            <th class="border px-4 py-2 text-right">Amount</th>
                            <th class="border px-4 py-2 text-center">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        <tr v-if="!props.journals.data || props.journals.data.length === 0">
                            <td colspan="7" class="py-4 text-center font-medium text-red-600">
                                ⚠️ No data found
                            </td>
                        </tr>
                        <tr
                            v-for="(journal, index) in props.journals.data"
                            :key="journal.id"
                            class="hover:bg-gray-50"
                        >
                            <td class="border px-4 py-3 text-gray-900">
                                {{
                                    ((props.journals.current_page || 1) - 1) *
                                        (props.journals.per_page || 40) +
                                    index +
                                    1
                                }}
                            </td>
                            <td class="border px-4 py-3 font-medium text-gray-900">{{ journal.voucher_no }}</td>
                            <td class="border px-4 py-3 text-gray-900">{{ formatDate(journal.transaction_date) }}</td>
                            <td class="border px-4 py-3 text-gray-900">{{ journal.freelancer?.name ?? '—' }}</td>
                            <td class="border px-4 py-3 text-gray-900">{{ journal.description ?? '—' }}</td>
                            <td class="border px-4 py-3 text-right font-semibold text-gray-900">{{ amount(journal.total_debit) }}</td>
                            <td class="border px-4 py-2">
                                <div class="flex items-center gap-2">
                                    <Link
                                        :href="route('freelancer.payment.show', journal.id)"
                                        class="rounded-md border border-blue-200 px-3 py-1.5 text-xs font-medium text-green-600 hover:bg-blue-50 hover:text-green-800"
                                        title="Details"
                                    >
                                        <Eye class="h-5 w-5" />
                                    </Link>
                                    <Link
                                        :href="route('freelancer.payment.edit', journal.id)"
                                        class="rounded-md border border-blue-200 px-3 py-1.5 text-xs font-medium text-blue-600 hover:bg-blue-50 hover:text-green-800"
                                        title="Edit"
                                    >
                                        <Edit class="h-5 w-5" />
                                    </Link>
                                    <button
                                        type="button"
                                        @click="confirmDelete(journal.id)"
                                        class="rounded-md border border-blue-200 px-3 py-1.5 text-xs font-medium text-red-600 hover:bg-blue-50 hover:text-red-800"
                                        title="Delete"
                                    >
                                        <Trash2 class="h-5 w-5" />
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

                <div
                    v-if="props.journals.total > props.journals.per_page"
                    class="mt-4 flex justify-center space-x-1"
                >
                    <template v-for="link in props.journals.links" :key="link.label">
                        <Link
                            v-if="link.url"
                            :href="link.url"
                            class="rounded border px-3 py-1 text-black"
                            :class="{
                                'bg-green-600 text-white': link.active,
                                'hover:bg-gray-100': !link.active,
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
