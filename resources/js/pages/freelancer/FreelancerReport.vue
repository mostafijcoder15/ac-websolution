<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { Edit, Eye, FileDown, Trash2 } from 'lucide-vue-next';
import { ref } from 'vue';
import Swal from 'sweetalert2';
import { toast } from 'vue3-toastify';
import BaseModal from '@/components/ui/BaseModal.vue';
import FreelancerForm from '@/pages/freelancer/Partials/FreelancerForm.vue';
import type { Paginator } from '@/types/pagination';

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Freelancer List',
        href: route('freelancer.index'),
    },
];

interface Freelancer {
    id: number;
    name: string;
    phone: string | null;
    email: string | null;
    status: number;
    project_name: string | null;
    project_type: string;
    total_payment: number;
}

const props = defineProps<{
    freelancers: Paginator<Freelancer>;
    filters: {
        search?: string;
        project_type?: string;
        status?: string | number;
    };
}>();

const form = useForm({
    search: props.filters?.search ?? '',
    project_type: props.filters?.project_type ?? '',
    status: props.filters?.status !== undefined && props.filters?.status !== null ? String(props.filters.status) : '',
});

function applyFilters() {
    form.get(route('freelancer.index'), { preserveState: true, preserveScroll: true, replace: true });
}

function resetFilters() {
    form.reset();
    router.get(route('freelancer.index'));
}

const showModal = ref(false);
const isEditMode = ref(false);
const selectedFreelancer = ref<Freelancer | null>(null);

function openCreateModal() {
    isEditMode.value = false;
    selectedFreelancer.value = null;
    showModal.value = true;
}

function openEditModal(freelancer: Freelancer) {
    isEditMode.value = true;
    selectedFreelancer.value = freelancer;
    showModal.value = true;
}

function confirmDelete(id: number) {
    Swal.fire({
        title: 'Are you sure?',
        text: 'This freelancer will be permanently deleted!',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#e3342f',
        cancelButtonColor: '#6c757d',
        confirmButtonText: 'Yes, delete it!',
    }).then((result) => {
        if (result.isConfirmed) {
            router.delete(route('freelancer.delete', id), {
                onSuccess: () => {
                    Swal.fire('Deleted!', 'The freelancer has been deleted.', 'success');
                },
                onError: () => {
                    Swal.fire('Error!', 'Something went wrong.', 'error');
                },
            });
        }
    });
}

function confirmToggle(freelancer: Freelancer, event: Event) {
    const newStatus = freelancer.status == 1 ? 0 : 1;
    const statusText = newStatus == 1 ? 'activate' : 'deactivate';
    const target = event.target as HTMLInputElement;

    target.checked = freelancer.status == 1;

    Swal.fire({
        title: `Are you sure you want to ${statusText} this freelancer?`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Yes',
        cancelButtonText: 'No',
        reverseButtons: true,
    }).then((result) => {
        if (result.isConfirmed) {
            router.post(
                route('freelancer.toggle-status', freelancer.id),
                {},
                {
                    preserveScroll: true,
                    onSuccess: () => {
                        freelancer.status = newStatus;
                        Swal.fire('Updated!', 'Freelancer status has been updated.', 'success');
                    },
                },
            );
        }
    });
}

function formatPayment(value: number) {
    const amount = Number(value || 0);
    if (amount === 0) return '';
    return 'BDT ' + amount.toLocaleString('en-US', { maximumFractionDigits: 0 });
}

function handleSuccess() {
    showModal.value = false;
    toast.success(
        isEditMode.value ? 'Freelancer updated successfully' : 'Freelancer created successfully',
        { position: 'top-right' },
    );
}
</script>

