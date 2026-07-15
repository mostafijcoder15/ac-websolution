<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { investor } from '@/routes';
import { ref } from 'vue';
import { toast } from 'vue3-toastify'
import { type BreadcrumbItem } from '@/types';
import Swal from 'sweetalert2'
import { Head, Link, router} from '@inertiajs/vue3';
import { Edit, Trash2 } from 'lucide-vue-next'
import BaseModal from '@/components/ui/BaseModal.vue'
import InvestorCreateEditForm from '@/pages/Investor/Partials/InvestorCreateEditForm.vue'
import TabMenu from '@/pages/Loan/Components/TabMenu.vue'

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Investor List',
        href: investor().url,
    },
];

const props = defineProps<{
    investors: any;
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
function openEditModal(loan: any) {
    isEditMode.value = true
    selectedModal.value = loan
    showModal.value = true
}

/* Delete */
function confirmDelete(id:any) {
    Swal.fire({
        title: 'Are you sure?',
        text: 'This investor will be deleted!',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#e3342f',
    }).then((result) => {
        if (result.isConfirmed) {
            router.delete(`investor/delete/${id}`, {
                onSuccess: () => {
                    Swal.fire('Deleted!', 'Investor deleted.', 'success')
                }
            })
        }
    })
}

/* Status Toggle */


const confirmToggle = (investor, event) => {
    const newStatus = investor.status == 1 ? 0 : 1
    const statusText = newStatus == 1 ? 'activate' : 'deactivate'

    // Prevent immediate checkbox change
    event.target.checked = investor.status == 1

    Swal.fire({
        title: `Are you sure you want to ${statusText} this investor?`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Yes',
        cancelButtonText: 'No',
        reverseButtons: true
    }).then((result) => {
        if (result.isConfirmed) {
            router.post(`/investor/toggle-status/${investor.id}`, {}, {
                preserveScroll: true,
                onSuccess: () => {
                    // Update status only after confirmation
                    investor.status = newStatus
                    Swal.fire('Updated!', 'Investor status has been updated.', 'success')
                }
            })
        }
        // else do nothing, toggle visually stays in original state
    })
}

function handleSuccess() {
    showModal.value = false

    toast.success(
        isEditMode.value
            ? 'Investor updated successfully'
            : 'Investor created successfully'
    )
}

const sourceType = (type) => {
    const labels = {
        investor: 'Investor',
        working_capital: 'Working Capital',
    }
    return labels[type] || type
}
</script>

<template>
    <Head title="Investor List" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <TabMenu  class="mt-2 ml-1"/>
        <div class="flex h-full flex-1 flex-col gap-4 overflow-x-auto rounded-xl p-4">
            <div class="flex w-full items-center mt-4 mb-3">
                <!-- Left Header -->
                <h2 class="text-xl font-bold text-gray-800 tracking-wide">
                    🏦 Investor List
                </h2>
                <!-- Right Side Buttons -->
                <div class="ml-auto flex gap-2">
                    <button
                        @click="openCreateModal"
                        class="px-4 py-2 rounded-md bg-red-700 text-white font-medium hover:bg-blue-900 transition"
                    >
                        + Add Investor
                    </button>
                </div>
            </div>

             <div class="overflow-x-auto rounded-xl border border-gray-200 bg-white shadow-sm">
                <table class="min-w-full border-collapse text-left text-sm table-fixed">
                    <thead class="sticky top-0 bg-blue-900 text-gray-100 text-bold">
                        <tr>
                            <th class="px-4 py-2 border w-5">
                                Sl
                            </th>
                            <th class="px-4 py-2 border w-50">Name</th>
                            <th class="px-4 py-2 border w-30">Phone</th>
                            <th class="px-4 py-2 border w-10">Type</th>
                            <th class="px-4 py-2 border w-5">Status</th>
                            <th class="px-4 py-2 border w-5 text-center">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        <tr v-if="!props.investors.data || props.investors.data.length === 0">
                            <td colspan="6" class="text-center py-4 text-red-600 font-medium">
                               ⚠️ No data found
                            </td>
                        </tr>
                        <!-- Row -->
                        <tr v-for="(investor,index) in props.investors.data" :key="investor.id" class="hover:bg-gray-50" v-else>
                            <td class="px-4 py-3 border text-gray-900">                                {{ ((props.investors.current_page || 1) - 1) * (props.investors.per_page || 40) + index + 1 }}</td>

                            <!-- Name -->
                            <td class="px-4 py-3 border text-gray-700">
                                 {{ investor.name }}
                            </td>
                            <!-- Phone -->
                            <td class="px-4 py-3 border text-gray-900">{{ investor.phone }}</td>

                            <!-- Type -->
                            <td class="px-4 py-3 border text-gray-900">
                                <span class="px-2 py-1 rounded text-xs"
                                    :class="investor.type == 'investor' ? 'bg-blue-100 text-blue-700' : 'bg-green-100 text-green-700'">
                                    {{ sourceType(investor.type) }}
                                </span>
                            </td>
                            <!-- Status -->
                            <td class="px-4 py-3 border text-gray-900">
                                <label class="relative inline-flex items-center cursor-pointer">
                                    <!-- Bind checkbox to temporary value so original status doesn't change until confirmed -->
                                    <input type="checkbox" class="sr-only peer" :checked="investor.status == 1" @change="confirmToggle(investor, $event)">
                                    <div
                                        class="w-11 h-6 bg-gray-200 peer-focus:outline-none peer-focus:ring-2 peer-focus:ring-gray-500 rounded-full peer peer-checked:bg-yellow-600
                                        after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:after:translate-x-full"
                                    ></div>
                                </label>
                            </td>

                            <!-- Action -->
                            <td class="px-4 py-2 border">
                                <div class="flex items-center gap-2">
                                    <button @click="openEditModal(investor)" class="text-blue-600 hover:text-green-800 rounded-md border border-blue-200 px-3 py-1.5 text-xs font-medium hover:bg-blue-50">
                                    <Edit class="w-5 h-5" />
                                    </button>

                                    <button  @click="confirmDelete(investor.id)" class="text-red-600 hover:text-red-800 rounded-md border border-blue-200 px-3 py-1.5 text-xs font-medium hover:bg-blue-50">
                                    <Trash2 class="w-5 h-5" />
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div v-if="props.investors.total > props.investors.per_page" class="mt-4 flex justify-center space-x-1">
                <template v-for="link in props.investors.links" :key="link.label">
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
        <!-- ✅ MODAL -->
        <!-- Modal -->
        <BaseModal
            :show="showModal"
            :title="isEditMode ? 'Edit Investor' : 'Add Investor'"
            @close="showModal = false"
        >

            <InvestorCreateEditForm
                :investor="selectedModal"
                :isEdit="isEditMode"
                @success="handleSuccess"
                @close="showModal = false"
            />

        </BaseModal>
    </AppLayout>
</template>
