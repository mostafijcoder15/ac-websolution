<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { microfinance } from '@/routes';
import { ref } from 'vue';
import { toast } from 'vue3-toastify'
import { type BreadcrumbItem } from '@/types';
import Swal from 'sweetalert2'
import { Head, Link, router} from '@inertiajs/vue3';
import { Edit, Trash2 } from 'lucide-vue-next'

import BaseModal from '@/components/ui/BaseModal.vue'
import MicrofinanceCreateEditForm from '@/pages/Microfinance/Partials/MicrofinanceCreateEditForm.vue'
import TabMenu from '@/pages/Loan/Components/TabMenu.vue'

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Microfinance Institute List',
        href: microfinance().url,
    },
];

const props = defineProps<{
    microfinances: any;
}>();

const showModal = ref(false)
const isEditMode = ref(false)
const selectedModal = ref<any>(null)

/* Create */
function openCreateModal() {
    isEditMode.value = false
    selectedModal.value = null
    showModal.value = true
}

/* Edit */
function openEditModal(item: any) {
    isEditMode.value = true
    selectedModal.value = item
    showModal.value = true
}

/* Delete */
function confirmDelete(id:any) {
    Swal.fire({
        title: 'Are you sure?',
        text: 'This Microfinance Institute will be deleted!',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#e3342f',
    }).then((result) => {
        if (result.isConfirmed) {
            router.delete(`microfinance-institute/delete/${id}`, {
                onSuccess: () => {
                    Swal.fire('Deleted!', 'Microfinance Institute deleted.', 'success')
                }
            })
        }
    })
}

/* Status Toggle */
const confirmToggle = (item, event) => {
    const newStatus = item.status == 1 ? 0 : 1

    event.target.checked = item.status == 1

    Swal.fire({
        title: `Are you sure?`,
        icon: 'warning',
        showCancelButton: true,
    }).then((result) => {
        if (result.isConfirmed) {
            router.post(`/microfinance-institute/toggle-status/${item.id}`, {}, {
                preserveScroll: true,
                onSuccess: () => {
                    item.status = newStatus
                    Swal.fire('Updated!', 'Status updated.', 'success')
                }
            })
        }
    })
}

function handleSuccess() {
    showModal.value = false

    toast.success(
        isEditMode.value
            ? 'Microfinance Institute updated successfully'
            : 'Microfinance Institute created successfully'
    )
}


</script>

<template>
    <Head title="Microfinance Institute List" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <TabMenu  class="mt-2 ml-1"/>
        <div class="flex h-full flex-1 flex-col gap-4 overflow-x-auto rounded-xl p-4">
            <div class="flex w-full items-center mt-4 mb-3">
                <!-- Left Header -->
                <h2 class="text-xl font-bold text-gray-800 tracking-wide">
                    🏦 Microfinance Institute List
                </h2>
                <!-- Right Side Buttons -->
                <div class="ml-auto flex gap-2">
                    <button
                        @click="openCreateModal"
                        class="px-4 py-2 rounded-md bg-red-700 text-white font-medium hover:bg-blue-900 transition"
                    >
                        + Add New
                    </button>
                </div>
            </div>

             <div class="overflow-x-auto rounded-xl border border-gray-200 bg-white shadow-sm">
                <table class="min-w-full border-collapse text-left text-sm table-fixed">
                    <thead class="sticky top-0 bg-blue-900 text-gray-100 text-bold">
                        <tr>
                            <th class="px-4 py-2 border">Sl</th>
                            <th class="px-4 py-2 border">Name</th>
                            <th class="px-4 py-2 border">Code</th>
                            <th class="px-4 py-2 border">Contact Person</th>
                            <th class="px-4 py-2 border">Phone</th>
                            <th class="px-4 py-2 border">Email</th>
                            <th class="px-4 py-2 border">Status</th>
                            <th class="px-4 py-2 border text-center">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        <tr v-if="!props.microfinances.data || props.microfinances.data.length === 0">
                            <td colspan="8" class="text-center py-4 text-red-600 font-medium">
                               ⚠️ No data found
                            </td>
                        </tr>
                        <!-- Row -->
                        <tr v-for="(item,index) in props.microfinances.data" :key="item.id" class="hover:bg-gray-50" v-else>
                            <td class="px-4 py-3 border text-gray-900">
                                 {{ ((props.microfinances.current_page || 1) - 1) * (props.microfinances.per_page || 40) + index + 1 }}
                            </td>

                            <!-- Name -->
                            <td class="px-4 py-3 border text-gray-700">
                                 {{ item.name }}
                            </td>
                            <!-- Phone -->
                            <td class="px-4 py-3 border text-gray-900"> {{ item.code ?? '-' }}</td>

                            <!-- Type -->
                            <td class="px-4 py-3 border text-gray-900">
                                {{ item.contact_person ?? '-' }}
                            </td>

                            <td class="px-4 py-3 border text-gray-900">
                                {{ item.phone ?? '-' }}
                            </td>
                            <td class="px-4 py-3 border text-gray-900">
                                {{ item.email ?? '-' }}
                            </td>
                            <!-- Status -->
                            <td class="px-4 py-3 border text-gray-900">
                                <label class="relative inline-flex items-center cursor-pointer">
                                    <!-- Bind checkbox to temporary value so original status doesn't change until confirmed -->
                                    <input type="checkbox" class="sr-only peer" :checked="item.status == 1" @change="confirmToggle(item, $event)">
                                    <div
                                        class="w-11 h-6 bg-gray-200 peer-focus:outline-none peer-focus:ring-2 peer-focus:ring-gray-500 rounded-full peer peer-checked:bg-yellow-600
                                        after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:after:translate-x-full"
                                    ></div>
                                </label>
                            </td>

                            <!-- Action -->
                            <td class="px-4 py-2 border">
                                <div class="flex items-center gap-2">
                                    <button @click="openEditModal(item)" class="text-blue-600 hover:text-green-800 rounded-md border border-blue-200 px-3 py-1.5 text-xs font-medium hover:bg-blue-50">
                                    <Edit class="w-5 h-5" />
                                    </button>

                                    <button  @click="confirmDelete(item.id)" class="text-red-600 hover:text-red-800 rounded-md border border-blue-200 px-3 py-1.5 text-xs font-medium hover:bg-blue-50">
                                    <Trash2 class="w-5 h-5" />
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div v-if="props.microfinances.total > props.microfinances.per_page" class="mt-4 flex justify-center space-x-1">
                <template v-for="link in props.microfinances.links" :key="link.label">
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
        <!-- Modal -->
        <BaseModal
            :show="showModal"
            :title="isEditMode ? 'Edit Microfinance Institute' : 'Add Microfinance Institute'"
            @close="showModal = false"
        >
            <MicrofinanceCreateEditForm
                :microfinance="selectedModal"
                :isEdit="isEditMode"
                @success="handleSuccess"
                @close="showModal = false"
            />
        </BaseModal>

    </AppLayout>
</template>