<template>
    <Head title="Freelancer List" />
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
                            <div class="md:col-span-4">
                                <label class="mb-1 block text-xs font-semibold text-gray-700">
                                    Search
                                </label>
                                <input
                                    v-model="form.search"
                                    type="text"
                                    placeholder="Name, phone, email or project name"
                                    class="w-full rounded-md border border-indigo-200 bg-white px-3 py-2 text-sm text-gray-900 focus:border-indigo-500 focus:ring-1 focus:ring-indigo-50"
                                />
                            </div>

                            <div class="md:col-span-3">
                                <label class="mb-1 block text-xs font-semibold text-gray-700">
                                    Project Type
                                </label>
                                <select
                                    v-model="form.project_type"
                                    class="w-full rounded-md border border-indigo-200 bg-white px-3 py-2 text-sm text-gray-900 focus:border-indigo-500 focus:ring-indigo-500"
                                >
                                    <option value="">All Project Types</option>
                                    <option value="mobile">Mobile</option>
                                    <option value="web">Web</option>
                                    <option value="others">Others</option>
                                </select>
                            </div>

                            <div class="md:col-span-3">
                                <label class="mb-1 block text-xs font-semibold text-gray-700">
                                    Status
                                </label>
                                <select
                                    v-model="form.status"
                                    class="w-full rounded-md border border-indigo-200 bg-white px-3 py-2 text-sm text-gray-900 focus:border-indigo-500 focus:ring-indigo-500"
                                >
                                    <option value="">All Statuses</option>
                                    <option value="1">Active</option>
                                    <option value="0">Inactive</option>
                                </select>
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

            <!-- Title + Add -->
            <div class="mb-1 mt-2 flex w-full items-center">
                <h2 class="text-xl font-bold tracking-wide text-gray-800">Freelancer List</h2>
                <div class="ml-auto flex gap-2">
                    <button
                        type="button"
                        @click="openCreateModal"
                        class="rounded-md bg-red-700 px-4 py-2 font-semibold text-white hover:bg-blue-900"
                    >
                        + Add Freelancer
                    </button>
                </div>
            </div>

            <div class="overflow-x-auto rounded-xl border border-gray-200 bg-white shadow-sm">
                <table class="min-w-full border-collapse text-left text-sm">
                    <thead class="sticky top-0 bg-blue-900 text-gray-100">
                        <tr>
                            <th class="w-10 border px-4 py-2">Sl</th>
                            <th class="border px-4 py-2">Name</th>
                            <th class="border px-4 py-2">Phone</th>
                            <th class="border px-4 py-2">Email</th>
                            <th class="border px-4 py-2">Project Name</th>
                            <th class="border px-4 py-2">Project Type</th>
                            <th class="border px-4 py-2 text-right">Total Payment</th>
                            <th class="border px-4 py-2">Status</th>
                            <th class="border px-4 py-2 text-center">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        <tr v-if="!props.freelancers.data || props.freelancers.data.length === 0">
                            <td colspan="9" class="py-4 text-center font-medium text-red-600">
                                ⚠️ No data found
                            </td>
                        </tr>
                        <tr
                            v-for="(row, index) in props.freelancers.data"
                            :key="row.id"
                            class="hover:bg-gray-50"
                        >
                            <td class="border px-4 py-3 text-gray-900">
                                {{
                                    ((props.freelancers.current_page || 1) - 1) *
                                        (props.freelancers.per_page || 40) +
                                    index +
                                    1
                                }}
                            </td>
                            <td class="border px-4 py-3 font-medium text-gray-900">{{ row.name }}</td>
                            <td class="border px-4 py-3 text-gray-900">{{ row.phone || '—' }}</td>
                            <td class="border px-4 py-3 text-gray-900">{{ row.email || '—' }}</td>
                            <td class="border px-4 py-3 text-gray-900">{{ row.project_name || '—' }}</td>
                            <td class="border px-4 py-3">
                                <span class="rounded bg-blue-50 px-2 py-0.5 text-xs font-medium capitalize text-blue-700">
                                    {{ row.project_type }}
                                </span>
                            </td>
                            <td class="border px-4 py-3 text-right font-medium text-gray-900">
                                {{ formatPayment(row.total_payment) }}
                            </td>
                            <td class="border px-4 py-3">
                                <label class="relative inline-flex cursor-pointer items-center">
                                    <input
                                        type="checkbox"
                                        class="peer sr-only"
                                        :checked="row.status == 1"
                                        @change="confirmToggle(row, $event)"
                                    />
                                    <div
                                        class="peer h-6 w-11 rounded-full bg-gray-200 after:absolute after:left-[2px] after:top-[2px] after:h-5 after:w-5 after:rounded-full after:border after:bg-white after:transition-all after:content-[''] peer-checked:bg-yellow-600 peer-checked:after:translate-x-full"
                                    ></div>
                                </label>
                            </td>
                            <td class="border px-4 py-2">
                                <div class="flex items-center gap-2">
                                    <Link
                                        :href="route('freelancer.payments', row.id)"
                                        title="View payments"
                                        class="rounded-md border border-emerald-200 px-3 py-1.5 text-xs font-medium text-emerald-600 hover:bg-emerald-50"
                                    >
                                        <Eye class="h-5 w-5" />
                                    </Link>
                                    <a
                                        :href="route('freelancer.payments.pdf', row.id)"
                                        target="_blank"
                                        title="Download payments PDF"
                                        class="rounded-md border border-orange-200 px-3 py-1.5 text-xs font-medium text-orange-600 hover:bg-orange-50"
                                    >
                                        <FileDown class="h-5 w-5" />
                                    </a>
                                    <button
                                        @click="openEditModal(row)"
                                        class="rounded-md border border-blue-200 px-3 py-1.5 text-xs font-medium text-blue-600 hover:bg-blue-50 hover:text-green-800"
                                    >
                                        <Edit class="h-5 w-5" />
                                    </button>
                                    <button
                                        @click="confirmDelete(row.id)"
                                        class="rounded-md border border-blue-200 px-3 py-1.5 text-xs font-medium text-red-600 hover:bg-blue-50 hover:text-red-800"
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
                v-if="props.freelancers.total > props.freelancers.per_page"
                class="mt-4 flex justify-center space-x-1"
            >
                <template v-for="link in props.freelancers.links" :key="link.label">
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

        <BaseModal
            :show="showModal"
            :title="isEditMode ? 'Edit Freelancer' : 'Add Freelancer'"
            @close="showModal = false"
        >
            <FreelancerForm
                :freelancer="selectedFreelancer"
                :isEdit="isEditMode"
                @success="handleSuccess"
                @close="showModal = false"
            />
        </BaseModal>
    </AppLayout>
</template>
